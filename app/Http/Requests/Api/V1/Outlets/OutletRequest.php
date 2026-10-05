<?php

namespace App\Http\Requests\Api\V1\Outlets;

use App\Services\OutletService;
use App\Support\TenantRule;
use Illuminate\Foundation\Http\FormRequest;

class OutletRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('outlets.manage');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->code)) {
            $this->merge(['code' => strtoupper(trim($this->code))]);
        }
    }

    /**
     * `copy_from_outlet_id` hanya dibaca saat membuat outlet.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...OutletService::rules($this->route('outlet')),
            'copy_from_outlet_id' => ['nullable', 'integer', TenantRule::exists('outlets', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return OutletService::messages();
    }
}
