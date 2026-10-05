<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\WithCrudActions;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Support\TenantRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Grup pilihan tambahan (modifier) beserta opsinya dan produk yang memakainya. Opsi yang dihapus
 * di-soft delete supaya transaksi tertunda & antrean offline yang masih memakainya tetap bisa dicatat.
 */
#[Layout('layouts.app', ['heading' => 'Pilihan Tambahan'])]
#[Title('Pilihan Tambahan')]
class ModifierGroups extends Component
{
    use WithCrudActions;

    public string $name = '';

    public string $min_select = '0';

    public string $max_select = '1';

    public bool $is_active = true;

    /**
     * @var list<array{id: ?int, name: string, price: string, product_id: string, ingredient_quantity: string, is_active: bool}>
     */
    public array $options = [];

    /**
     * @var list<int|string>
     */
    public array $productIds = [];

    public string $productSearch = '';

    public function addOption(): void
    {
        if (count($this->options) < 30) {
            $this->options[] = ['id' => null, 'name' => '', 'price' => '', 'product_id' => '', 'ingredient_quantity' => '', 'is_active' => true];
        }
    }

    public function removeOption(int $index): void
    {
        unset($this->options[$index]);
        $this->options = array_values($this->options);
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function productChoices(): Collection
    {
        return Product::query()
            ->where('is_active', true)
            ->search($this->productSearch)
            ->orderBy('name')
            ->limit(60)
            ->get(['id', 'name', 'unit', 'track_stock']);
    }

    /**
     * Bahan yang bisa dipotong stoknya: produk yang stoknya dilacak.
     *
     * @return Collection<int, Product>
     */
    #[Computed]
    public function ingredientChoices(): Collection
    {
        return Product::query()->where('track_stock', true)->orderBy('name')->limit(300)->get(['id', 'name', 'unit']);
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function selectedProducts(): Collection
    {
        return Product::query()->whereIn('id', array_map('intval', $this->productIds))->orderBy('name')->get(['id', 'name']);
    }

    public function toggleProduct(int $id): void
    {
        $ids = array_map('intval', $this->productIds);
        $this->productIds = in_array($id, $ids, true) ? array_values(array_diff($ids, [$id])) : [...$ids, $id];
        unset($this->selectedProducts);
    }

    public function save(): void
    {
        $this->authorizeManage();
        $this->options = collect($this->options)->map(fn (array $option) => [
            ...$option,
            'name' => trim((string) $option['name']),
            'price' => preg_replace('/\D/', '', (string) $option['price']) ?? '',
            'ingredient_quantity' => str_replace(',', '.', trim((string) $option['ingredient_quantity'])),
        ])->values()->all();

        $validated = $this->validate();
        $min = (int) $validated['min_select'];
        $max = $validated['max_select'] === null || $validated['max_select'] === '' ? null : (int) $validated['max_select'];

        if ($max !== null && $max < max(1, $min)) {
            throw ValidationException::withMessages(['max_select' => 'Maksimal pilihan tidak boleh lebih kecil dari minimal (dan minimal 1).']);
        }

        if ($validated['options'] === []) {
            throw ValidationException::withMessages(['options' => 'Tambahkan minimal satu pilihan.']);
        }

        $isEditing = (bool) $this->editingId;

        DB::transaction(function () use ($validated, $min, $max) {
            $group = $this->editingId ? ModifierGroup::findOrFail($this->editingId) : new ModifierGroup;
            $group->fill(['name' => $validated['name'], 'min_select' => $min, 'max_select' => $max, 'is_active' => $validated['is_active']]);
            $group->save();

            $existing = $group->modifiers()->get()->keyBy('id');
            $keep = [];

            foreach ($validated['options'] as $order => $row) {
                $attributes = [
                    'name' => $row['name'],
                    'price' => (int) ($row['price'] ?: 0),
                    'product_id' => filled($row['product_id'] ?? null) ? (int) $row['product_id'] : null,
                    'ingredient_quantity' => filled($row['product_id'] ?? null) && filled($row['ingredient_quantity'] ?? null) ? round((float) $row['ingredient_quantity'], 3) : null,
                    'is_active' => (bool) ($row['is_active'] ?? true),
                    'sort_order' => $order + 1,
                ];

                $modifier = isset($row['id']) ? $existing->get((int) $row['id']) : null;
                $modifier ? $modifier->update($attributes) : $modifier = $group->modifiers()->create($attributes);
                $keep[] = $modifier->id;
            }

            $existing->except($keep)->each->delete();
            $group->products()->sync(collect($this->productIds)->map(fn ($id) => (int) $id)->unique()->mapWithKeys(fn (int $id) => [$id => ['sort_order' => 0]])->all());
        });

        $this->closeModal();
        $this->notify($isEditing ? 'Grup pilihan diperbarui.' : 'Grup pilihan ditambahkan.');
    }

    public function render()
    {
        $query = ModifierGroup::query()
            ->with('modifiers')
            ->withCount('products')
            ->when($this->search, fn ($query) => $query->where('name', 'like', "%{$this->search}%"));

        $this->applySorting($query, ['name' => 'name', 'products_count' => 'products_count', 'is_active' => 'is_active'], 'name', 'asc');

        return view('livewire.master-data.modifier-groups', [
            'groups' => $query->paginate($this->perPage),
        ]);
    }

    protected function modelClass(): string
    {
        return ModifierGroup::class;
    }

    protected function resetForm(): void
    {
        $this->reset(['name', 'options', 'productIds', 'productSearch']);
        $this->min_select = '0';
        $this->max_select = '1';
        $this->is_active = true;
        $this->addOption();
    }

    protected function fillForm($record): void
    {
        $this->name = $record->name;
        $this->min_select = (string) $record->min_select;
        $this->max_select = $record->max_select === null ? '' : (string) $record->max_select;
        $this->is_active = $record->is_active;
        $this->options = $record->modifiers()->get()->map(fn ($modifier) => [
            'id' => $modifier->id,
            'name' => $modifier->name,
            'price' => $modifier->price ? (string) $modifier->price : '',
            'product_id' => (string) $modifier->product_id,
            'ingredient_quantity' => $modifier->ingredient_quantity === null ? '' : rtrim(rtrim((string) $modifier->ingredient_quantity, '0'), '.'),
            'is_active' => $modifier->is_active,
        ])->all();
        $this->productIds = $record->products()->pluck('products.id')->all();
        $this->productSearch = '';
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', TenantRule::unique('modifier_groups', 'name')->ignore($this->editingId)->whereNull('deleted_at')],
            'min_select' => ['required', 'integer', 'min:0', 'max:20'],
            'max_select' => ['nullable', 'integer', 'min:1', 'max:20'],
            'is_active' => ['boolean'],
            'options' => ['array', 'max:30'],
            'options.*.id' => ['nullable', 'integer'],
            'options.*.name' => ['required', 'string', 'max:60'],
            'options.*.price' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'options.*.product_id' => ['nullable', TenantRule::exists('products', 'id')],
            'options.*.ingredient_quantity' => ['nullable', 'required_with:options.*.product_id', 'numeric', 'gt:0', 'max:99999'],
            'options.*.is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.unique' => 'Nama grup ini sudah dipakai.',
            'options.*.name.required' => 'Nama pilihan wajib diisi.',
            'options.*.ingredient_quantity.required_with' => 'Isi jumlah bahan yang terpakai per porsi.',
        ];
    }
}
