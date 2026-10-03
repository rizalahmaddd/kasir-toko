<?php

namespace App\Livewire\Platform;

use App\Models\Setting;
use App\Models\Tenant;
use App\Support\SaasPlans;
use App\Support\SaasSettings;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app', ['heading' => 'Pengaturan Layanan'])]
#[Title('Pengaturan Layanan')]
class ServiceSettings extends Component
{
    public bool $registrationOpen = true;

    public string $trialDays = '';

    public string $supportContact = '';

    public string $paymentInstructions = '';

    public ?string $editingPlan = null;

    public ?string $deletingPlan = null;

    public string $planKey = '';

    public string $planLabel = '';

    public string $planPrice = '';

    public string $planMaxUsers = '';

    public string $planMaxProducts = '';

    public function mount(): void
    {
        $this->registrationOpen = SaasSettings::registrationOpen();
        $this->trialDays = (string) SaasSettings::trialDays();
        $this->supportContact = SaasSettings::supportContact() ?? '';
        $this->paymentInstructions = SaasSettings::paymentInstructions() ?? '';
    }

    public function save(): void
    {
        $this->authorizeManage();

        $validated = $this->validate([
            'registrationOpen' => ['boolean'],
            'trialDays' => ['required', 'integer', 'min:1', 'max:90'],
            'supportContact' => ['nullable', 'string', 'max:200'],
            'paymentInstructions' => ['nullable', 'string', 'max:1000'],
        ], [], ['trialDays' => 'lama uji coba', 'supportContact' => 'kontak admin', 'paymentInstructions' => 'cara pembayaran']);

        Setting::put(SaasSettings::REGISTRATION_OPEN, $validated['registrationOpen'] ? '1' : '0');
        Setting::put(SaasSettings::TRIAL_DAYS, (string) (int) $validated['trialDays']);
        Setting::put(SaasSettings::SUPPORT_CONTACT, trim((string) $validated['supportContact']) ?: null);
        Setting::put(SaasSettings::PAYMENT_INSTRUCTIONS, trim((string) $validated['paymentInstructions']) ?: null);

        $this->dispatch('notify', message: 'Pengaturan layanan disimpan.');
    }

    public function openCreatePlan(): void
    {
        $this->authorizeManage();
        $this->resetPlanForm();
        $this->dispatch('open-modal', 'plan-form');
    }

    public function openEditPlan(string $key): void
    {
        $this->authorizeManage();

        $plan = SaasPlans::find($key);
        abort_if($plan === null, 404);

        $this->resetPlanForm();
        $this->editingPlan = $key;
        $this->planKey = $key;
        $this->planLabel = $plan['label'];
        $this->planPrice = (string) ($plan['price'] ?? '');
        $this->planMaxUsers = (string) ($plan['max_users'] ?? '');
        $this->planMaxProducts = (string) ($plan['max_products'] ?? '');
        $this->dispatch('open-modal', 'plan-form');
    }

    public function savePlan(): void
    {
        $this->authorizeManage();

        $this->planKey = strtolower(trim($this->planKey));
        foreach (['planPrice', 'planMaxUsers', 'planMaxProducts'] as $field) {
            $this->{$field} = preg_replace('/\D/', '', $this->{$field}) ?? '';
        }

        $plans = SaasPlans::all();
        $validated = $this->validate([
            'planKey' => $this->editingPlan !== null ? [] : ['required', 'string', 'min:2', 'max:20', 'regex:/^[a-z][a-z0-9_]*$/', Rule::notIn(array_keys($plans))],
            'planLabel' => ['required', 'string', 'max:50'],
            'planPrice' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'planMaxUsers' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'planMaxProducts' => ['nullable', 'integer', 'min:1', 'max:10000000'],
        ], ['planKey.regex' => 'Kode paket hanya huruf kecil, angka, dan garis bawah, diawali huruf.', 'planKey.not_in' => 'Kode paket sudah dipakai.'], [
            'planKey' => 'kode paket', 'planLabel' => 'nama paket', 'planPrice' => 'harga', 'planMaxUsers' => 'batas pengguna', 'planMaxProducts' => 'batas produk',
        ]);

        $key = $this->editingPlan ?? $validated['planKey'];
        $before = $plans[$key] ?? null;
        $plans[$key] = [
            'label' => trim($validated['planLabel']),
            'price' => filled($validated['planPrice']) ? (int) $validated['planPrice'] : null,
            'max_users' => filled($validated['planMaxUsers']) ? (int) $validated['planMaxUsers'] : null,
            'max_products' => filled($validated['planMaxProducts']) ? (int) $validated['planMaxProducts'] : null,
        ];

        SaasPlans::save($plans);

        activity('platform')->event($before ? 'updated' : 'created')
            ->withProperties(['plan' => $key, 'old' => $before, 'attributes' => $plans[$key]])
            ->log($before ? "Paket {$plans[$key]['label']} diubah." : "Paket {$plans[$key]['label']} ditambahkan.");

        $this->dispatch('close-modal', 'plan-form');
        $this->resetPlanForm();
        $this->dispatch('notify', message: 'Paket disimpan.');
    }

    public function closePlanModal(): void
    {
        $this->resetPlanForm();
        $this->dispatch('close-modal', 'plan-form');
    }

    public function confirmDeletePlan(string $key): void
    {
        $this->authorizeManage();
        $this->deletingPlan = $key;
        $this->dispatch('open-modal', 'confirm-delete');
    }

    public function cancelDelete(): void
    {
        $this->deletingPlan = null;
        $this->dispatch('close-modal', 'confirm-delete');
    }

    public function delete(): void
    {
        $this->authorizeManage();

        $key = (string) $this->deletingPlan;
        $plans = SaasPlans::all();
        $this->cancelDelete();

        if (! isset($plans[$key])) {
            return;
        }

        if (SaasPlans::isUsed($key)) {
            $this->dispatch('notify', message: 'Paket ini masih dipakai toko atau merupakan paket uji coba, jadi tidak bisa dihapus.', type: 'error');

            return;
        }

        $label = $plans[$key]['label'];
        unset($plans[$key]);
        SaasPlans::save($plans);

        activity('platform')->event('deleted')
            ->withProperties(['plan' => $key])
            ->log("Paket {$label} dihapus.");

        $this->dispatch('notify', message: "Paket {$label} dihapus.");
    }

    public function render()
    {
        $usage = Tenant::query()->selectRaw('plan, count(*) as total')->groupBy('plan')->pluck('total', 'plan');

        return view('livewire.platform.service-settings', [
            'plans' => SaasPlans::all(),
            'planUsage' => $usage,
        ]);
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->can('manage-platform'), 403);
    }

    private function resetPlanForm(): void
    {
        $this->reset(['editingPlan', 'planKey', 'planLabel', 'planPrice', 'planMaxUsers', 'planMaxProducts']);
        $this->resetErrorBag();
    }
}
