<?php

namespace App\Livewire\Settings;

use App\Enums\PaymentMethod;
use App\Models\Outlet;
use App\Models\User;
use App\Services\OutletService;
use App\Support\CurrentTenant;
use App\Support\OutletSettings;
use App\Support\PlanLimits;
use App\Support\Qris;
use App\Support\TenantRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app', ['heading' => 'Outlet'])]
#[Title('Outlet')]
class Outlets extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $code = '';

    public string $address = '';

    public string $phone = '';

    public string $copyFromId = '';

    public ?int $deletingId = null;

    public ?int $accessOutletId = null;

    /** @var list<int> */
    public array $accessUserIds = [];

    public ?int $configOutletId = null;

    public bool $inheritTax = true;

    public bool $taxEnabled = false;

    public string $taxRate = '11';

    public string $taxLabel = 'PPN';

    public bool $inheritService = true;

    public string $serviceChargeRate = '0';

    public bool $serviceChargeDineInOnly = true;

    public bool $inheritPayments = true;

    /** @var list<string> */
    public array $paymentMethods = [];

    public bool $inheritReceipt = true;

    public string $receiptWidth = '58';

    public string $receiptHeader = '';

    public string $receiptFooter = '';

    public bool $autoPrint = false;

    public bool $inheritQris = true;

    public string $qrisPayload = '';

    public ?int $copyingToId = null;

    public string $copySourceId = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('outlets.view'), 403);
    }

    public function canManage(): bool
    {
        return auth()->user()->can('outlets.manage');
    }

    /**
     * @return Collection<int, Outlet>
     */
    #[Computed]
    public function outlets(): Collection
    {
        return Outlet::query()->withCount('users')->byPriority()->get();
    }

    /**
     * @return list<int>
     */
    #[Computed]
    public function operationalIds(): array
    {
        return app(CurrentTenant::class)->get()?->operationalOutletIds() ?? [];
    }

    /**
     * @return array{used: int, max: int, plan: string, canAdd: bool}
     */
    #[Computed]
    public function quota(): array
    {
        $tenant = app(CurrentTenant::class)->get();
        $used = PlanLimits::count('outlets');
        $max = $tenant?->maxOutlets() ?? 1;

        return ['used' => $used, 'max' => $max, 'plan' => $tenant?->planLabel() ?? '', 'canAdd' => $used < $max];
    }

    public function openCreate(): void
    {
        abort_unless($this->canManage(), 403);

        $this->resetValidation();
        $this->reset(['editingId', 'name', 'code', 'address', 'phone', 'copyFromId']);
        $this->dispatch('open-modal', 'record-form');
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->canManage(), 403);

        $outlet = Outlet::query()->findOrFail($id);
        $this->resetValidation();
        $this->editingId = $outlet->id;
        $this->name = $outlet->name;
        $this->code = $outlet->code;
        $this->address = (string) $outlet->address;
        $this->phone = (string) $outlet->phone;
        $this->copyFromId = '';
        $this->dispatch('open-modal', 'record-form');
    }

    public function closeModal(): void
    {
        $this->reset(['editingId', 'name', 'code', 'address', 'phone', 'copyFromId']);
        $this->resetValidation();
        $this->dispatch('close-modal', 'record-form');
    }

    public function closeAuxModal(string $name): void
    {
        $this->resetValidation();
        $this->dispatch('close-modal', $name);
    }

    public function save(OutletService $service): void
    {
        abort_unless($this->canManage(), 403);

        $this->code = strtoupper(trim($this->code));
        $outlet = $this->editingId ? Outlet::query()->findOrFail($this->editingId) : null;
        $validated = $this->validate([
            'name' => OutletService::rules($outlet)['name'],
            'code' => OutletService::rules($outlet)['code'],
            'address' => OutletService::rules()['address'],
            'phone' => OutletService::rules()['phone'],
            'copyFromId' => ['nullable', 'integer', TenantRule::exists('outlets', 'id')],
        ], OutletService::messages());

        try {
            if ($outlet) {
                $service->update($outlet, $validated);
            } else {
                $service->create($validated, auth()->user(), filled($validated['copyFromId']) ? (int) $validated['copyFromId'] : null);
            }
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());

            return;
        }

        $this->closeModal();
        $this->forgetComputed();
        $this->dispatch('notify', message: $outlet ? 'Outlet diperbarui.' : 'Outlet ditambahkan.');
    }

    public function setPrimary(int $id, OutletService $service): void
    {
        $this->run(fn () => $service->setPrimary(Outlet::query()->findOrFail($id), auth()->user()), 'Outlet utama diganti.');
    }

    public function toggleActive(int $id, OutletService $service): void
    {
        $outlet = Outlet::query()->findOrFail($id);

        $this->run(
            fn () => $outlet->is_active ? $service->deactivate($outlet, auth()->user()) : $service->activate($outlet, auth()->user()),
            $outlet->is_active ? 'Outlet dinonaktifkan.' : 'Outlet diaktifkan kembali.',
        );
    }

    public function move(int $id, string $direction, OutletService $service): void
    {
        abort_unless($this->canManage(), 403);

        $ids = $this->outlets->where('is_primary', false)->pluck('id')->all();
        $position = array_search($id, $ids, true);
        $target = $direction === 'up' ? $position - 1 : $position + 1;

        if ($position === false || ! isset($ids[$target])) {
            return;
        }

        [$ids[$position], $ids[$target]] = [$ids[$target], $ids[$position]];
        $primary = $this->outlets->firstWhere('is_primary', true);

        $this->run(fn () => $service->setPriorities([...($primary ? [$primary->id] : []), ...$ids], auth()->user()), null);
    }

    public function confirmDelete(int $id): void
    {
        abort_unless($this->canManage(), 403);

        $this->deletingId = $id;
        $this->dispatch('open-modal', 'confirm-delete');
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
        $this->dispatch('close-modal', 'confirm-delete');
    }

    public function delete(OutletService $service): void
    {
        abort_unless($this->canManage(), 403);

        $outlet = Outlet::query()->find($this->deletingId);
        $this->deletingId = null;
        $this->dispatch('close-modal', 'confirm-delete');

        if ($outlet) {
            $this->run(fn () => $service->delete($outlet, auth()->user()), 'Outlet dihapus.');
        }
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function accessUsers(): Collection
    {
        return User::query()->orderBy('name')->get()->reject(fn (User $user) => $user->isPlatformAdmin())->values();
    }

    public function openAccess(int $id): void
    {
        abort_unless($this->canManage(), 403);

        $outlet = Outlet::query()->findOrFail($id);
        $this->accessOutletId = $outlet->id;
        $this->accessUserIds = DB::table('outlet_user')->where('outlet_id', $outlet->id)->pluck('user_id')->map(fn ($userId) => (int) $userId)->all();
        $this->dispatch('open-modal', 'outlet-access');
    }

    public function saveAccess(OutletService $service): void
    {
        abort_unless($this->canManage(), 403);

        $outlet = Outlet::query()->findOrFail($this->accessOutletId);

        try {
            $changed = $service->syncOutletUsers($outlet, $this->accessUserIds);
        } catch (ValidationException $exception) {
            $this->addError('accessUserIds', $exception->errors()['user_ids'][0]);

            return;
        }

        $this->dispatch('close-modal', 'outlet-access');
        $this->dispatch('notify', message: $changed === 0 ? 'Akses tidak berubah.' : 'Akses pengguna diperbarui.');
        $this->forgetComputed();
    }

    public function openConfig(int $id): void
    {
        abort_unless($this->canManage(), 403);

        $outlet = Outlet::query()->findOrFail($id);
        $this->resetValidation();
        $this->configOutletId = $outlet->id;
        $sections = OutletSettings::sections($outlet->id);

        $this->inheritTax = $sections['tax']['inherit'];
        $this->taxEnabled = $sections['tax']['enabled'];
        $this->taxRate = $sections['tax']['rate'];
        $this->taxLabel = $sections['tax']['label'];

        $this->inheritService = $sections['service']['inherit'];
        $this->serviceChargeRate = $sections['service']['rate'];
        $this->serviceChargeDineInOnly = $sections['service']['dine_in_only'];

        $this->inheritPayments = $sections['payments']['inherit'];
        $this->paymentMethods = $sections['payments']['methods'];

        $this->inheritReceipt = $sections['receipt']['inherit'];
        $this->receiptWidth = $sections['receipt']['width'];
        $this->receiptHeader = $sections['receipt']['header'];
        $this->receiptFooter = $sections['receipt']['footer'];
        $this->autoPrint = $sections['receipt']['auto_print'];

        $this->inheritQris = $sections['qris']['inherit'];
        $this->qrisPayload = $sections['qris']['payload'];

        $this->dispatch('open-modal', 'outlet-config');
    }

    public function saveConfig(): void
    {
        abort_unless($this->canManage(), 403);

        $outlet = Outlet::query()->findOrFail($this->configOutletId);
        $this->taxRate = str_replace(',', '.', trim($this->taxRate));
        $this->serviceChargeRate = str_replace(',', '.', trim($this->serviceChargeRate)) ?: '0';
        $this->qrisPayload = trim($this->qrisPayload);

        $this->validate([
            'taxRate' => ['required_if:taxEnabled,true', 'nullable', 'numeric', 'min:0', 'max:100'],
            'taxLabel' => ['required', 'string', 'max:20'],
            'serviceChargeRate' => ['required', 'numeric', 'min:0', 'max:100'],
            'paymentMethods' => ['array'],
            'paymentMethods.*' => [Rule::enum(PaymentMethod::class)],
            'receiptWidth' => ['required', Rule::in(['58', '80'])],
            'receiptHeader' => ['nullable', 'string', 'max:300'],
            'receiptFooter' => ['nullable', 'string', 'max:300'],
        ]);

        if (! $this->inheritQris && $this->qrisPayload !== '') {
            $problem = Qris::problem($this->qrisPayload) ?? (Qris::isDynamic($this->qrisPayload) ? 'Ini QRIS dinamis sekali pakai. Pakai QRIS statis outlet.' : null);

            if ($problem) {
                $this->addError('qrisPayload', $problem);

                return;
            }
        }

        OutletSettings::applySections($outlet->id, [
            'tax' => ['inherit' => $this->inheritTax, 'enabled' => $this->taxEnabled, 'rate' => $this->taxRate ?: '0', 'label' => $this->taxLabel],
            'service' => ['inherit' => $this->inheritService, 'rate' => $this->serviceChargeRate, 'dine_in_only' => $this->serviceChargeDineInOnly],
            'payments' => ['inherit' => $this->inheritPayments, 'methods' => $this->paymentMethods],
            'receipt' => ['inherit' => $this->inheritReceipt, 'width' => $this->receiptWidth, 'header' => $this->receiptHeader, 'footer' => $this->receiptFooter, 'auto_print' => $this->autoPrint],
            'qris' => ['inherit' => $this->inheritQris, 'payload' => $this->qrisPayload],
        ]);

        $this->dispatch('close-modal', 'outlet-config');
        $this->dispatch('notify', message: "Pengaturan {$outlet->name} disimpan.");
    }

    public function openCopy(int $id): void
    {
        abort_unless($this->canManage(), 403);

        $this->copyingToId = $id;
        $this->copySourceId = '';
        $this->resetValidation();
        $this->dispatch('open-modal', 'outlet-copy');
    }

    public function copyConfiguration(OutletService $service): void
    {
        abort_unless($this->canManage(), 403);

        $this->validate(['copySourceId' => ['required', 'integer', TenantRule::exists('outlets', 'id')]], ['copySourceId.required' => 'Pilih outlet sumber.']);

        $target = Outlet::query()->findOrFail($this->copyingToId);
        $source = Outlet::query()->findOrFail((int) $this->copySourceId);

        $service->copyConfiguration($source, $target);
        $this->dispatch('close-modal', 'outlet-copy');
        $this->dispatch('notify', message: "Pengaturan dan harga {$source->name} disalin ke {$target->name}.");
    }

    public function render()
    {
        return view('livewire.settings.outlets');
    }

    /**
     * @param  callable(): mixed  $action
     */
    private function run(callable $action, ?string $success): void
    {
        abort_unless($this->canManage(), 403);

        try {
            $action();
        } catch (ValidationException $exception) {
            $this->dispatch('notify', message: collect($exception->errors())->flatten()->first(), type: 'error');

            return;
        }

        $this->forgetComputed();

        if ($success) {
            $this->dispatch('notify', message: $success);
        }
    }

    private function forgetComputed(): void
    {
        unset($this->outlets, $this->operationalIds, $this->quota, $this->accessUsers);
    }
}
