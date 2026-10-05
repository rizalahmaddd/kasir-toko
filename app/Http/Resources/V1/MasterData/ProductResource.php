<?php

namespace App\Http\Resources\V1\MasterData;

use App\Models\Product;
use App\Support\CurrentOutlet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Produk untuk outlet yang sedang dipakai (header `X-Outlet-Id`). Harga dalam rupiah bulat; `price`
 * adalah harga jual efektif di outlet itu (`base_price` kalau outlet tidak punya harga khusus,
 * `has_outlet_price` menandainya). `stock` dan `min_stock` string desimal (3 digit) milik outlet dan
 * hanya bermakna kalau `track_stock` true. `stock_total` (semua outlet) hanya diisi untuk akun
 * berizin laporan semua outlet di toko multi-outlet. `outlet_prices` (harga khusus tiap outlet) hanya ada di detail,
 * tambah, dan ubah produk.
 *
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array{id: int, sku: string, barcode: string|null, name: string, unit: string, category: CategoryResource|null, cost_price: int, price: int, base_price: int, has_outlet_price: bool, track_stock: bool, stock: numeric-string, stock_total: numeric-string|null, min_stock: numeric-string, is_low_stock: bool, image_url: string|null, is_active: bool, outlet_prices?: list<array{outlet_id: int, price: int}>}
     */
    public function toArray(Request $request): array
    {
        if (! array_key_exists('outlet_stock', $this->resource->getAttributes())) {
            $this->resource->loadOutletData();
        }

        $showTotal = app(CurrentOutlet::class)->isMultiOutlet() && $request->user()?->can('reports.all-outlets');

        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'name' => $this->name,
            'unit' => $this->unit,
            'category' => $this->category ? new CategoryResource($this->category) : null,
            'cost_price' => $this->cost_price,
            'price' => $this->effectivePrice(),
            'base_price' => $this->price,
            'has_outlet_price' => $this->hasOutletPrice(),
            'track_stock' => $this->track_stock,
            'stock' => number_format($this->outletStock(), 3, '.', ''),
            'stock_total' => $showTotal ? number_format((float) $this->stock, 3, '.', '') : null,
            'min_stock' => number_format($this->outletMinStock(), 3, '.', ''),
            'is_low_stock' => $this->isLowStock(),
            'image_url' => $this->imageUrl(),
            'is_active' => $this->is_active,
            'outlet_prices' => $this->whenLoaded('outletPrices', fn () => $this->outletPrices->map(fn ($row) => ['outlet_id' => (int) $row->outlet_id, 'price' => (int) $row->price])->values()->all()),
        ];
    }
}
