<?php

namespace App\Services\Pos;

use App\Enums\StockMovementType;
use App\Events\ProductChanged;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockAlertNotifier;
use App\Support\CurrentOutlet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Mutasi stok di satu outlet untuk produk yang sudah dikunci (lockForUpdate) oleh pemanggil.
     * $quantity bertanda: positif menambah, negatif mengurangi. products.stock (total semua outlet)
     * ikut berubah di transaksi yang sama; stock_before/after pada kartu stok adalah stok outlet.
     */
    public function move(Product $product, StockMovementType $type, float $quantity, ?User $user, ?Model $reference = null, ?string $note = null, ?int $unitCost = null, ?int $outletId = null): StockMovement
    {
        $outletId ??= $this->currentOutletId();
        $stock = $this->lockStock($product, $outletId);

        $before = (float) $stock->stock;
        $after = round($before + $quantity, 3);

        $stock->stock = $after;
        $stock->save();

        // Kartu stok (stock_movements) sudah jadi jejaknya; save biasa akan menulis audit log dan
        // broadcast untuk setiap barang di setiap transaksi.
        $product->stock = round((float) $product->stock + $quantity, 3);
        $product->saveQuietly();

        app(StockAlertNotifier::class)->notifyIfNeeded($product, $before, $after, $outletId, $stock->min_stock !== null ? (float) $stock->min_stock : null);

        return StockMovement::create([
            'outlet_id' => $outletId,
            'product_id' => $product->id,
            'user_id' => $user?->id,
            'type' => $type,
            'quantity' => $quantity,
            'stock_before' => $before,
            'stock_after' => $after,
            'unit_cost' => $unitCost,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'note' => $note,
        ]);
    }

    /**
     * Baris stok produk di outlet, dikunci. Dibuat kalau belum ada: outlet utama mewarisi sisa
     * stok total yang belum terbagi ke outlet lain, outlet lain mulai dari nol.
     */
    public function lockStock(Product $product, int $outletId): ProductStock
    {
        $query = fn () => ProductStock::query()->where('product_id', $product->id)->where('outlet_id', $outletId)->lockForUpdate()->first();

        if ($stock = $query()) {
            return $stock;
        }

        try {
            return DB::transaction(fn () => ProductStock::query()->create([
                'product_id' => $product->id,
                'outlet_id' => $outletId,
                'stock' => $this->initialStock($product, $outletId),
            ]));
        } catch (UniqueConstraintViolationException) {
            return $query() ?? throw new PosException('Stok outlet tidak bisa dimuat, coba lagi.');
        }
    }

    /**
     * Stok outlet untuk beberapa produk sekaligus (dikunci), diindeks product_id. Dipakai checkout.
     *
     * @param  iterable<int>  $productIds
     * @return Collection<int, ProductStock>
     */
    public function lockStocks(iterable $productIds, int $outletId): Collection
    {
        $ids = collect($productIds)->unique()->sort()->values();
        $stocks = ProductStock::query()->where('outlet_id', $outletId)->whereIn('product_id', $ids)->orderBy('product_id')->lockForUpdate()->get()->keyBy('product_id');

        foreach ($ids->diff($stocks->keys()) as $missingId) {
            $product = Product::withTrashed()->find($missingId);

            if ($product) {
                $stocks->put((int) $missingId, $this->lockStock($product, $outletId));
            }
        }

        return $stocks;
    }

    private function initialStock(Product $product, int $outletId): float
    {
        $primaryId = Outlet::query()->where('is_primary', true)->value('id');

        if ($primaryId !== null && (int) $primaryId !== $outletId) {
            return 0.0;
        }

        $others = (float) ProductStock::query()->where('product_id', $product->id)->where('outlet_id', '!=', $outletId)->sum('stock');

        return round((float) $product->stock - $others, 3);
    }

    /**
     * Penyesuaian manual dari halaman Stok. Opname: $quantity adalah hasil hitung fisik di outlet itu,
     * bukan selisih. Stok masuk dengan harga beli memperbarui HPP (satu per produk) dengan rata-rata
     * tertimbang dari stok total semua outlet.
     */
    public function adjust(Product $product, StockMovementType $type, float $quantity, User $user, ?string $note = null, ?int $unitCost = null, ?int $outletId = null): StockMovement
    {
        if (! in_array($type, [StockMovementType::StockIn, StockMovementType::StockOut, StockMovementType::Opname], true)) {
            throw new PosException('Jenis penyesuaian stok tidak dikenal.');
        }

        $outletId ??= $this->currentOutletId();
        app(CurrentOutlet::class)->ensureOperational($outletId);

        return DB::transaction(function () use ($product, $type, $quantity, $user, $note, $unitCost, $outletId) {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            if (! $locked->track_stock) {
                throw new PosException("Stok {$locked->name} tidak dilacak. Aktifkan \"Lacak stok\" di data produk dulu.");
            }

            $outletStock = (float) $this->lockStock($locked, $outletId)->stock;

            if ($type === StockMovementType::Opname) {
                if ($quantity < 0) {
                    throw new PosException('Hasil hitung fisik tidak boleh negatif.');
                }

                $delta = round($quantity - $outletStock, 3);

                if ($delta == 0.0) {
                    throw new PosException('Stok fisik sama dengan stok sistem, tidak ada yang perlu disesuaikan.');
                }
            } else {
                if ($quantity <= 0) {
                    throw new PosException('Jumlah harus lebih dari 0.');
                }

                $delta = $type === StockMovementType::StockIn ? $quantity : -$quantity;
            }

            if ($type === StockMovementType::StockIn && $unitCost !== null && $unitCost > 0) {
                $existing = max(0.0, (float) $locked->stock);
                $locked->cost_price = (int) round(($existing * $locked->cost_price + $quantity * $unitCost) / ($existing + $quantity));
            }

            $movement = $this->move($locked, $type, $delta, $user, null, $note, $unitCost, $outletId);
            ProductChanged::dispatch($locked);

            return $movement;
        });
    }

    private function currentOutletId(): int
    {
        return app(CurrentOutlet::class)->idOrPrimary() ?? throw new PosException('Toko belum punya outlet.');
    }
}
