<?php

namespace App\Http\Resources\V1\Outlets;

use App\Models\Outlet;
use App\Support\CurrentOutlet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Outlet (cabang) toko. `is_operational` false berarti outlet aktif tetapi terkunci batas paket:
 * datanya masih bisa dilihat, tetapi tidak bisa buka shift, checkout, atau mengubah stok.
 * `users_count` dan `user_ids` hanya ada di daftar lengkap dan detail outlet untuk pengelola.
 *
 * @mixin Outlet
 */
class OutletResource extends JsonResource
{
    /**
     * @return array{id: int, name: string, code: string, address: string|null, phone: string|null, is_primary: bool, is_active: bool, is_operational: bool, priority: int, users_count?: int, user_ids?: list<int>}
     */
    public function toArray(Request $request): array
    {
        $operational = $request->attributes->get('operational_outlet_ids');

        if ($operational === null) {
            $operational = app(CurrentOutlet::class)->tenantOperationalIds();
            $request->attributes->set('operational_outlet_ids', $operational);
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'address' => $this->address,
            'phone' => $this->phone,
            'is_primary' => $this->is_primary,
            'is_active' => $this->is_active,
            'is_operational' => $this->is_active && in_array($this->id, $operational, true),
            'priority' => $this->priority,
            'users_count' => $this->whenCounted('users'),
            'user_ids' => $this->whenLoaded('users', fn () => $this->users->pluck('id')->map(fn ($id) => (int) $id)->values()->all()),
        ];
    }
}
