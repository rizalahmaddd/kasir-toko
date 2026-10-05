<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleItem extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'sale_id',
        'product_id',
        'product_name',
        'sku',
        'unit',
        'quantity',
        'price',
        'cost_price',
        'discount_amount',
        'total',
        'note',
        'product_unit_id',
        'unit_factor',
        'base_quantity',
        'prescription_item_id',
    ];

    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /**
     * @return HasMany<SaleItemBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(SaleItemBatch::class);
    }

    /**
     * @return BelongsTo<PrescriptionItem, $this>
     */
    public function prescriptionItem(): BelongsTo
    {
        return $this->belongsTo(PrescriptionItem::class);
    }

    /**
     * Jumlah dalam satuan dasar produk; transaksi sebelum multi-satuan tidak menyimpannya.
     */
    public function baseQuantity(): float
    {
        return (float) ($this->base_quantity ?? round((float) $this->quantity * (float) ($this->unit_factor ?: 1), 3));
    }

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_factor' => 'decimal:3',
            'base_quantity' => 'decimal:3',
            'price' => 'integer',
            'cost_price' => 'integer',
            'discount_amount' => 'integer',
            'total' => 'integer',
        ];
    }
}
