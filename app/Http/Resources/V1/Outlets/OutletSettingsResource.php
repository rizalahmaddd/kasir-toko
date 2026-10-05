<?php

namespace App\Http\Resources\V1\Outlets;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pajak, metode bayar, struk, dan QRIS satu outlet. Tiap bagian punya `inherit`: true berarti outlet
 * mengikuti pengaturan toko dan nilai di bagian itu adalah nilai toko; false berarti nilainya milik outlet.
 *
 * @property-read array<string, mixed> $resource
 */
class OutletSettingsResource extends JsonResource
{
    /**
     * @return array{tax: array{inherit: bool, enabled: bool, rate: string, label: string}, service: array{inherit: bool, rate: string, dine_in_only: bool}, payments: array{inherit: bool, methods: list<string>}, receipt: array{inherit: bool, width: string, header: string, footer: string, auto_print: bool}, qris: array{inherit: bool, payload: string}}
     */
    public function toArray(Request $request): array
    {
        return $this->resource;
    }
}
