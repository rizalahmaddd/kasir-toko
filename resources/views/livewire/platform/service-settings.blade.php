@php
    use App\Support\NumberFormatter as Num;
@endphp

<div class="space-y-4 sm:space-y-6">
    <p class="text-xs text-slate-400">Aturan pendaftaran berlaku untuk toko yang baru mendaftar. Perubahan batas paket langsung berlaku untuk semua toko di paket itu, tetapi data yang sudah ada tidak dihapus.</p>

    <form wire:submit="save" class="grid lg:grid-cols-2 gap-4 sm:gap-6 items-start">
        <section class="bg-slate-900/80 border border-slate-800/80 rounded-xl p-4 sm:p-5 space-y-3.5">
            <h3 class="text-sm font-bold text-slate-100 flex items-center gap-2"><i data-lucide="user-plus" class="w-4 h-4 text-slate-400"></i> Pendaftaran</h3>
            <x-checkbox-card wire:model="registrationOpen" label="Buka pendaftaran toko baru" description="Kalau dimatikan, halaman daftar di web dan aplikasi mobile menolak pendaftaran. Toko yang sudah ada tetap bisa masuk." />
            <div>
                <x-input-label for="trialDays" value="Lama uji coba (hari) *" />
                <x-text-input wire:model="trialDays" id="trialDays" type="number" min="1" max="90" class="w-full sm:w-40 tabular-nums" />
                <p class="text-[11px] text-slate-400 mt-1">Dihitung sejak toko mendaftar. Perpanjangan per toko diatur dari halaman Toko Pelanggan.</p>
                <x-input-error :messages="$errors->get('trialDays')" class="mt-1.5" />
            </div>
        </section>

        <section class="bg-slate-900/80 border border-slate-800/80 rounded-xl p-4 sm:p-5 space-y-3.5">
            <h3 class="text-sm font-bold text-slate-100 flex items-center gap-2"><i data-lucide="message-circle" class="w-4 h-4 text-slate-400"></i> Info untuk toko yang terblokir</h3>
            <div>
                <x-input-label for="supportContact" value="Kontak admin layanan" />
                <x-text-input wire:model="supportContact" id="supportContact" class="w-full" placeholder="Mis. WhatsApp 0812-3456-7890" />
                <x-input-error :messages="$errors->get('supportContact')" class="mt-1.5" />
            </div>
            <div>
                <x-input-label for="paymentInstructions" value="Cara pembayaran langganan" />
                <x-textarea wire:model="paymentInstructions" id="paymentInstructions" rows="4" placeholder="Mis. Transfer ke BCA 123456789 a.n. PT Contoh, lalu kirim bukti ke WhatsApp di atas." />
                <p class="text-[11px] text-slate-400 mt-1">Tampil di halaman langganan saat masa aktif toko habis, beserta daftar harga paket.</p>
                <x-input-error :messages="$errors->get('paymentInstructions')" class="mt-1.5" />
            </div>
        </section>

        <div class="lg:col-span-2">
            <x-primary-button wire:loading.attr="disabled">
                <x-loading-label target="save" loading="Menyimpan...">Simpan Pengaturan</x-loading-label>
            </x-primary-button>
        </div>
    </form>

    <section class="bg-slate-900/80 border border-slate-800/80 rounded-xl overflow-hidden">
        <div class="p-4 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-100 flex items-center gap-2"><i data-lucide="layers" class="w-4 h-4 text-slate-400"></i> Paket Langganan</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Kosongkan batas untuk tanpa batas. Harga hanya informasi, pembayaran tetap dicatat manual.</p>
            </div>
            <x-primary-button size="sm" type="button" wire:click="openCreatePlan">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah Paket
            </x-primary-button>
        </div>

        <x-table class="!rounded-none !border-0 !shadow-none">
            <x-slot:header>
                <tr>
                    <x-table.th>Paket</x-table.th>
                    <x-table.th align="right">Harga / Bulan</x-table.th>
                    <x-table.th align="right">Pengguna</x-table.th>
                    <x-table.th align="right">Produk</x-table.th>
                    <x-table.th align="right">Toko</x-table.th>
                    <x-table.th align="right">Aksi</x-table.th>
                </tr>
            </x-slot:header>
            <tbody class="divide-y divide-slate-800/60">
                @foreach ($plans as $key => $plan)
                    <x-table.tr wire:key="plan-{{ $key }}">
                        <x-table.td>
                            <span class="font-medium text-slate-100">{{ $plan['label'] }}</span>
                            <div class="font-mono text-[11px] text-slate-400">{{ $key }}</div>
                        </x-table.td>
                        <x-table.td align="right" class="tabular-nums text-slate-300">{{ $plan['price'] !== null ? Num::currency($plan['price']) : '-' }}</x-table.td>
                        <x-table.td align="right" class="tabular-nums text-slate-300">{{ $plan['max_users'] ?? 'Tanpa batas' }}</x-table.td>
                        <x-table.td align="right" class="tabular-nums text-slate-300">{{ $plan['max_products'] !== null ? Num::quantity($plan['max_products']) : 'Tanpa batas' }}</x-table.td>
                        <x-table.td align="right" class="tabular-nums text-slate-300">{{ (int) ($planUsage[$key] ?? 0) }}</x-table.td>
                        <x-table.td align="right">
                            <div class="flex items-center justify-end gap-1">
                                <x-icon-button icon="pencil" :label="'Edit paket '.$plan['label']" tone="edit" wire:click="openEditPlan('{{ $key }}')" />
                                @if ($key !== \App\Models\Tenant::PLAN_TRIAL && ! ($planUsage[$key] ?? 0))
                                    <x-icon-button icon="trash-2" :label="'Hapus paket '.$plan['label']" tone="danger" wire:click="confirmDeletePlan('{{ $key }}')" />
                                @endif
                            </div>
                        </x-table.td>
                    </x-table.tr>
                @endforeach
            </tbody>
        </x-table>
    </section>

    <x-record-form-modal name="plan-form" :title="$editingPlan ? 'Edit Paket' : 'Tambah Paket'" subtitle="Nama, harga, dan batas paket" icon="layers" max-width="md" close-action="closePlanModal">
        <form wire:submit="savePlan" class="space-y-4">
            <div>
                <x-input-label for="planKey" value="Kode Paket *" />
                <x-text-input wire:model="planKey" id="planKey" class="w-full font-mono" placeholder="mis. premium" :disabled="$editingPlan !== null" />
                <p class="mt-1 text-[11px] text-slate-400">Disimpan di data toko, jadi tidak bisa diubah setelah dibuat.</p>
                <x-input-error :messages="$errors->get('planKey')" class="mt-1.5" />
            </div>
            <div>
                <x-input-label for="planLabel" value="Nama Paket *" />
                <x-text-input wire:model="planLabel" id="planLabel" class="w-full" />
                <x-input-error :messages="$errors->get('planLabel')" class="mt-1.5" />
            </div>
            <div>
                <x-input-label for="planPrice" value="Harga per Bulan (Rp)" />
                <x-text-input wire:model="planPrice" id="planPrice" inputmode="numeric" class="w-full tabular-nums" placeholder="Kosongkan kalau tidak ditampilkan" />
                <x-input-error :messages="$errors->get('planPrice')" class="mt-1.5" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="planMaxUsers" value="Batas Pengguna" />
                    <x-text-input wire:model="planMaxUsers" id="planMaxUsers" inputmode="numeric" class="w-full tabular-nums" placeholder="Tanpa batas" />
                    <x-input-error :messages="$errors->get('planMaxUsers')" class="mt-1.5" />
                </div>
                <div>
                    <x-input-label for="planMaxProducts" value="Batas Produk" />
                    <x-text-input wire:model="planMaxProducts" id="planMaxProducts" inputmode="numeric" class="w-full tabular-nums" placeholder="Tanpa batas" />
                    <x-input-error :messages="$errors->get('planMaxProducts')" class="mt-1.5" />
                </div>
            </div>

            <x-modal-actions>
                <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled">
                    <x-loading-label target="savePlan" loading="Menyimpan...">Simpan Paket</x-loading-label>
                </x-primary-button>
            </x-modal-actions>
        </form>
    </x-record-form-modal>

    <x-confirm-delete-modal title="Hapus paket ini?" description="Paket yang belum dipakai toko mana pun akan hilang dari pilihan paket." />
</div>
