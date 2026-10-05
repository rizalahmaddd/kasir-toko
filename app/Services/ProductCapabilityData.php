<?php

namespace App\Services;

use App\Enums\DrugClass;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Services\Pos\BatchService;
use App\Support\Features;
use App\Support\ProductAttributes;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Data produk milik kapabilitas usaha: atribut khusus, golongan obat & wajib resep, lacak batch, dan
 * satuan tambahan. Dipakai form produk web dan API supaya aturannya sama. Isian dari kapabilitas yang
 * mati atau yang tidak dikirim klien dibiarkan apa adanya.
 */
class ProductCapabilityData
{
    public function __construct(private BatchService $batches) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            ...ProductAttributes::rules('custom_attributes'),
            'drug_class' => ['nullable', Rule::enum(DrugClass::class)],
            'requires_prescription' => ['boolean'],
            'track_batch' => ['boolean'],
            'units' => ['nullable', 'array', 'max:10'],
            'units.*.id' => ['nullable', 'integer'],
            'units.*.name' => ['required', 'string', 'max:20'],
            'units.*.factor' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'units.*.price' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'units.*.barcode' => ['nullable', 'string', 'max:64'],
            'units.*.is_default_sale' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'units.*.name.required' => 'Nama satuan wajib diisi.',
            'units.*.factor.required' => 'Isi berapa satuan dasar dalam satuan ini.',
            'units.*.factor.gt' => 'Isi satuan harus lebih dari 0.',
        ];
    }

    /**
     * Isi kolom produk sebelum disimpan.
     *
     * @param  array<string, mixed>  $data
     */
    public function fill(Product $product, array $data): void
    {
        if (array_key_exists('custom_attributes', $data) && Features::enabled('business.product-attributes')) {
            $product->custom_attributes = ProductAttributes::merge($product->custom_attributes, (array) ($data['custom_attributes'] ?? []));
        }

        if (Features::enabled('business.prescription')) {
            if (array_key_exists('drug_class', $data)) {
                $product->drug_class = filled($data['drug_class']) ? $data['drug_class'] : null;
            }

            if (array_key_exists('requires_prescription', $data)) {
                $product->requires_prescription = (bool) $data['requires_prescription'];
            } elseif ($product->isDirty('drug_class')) {
                $product->requires_prescription = $product->drugClass()?->requiresPrescriptionByDefault() ?? false;
            }
        }

        if (array_key_exists('track_batch', $data) && Features::enabled('business.batch-expiry')) {
            $product->track_batch = (bool) $data['track_batch'] && $product->track_stock;
        }
    }

    /**
     * Langkah setelah produk tersimpan: satuan tambahan dan saldo batch awal.
     *
     * @param  array<string, mixed>  $data
     */
    public function afterSave(Product $product, array $data): void
    {
        if (array_key_exists('units', $data) && Features::enabled('business.multi-unit')) {
            $this->syncUnits($product, $data['units'] ?? []);
        }

        if ($product->wasChanged('track_batch') && $product->tracksBatches()) {
            $this->batches->reconcileProduct($product);
        }
    }

    /**
     * Barcode satuan dan barcode produk berbagi ruang yang sama: scanner kasir harus menemukan tepat satu barang.
     *
     * @param  list<array<string, mixed>>  $units
     *
     * @throws ValidationException
     */
    public static function ensureUniqueBarcodes(?int $productId, ?string $productBarcode, array $units, string $prefix = 'units'): void
    {
        $productBarcode = filled($productBarcode) ? trim($productBarcode) : null;
        $seen = $productBarcode ? [$productBarcode => 'barcode'] : [];
        $errors = [];

        if ($productBarcode && ProductUnit::query()->where('barcode', $productBarcode)->where('product_id', '!=', $productId ?? 0)->exists()) {
            $errors['barcode'] = 'Barcode ini sudah dipakai satuan jual produk lain.';
        }

        foreach ($units as $index => $unit) {
            $code = filled($unit['barcode'] ?? null) ? trim($unit['barcode']) : null;

            if ($code === null) {
                continue;
            }

            $taken = isset($seen[$code])
                || Product::query()->where('barcode', $code)->where('id', '!=', $productId ?? 0)->exists()
                || ProductUnit::query()->where('barcode', $code)->where('product_id', '!=', $productId ?? 0)->exists();

            if ($taken) {
                $errors["{$prefix}.{$index}.barcode"] = 'Barcode ini sudah dipakai produk atau satuan lain.';
            }

            $seen[$code] = true;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $units
     */
    private function syncUnits(Product $product, array $units): void
    {
        $names = [mb_strtolower($product->unit)];
        $keep = [];
        $defaultSet = false;
        $existing = $product->units()->get()->keyBy('id');

        foreach (array_values($units) as $order => $row) {
            $name = trim((string) $row['name']);

            if (in_array(mb_strtolower($name), $names, true)) {
                throw ValidationException::withMessages(["units.{$order}.name" => "Satuan {$name} sudah ada. Pakai nama satuan yang berbeda dari satuan dasar dan satuan lain."]);
            }

            $names[] = mb_strtolower($name);
            $isDefault = ! $defaultSet && (bool) ($row['is_default_sale'] ?? false);
            $defaultSet = $defaultSet || $isDefault;

            $attributes = [
                'name' => $name,
                'factor' => round((float) $row['factor'], 3),
                'price' => isset($row['price']) && $row['price'] !== '' ? (int) $row['price'] : null,
                'barcode' => filled($row['barcode'] ?? null) ? trim($row['barcode']) : null,
                'is_default_sale' => $isDefault,
                'sort_order' => $order + 1,
            ];

            $unit = isset($row['id']) ? $existing->get((int) $row['id']) : null;

            if ($unit) {
                $unit->update($attributes);
            } else {
                $unit = $product->units()->create($attributes);
            }

            $keep[] = $unit->id;
        }

        $existing->except($keep)->each->delete();
    }
}
