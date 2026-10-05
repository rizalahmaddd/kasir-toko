<?php

namespace App\Services;

use App\Models\ModifierGroup;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductComponent;
use App\Models\ProductPriceTier;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Services\Pos\BatchService;
use App\Support\Features;

/**
 * Sakelar kapabilitas usaha (Features modul business). Semua perubahan lewat sini supaya efek
 * sampingnya ikut jalan, mis. batch disamakan dengan stok saat Batch & Kedaluwarsa dinyalakan.
 */
class BusinessCapabilities
{
    public function __construct(private BatchService $batches) {}

    /**
     * @param  list<string>  $enabled  daftar lengkap kapabilitas yang menyala setelah ini
     */
    public function sync(array $enabled): void
    {
        $before = Features::enabledKeys();
        Features::setEnabled($enabled);
        $turnedOn = array_diff(Features::enabledKeys(), $before);

        if (in_array('business.batch-expiry', $turnedOn, true)) {
            $this->batches->reconcileAll();
        }
    }

    /**
     * @param  list<string>  $keys
     */
    public function enable(array $keys): void
    {
        $this->sync([...Features::enabledKeys(), ...$keys]);
    }

    /**
     * Kapabilitas yang sudah punya data tersimpan; preset tidak mematikannya.
     *
     * @return list<string>
     */
    public function withData(): array
    {
        $checks = [
            'business.product-attributes' => fn () => Product::query()->whereNotNull('custom_attributes')->exists(),
            'business.multi-unit' => fn () => ProductUnit::query()->exists(),
            'business.batch-expiry' => fn () => ProductBatch::query()->whereNotNull('batch_number')->exists(),
            'business.prescription' => fn () => Prescription::query()->exists(),
            'business.components' => fn () => ProductComponent::query()->exists(),
            'business.modifiers' => fn () => ModifierGroup::query()->exists(),
            'business.tiered-price' => fn () => ProductPriceTier::query()->exists(),
            'business.order-type' => fn () => Sale::query()->whereNotNull('order_type')->exists(),
        ];

        return array_keys(array_filter($checks, fn (callable $check) => $check()));
    }
}
