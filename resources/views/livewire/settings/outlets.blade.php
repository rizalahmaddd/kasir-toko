@php
    $quota = $this->quota;
    $outlets = $this->outlets;
    $operational = $this->operationalIds;
    $canManage = $this->canManage();
@endphp

<div class="space-y-4 sm:space-y-6">
    {{-- Titik fokus: kuota outlet paket ini --}}
    <section class="rounded-2xl bg-gradient-to-br from-slate-900 to-slate-800 border border-slate-800 p-4 sm:p-6 shadow-lg shadow-slate-950/30">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-400">Outlet aktif · Paket {{ $quota['plan'] }}</p>
                <p class="mt-1 text-3xl font-extrabold text-slate-100 tabular-nums">{{ $quota['used'] }}<span class="text-lg font-bold text-slate-400"> / {{ $quota['max'] }}</span></p>
                <p class="mt-1 text-xs text-slate-400">
                    @if ($quota['canAdd'])
                        Masih bisa menambah {{ $quota['max'] - $quota['used'] }} outlet. Produk, kategori, dan pelanggan dipakai bersama; stok, shift, dan transaksi dicatat per outlet.
                    @elseif ($quota['max'] <= 1)
                        Paket ini hanya mendukung satu outlet. Tambah outlet tersedia di paket Pro, kelola langganan di menu Paket & Langganan.
                    @else
                        Batas outlet paket ini sudah terpakai. Nonaktifkan outlet yang tidak dipakai atau naikkan paket.
                    @endif
                </p>
            </div>
            @if ($canManage)
                <x-primary-button type="button" wire:click="openCreate" :disabled="! $quota['canAdd']" class="w-full sm:w-auto shrink-0">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Outlet</span>
                </x-primary-button>
            @endif
        </div>
    </section>

    @if ($outlets->isEmpty())
        <div class="bg-slate-900/80 rounded-xl border border-slate-800/80 overflow-hidden">
            <x-empty-state icon="store" title="Belum ada outlet" description="Outlet utama dibuat otomatis saat toko terdaftar. Hubungi admin layanan jika daftar ini kosong." />
        </div>
    @else
        <x-table>
            <x-slot:header>
                <tr>
                    <x-table.th>Outlet</x-table.th>
                    <x-table.th>Alamat</x-table.th>
                    <x-table.th>Status</x-table.th>
                    <x-table.th>Pengguna</x-table.th>
                    <x-table.th align="right">Aksi</x-table.th>
                </tr>
            </x-slot:header>
            <tbody class="divide-y divide-slate-800/60">
                @foreach ($outlets as $outlet)
                    @php
                        $locked = $outlet->is_active && ! in_array($outlet->id, $operational, true);
                        $movable = $canManage && $outlet->is_active && ! $outlet->is_primary && $outlets->where('is_primary', false)->where('is_active', true)->count() > 1;
                    @endphp
                    <x-table.tr wire:key="outlet-{{ $outlet->id }}">
                        <x-table.td>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-medium text-slate-100">{{ $outlet->name }}</span>
                                <span class="font-mono text-[11px] text-slate-400">{{ $outlet->code }}</span>
                                @if ($outlet->is_primary)
                                    <x-badge color="sky">UTAMA</x-badge>
                                @endif
                            </div>
                            @if ($outlet->phone)
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $outlet->phone }}</p>
                            @endif
                        </x-table.td>
                        <x-table.td data-label="Alamat" class="text-slate-300 max-w-xs truncate">{{ $outlet->address ?: '-' }}</x-table.td>
                        <x-table.td data-label="Status">
                            @if (! $outlet->is_active)
                                <x-badge color="slate">NONAKTIF</x-badge>
                            @elseif ($locked)
                                <x-badge color="amber">TERKUNCI PAKET</x-badge>
                            @else
                                <x-badge color="emerald">AKTIF</x-badge>
                            @endif
                        </x-table.td>
                        <x-table.td data-label="Pengguna" class="text-slate-300 tabular-nums">{{ $outlet->users_count }}</x-table.td>
                        <x-table.td align="right" data-label="Aksi">
                            @if ($canManage)
                                <div class="flex items-center justify-end gap-1">
                                    @if ($movable)
                                        <x-icon-button icon="arrow-up" :label="'Naikkan prioritas '.$outlet->name" wire:click="move({{ $outlet->id }}, 'up')" />
                                        <x-icon-button icon="arrow-down" :label="'Turunkan prioritas '.$outlet->name" wire:click="move({{ $outlet->id }}, 'down')" />
                                    @endif
                                    <x-icon-button icon="pencil" :label="'Edit '.$outlet->name" tone="edit" wire:click="openEdit({{ $outlet->id }})" />
                                    <x-icon-button icon="sliders-horizontal" :label="'Pajak, pembayaran, dan struk '.$outlet->name" wire:click="openConfig({{ $outlet->id }})" />
                                    <x-dropdown width="64">
                                        <x-slot:trigger>
                                            <x-icon-button icon="ellipsis" :label="'Aksi lain '.$outlet->name" />
                                        </x-slot:trigger>
                                        <x-slot:content>
                                            <x-dropdown-link href="#" wire:click.prevent="openAccess({{ $outlet->id }})">Atur akses pengguna</x-dropdown-link>
                                            @if ($outlets->count() > 1)
                                                <x-dropdown-link href="#" wire:click.prevent="openCopy({{ $outlet->id }})">Salin pengaturan &amp; harga dari outlet lain</x-dropdown-link>
                                            @endif
                                            @if (! $outlet->is_primary && $outlet->is_active)
                                                <x-dropdown-link href="#" wire:click.prevent="setPrimary({{ $outlet->id }})">Jadikan outlet utama</x-dropdown-link>
                                            @endif
                                            @if (! $outlet->is_primary)
                                                <x-dropdown-link href="#" wire:click.prevent="toggleActive({{ $outlet->id }})">{{ $outlet->is_active ? 'Nonaktifkan outlet' : 'Aktifkan kembali' }}</x-dropdown-link>
                                                <x-dropdown-link href="#" wire:click.prevent="confirmDelete({{ $outlet->id }})" class="text-rose-400 hover:text-rose-300">Hapus outlet</x-dropdown-link>
                                            @endif
                                        </x-slot:content>
                                    </x-dropdown>
                                </div>
                            @endif
                        </x-table.td>
                    </x-table.tr>
                @endforeach
            </tbody>
        </x-table>

        <p class="text-[11px] text-slate-400">
            Urutan prioritas menentukan outlet mana yang tetap bisa bertransaksi bila batas paket lebih kecil dari jumlah outlet. Outlet terkunci tetap bisa dilihat datanya. Saat jumlah outlet melebihi batas, outlet yang beroperasi hanya bisa diganti sekali per 30 hari.
        </p>
    @endif

    {{-- Tambah / ubah outlet --}}
    <x-record-form-modal
        :title="$editingId ? 'Edit Outlet' : 'Tambah Outlet'"
        subtitle="Identitas outlet tampil di struk dan nomor transaksi"
        icon="store"
        max-width="lg"
    >
        <form wire:submit="save" class="space-y-4">
            <div class="grid sm:grid-cols-[minmax(0,1fr)_9rem] gap-3.5">
                <div>
                    <x-input-label for="outlet-name" value="Nama Outlet *" />
                    <x-text-input wire:model="name" id="outlet-name" class="w-full" placeholder="Contoh: Cabang Dago" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
                </div>
                <div>
                    <x-input-label for="outlet-code" value="Kode *" />
                    <x-text-input wire:model="code" id="outlet-code" class="w-full font-mono uppercase" maxlength="10" placeholder="DGO" />
                    <x-input-error :messages="$errors->get('code')" class="mt-1.5" />
                </div>
            </div>
            <p class="text-[11px] text-slate-400 -mt-2">Kode dipakai di nomor transaksi, mis. TRX-DGO-2026-000001. Tidak bisa diubah setelah outlet dipakai bertransaksi.</p>
            <div>
                <x-input-label for="outlet-address" value="Alamat" />
                <x-textarea wire:model="address" id="outlet-address" rows="2" placeholder="Alamat yang dicetak di struk outlet ini" />
                <x-input-error :messages="$errors->get('address')" class="mt-1.5" />
            </div>
            <div>
                <x-input-label for="outlet-phone" value="Telepon" />
                <x-text-input wire:model="phone" id="outlet-phone" class="w-full" inputmode="tel" />
                <x-input-error :messages="$errors->get('phone')" class="mt-1.5" />
            </div>

            @unless ($editingId)
                @if ($outlets->isNotEmpty())
                    <div>
                        <x-input-label for="outlet-copy" value="Salin pengaturan & harga dari" />
                        <x-select wire:model="copyFromId" id="outlet-copy">
                            <option value="">Tidak disalin (ikuti pengaturan toko)</option>
                            @foreach ($outlets as $source)
                                <option value="{{ $source->id }}">{{ $source->name }}</option>
                            @endforeach
                        </x-select>
                        <p class="text-[11px] text-slate-400 mt-1">Pajak, metode bayar, struk, dan harga jual khusus outlet disalin sebagai titik awal. Setelah itu bisa diubah sendiri tanpa memengaruhi outlet sumber. Stok tidak disalin.</p>
                        <x-input-error :messages="$errors->get('copyFromId')" class="mt-1.5" />
                    </div>
                @endif
            @endunless

            <x-modal-actions>
                <x-secondary-button wire:click="closeModal">Batal</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled">
                    <x-loading-label target="save" loading="Menyimpan...">{{ $editingId ? 'Perbarui Outlet' : 'Simpan Outlet' }}</x-loading-label>
                </x-primary-button>
            </x-modal-actions>
        </form>
    </x-record-form-modal>

    {{-- Akses pengguna --}}
    <x-record-form-modal name="outlet-access" title="Akses Pengguna" subtitle="Siapa yang boleh memakai outlet ini" icon="users" max-width="lg" close-action="closeAuxModal('outlet-access')">
        <div class="space-y-3">
            <p class="text-[11px] text-slate-400">Pemilik dan pengguna bertanda "semua outlet" selalu punya akses. Pengguna lain hanya melihat outlet yang dicentang.</p>
            <div class="space-y-2 max-h-[50vh] overflow-y-auto custom-scrollbar">
                @foreach ($this->accessUsers as $accessUser)
                    @php $everywhere = $accessUser->hasAllOutletAccess(); @endphp
                    <label wire:key="access-{{ $accessUser->id }}" @class(['flex items-center gap-3 min-h-[48px] px-3 rounded-lg border border-slate-800 bg-slate-950 text-xs', 'opacity-70' => $everywhere, 'cursor-pointer' => ! $everywhere])>
                        <x-checkbox wire:model="accessUserIds" value="{{ $accessUser->id }}" :disabled="$everywhere" :checked="$everywhere" />
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold text-slate-200 truncate">{{ $accessUser->name }}</span>
                            <span class="block text-slate-400 truncate">{{ $accessUser->username }}</span>
                        </span>
                        @if ($everywhere)
                            <x-badge color="sky">SEMUA OUTLET</x-badge>
                        @endif
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('accessUserIds')" />
            <x-modal-actions>
                <x-secondary-button type="button" @click="$dispatch('close-modal', 'outlet-access')">Batal</x-secondary-button>
                <x-primary-button type="button" wire:click="saveAccess" wire:loading.attr="disabled">
                    <x-loading-label target="saveAccess" loading="Menyimpan...">Simpan Akses</x-loading-label>
                </x-primary-button>
            </x-modal-actions>
        </div>
    </x-record-form-modal>

    {{-- Pajak, metode bayar, dan struk per outlet --}}
    <x-record-form-modal name="outlet-config" title="Pajak, Pembayaran & Struk" subtitle="Kosongkan penimpaan untuk mengikuti pengaturan toko" icon="sliders-horizontal" max-width="2xl" close-action="closeAuxModal('outlet-config')">
        <form wire:submit="saveConfig" class="space-y-4">
            <section class="space-y-3 rounded-xl border border-slate-800 p-3.5">
                <x-checkbox-card wire:model.live="inheritTax" label="Pajak ikut pengaturan toko" description="Matikan untuk memakai tarif pajak khusus outlet ini." />
                @unless ($inheritTax)
                    <x-checkbox-card wire:model.live="taxEnabled" label="Tambahkan pajak ke setiap transaksi di outlet ini" />
                    @if ($taxEnabled)
                        <div class="grid grid-cols-2 gap-3.5">
                            <div>
                                <x-input-label for="cfg-tax-label" value="Nama pajak" />
                                <x-text-input wire:model="taxLabel" id="cfg-tax-label" class="w-full" />
                                <x-input-error :messages="$errors->get('taxLabel')" class="mt-1.5" />
                            </div>
                            <div>
                                <x-input-label for="cfg-tax-rate" value="Tarif (%)" />
                                <x-text-input wire:model="taxRate" id="cfg-tax-rate" inputmode="decimal" class="w-full font-mono" />
                                <x-input-error :messages="$errors->get('taxRate')" class="mt-1.5" />
                            </div>
                        </div>
                    @endif
                @endunless
            </section>

            <section class="space-y-3 rounded-xl border border-slate-800 p-3.5">
                <x-checkbox-card wire:model.live="inheritService" label="Service charge ikut pengaturan toko" description="Matikan untuk memakai tarif service charge khusus outlet ini." />
                @unless ($inheritService)
                    <div>
                        <x-input-label for="cfg-service-rate" value="Service charge (%)" />
                        <x-text-input wire:model="serviceChargeRate" id="cfg-service-rate" inputmode="decimal" class="w-full font-mono" placeholder="0 = tidak dipungut" />
                        <x-input-error :messages="$errors->get('serviceChargeRate')" class="mt-1.5" />
                    </div>
                    @if (\App\Support\Features::enabled('business.order-type'))
                        <x-checkbox-card wire:model="serviceChargeDineInOnly" label="Hanya untuk makan di tempat" />
                    @endif
                @endunless
            </section>

            <section class="space-y-3 rounded-xl border border-slate-800 p-3.5">
                <x-checkbox-card wire:model.live="inheritPayments" label="Metode pembayaran ikut pengaturan toko" description="Matikan untuk memilih metode yang tersedia di kasir outlet ini." />
                @unless ($inheritPayments)
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach (\App\Enums\PaymentMethod::cases() as $method)
                            <label @class(['flex items-center gap-2.5 min-h-[48px] px-3 rounded-lg border border-slate-800 bg-slate-950 text-xs font-semibold text-slate-200', 'opacity-70' => $method->value === 'cash', 'cursor-pointer' => $method->value !== 'cash'])>
                                <x-checkbox wire:model="paymentMethods" value="{{ $method->value }}" :disabled="$method->value === 'cash'" :checked="$method->value === 'cash'" />
                                <i data-lucide="{{ $method->icon() }}" class="w-4 h-4 text-slate-400"></i>
                                {{ $method->shortLabel() }}
                            </label>
                        @endforeach
                    </div>
                    <p class="text-[11px] text-slate-400">Tunai selalu aktif karena dipakai untuk kembalian dan rekap laci.</p>
                @endunless
            </section>

            <section class="space-y-3 rounded-xl border border-slate-800 p-3.5">
                <x-checkbox-card wire:model.live="inheritReceipt" label="Struk ikut pengaturan toko" description="Matikan untuk mengatur lebar kertas, teks atas dan bawah, serta cetak otomatis khusus outlet ini." />
                @unless ($inheritReceipt)
                    <div>
                        <x-input-label value="Lebar kertas printer thermal" />
                        <x-segmented class="w-full sm:w-auto sm:inline-flex [&>*]:flex-1">
                            <x-tab-button :active="$receiptWidth === '58'" wire:click="$set('receiptWidth', '58')">58 mm</x-tab-button>
                            <x-tab-button :active="$receiptWidth === '80'" wire:click="$set('receiptWidth', '80')">80 mm</x-tab-button>
                        </x-segmented>
                    </div>
                    <div>
                        <x-input-label for="cfg-header" value="Teks tambahan di atas struk" />
                        <x-textarea wire:model="receiptHeader" id="cfg-header" rows="2" />
                        <x-input-error :messages="$errors->get('receiptHeader')" class="mt-1.5" />
                    </div>
                    <div>
                        <x-input-label for="cfg-footer" value="Teks di bawah struk" />
                        <x-textarea wire:model="receiptFooter" id="cfg-footer" rows="2" />
                        <x-input-error :messages="$errors->get('receiptFooter')" class="mt-1.5" />
                    </div>
                    <x-checkbox-card wire:model="autoPrint" label="Cetak struk otomatis setelah bayar" />
                @endunless
            </section>

            <section class="space-y-3 rounded-xl border border-slate-800 p-3.5">
                <x-checkbox-card wire:model.live="inheritQris" label="QRIS ikut pengaturan toko" description="Matikan bila outlet ini punya QRIS statis sendiri." />
                @unless ($inheritQris)
                    <div>
                        <x-input-label for="cfg-qris" value="Teks QRIS statis outlet" />
                        <x-textarea wire:model="qrisPayload" id="cfg-qris" rows="3" class="font-mono text-[11px]" placeholder="000201010211..." />
                        <p class="text-[11px] text-slate-400 mt-1">Kosongkan untuk mematikan QRIS bernominal di outlet ini. Gambar QRIS bisa diunggah dari Pengaturan Kasir lalu teksnya disalin ke sini.</p>
                        <x-input-error :messages="$errors->get('qrisPayload')" class="mt-1.5" />
                    </div>
                @endunless
            </section>

            <x-modal-actions>
                <x-secondary-button type="button" @click="$dispatch('close-modal', 'outlet-config')">Batal</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled">
                    <x-loading-label target="saveConfig" loading="Menyimpan...">Simpan Pengaturan Outlet</x-loading-label>
                </x-primary-button>
            </x-modal-actions>
        </form>
    </x-record-form-modal>

    {{-- Salin pengaturan & harga --}}
    <x-modal name="outlet-copy" :show="false" max-width="md">
        <div class="p-4 sm:p-6 pb-[calc(1rem+env(safe-area-inset-bottom))] sm:pb-6 space-y-4">
            <x-modal-header icon="copy" title="Salin pengaturan & harga">Pajak, metode bayar, struk, dan harga jual khusus outlet ini diganti dengan milik outlet sumber.</x-modal-header>
            <div>
                <x-input-label for="copy-source" value="Salin dari" />
                <x-select wire:model="copySourceId" id="copy-source">
                    <option value="">Pilih outlet sumber</option>
                    @foreach ($outlets->where('id', '!=', $copyingToId) as $source)
                        <option value="{{ $source->id }}">{{ $source->name }}</option>
                    @endforeach
                </x-select>
                <x-input-error :messages="$errors->get('copySourceId')" class="mt-1.5" />
            </div>
            <div class="bg-amber-950/20 border border-amber-900/30 rounded-xl p-3 text-xs text-amber-300/90 flex items-center gap-2">
                <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0 text-amber-400"></i>
                <span>Penimpaan yang sudah ada di outlet ini akan diganti. Stok dan transaksi tidak berubah.</span>
            </div>
            <x-modal-actions>
                <x-secondary-button type="button" @click="$dispatch('close-modal', 'outlet-copy')">Batal</x-secondary-button>
                <x-primary-button type="button" wire:click="copyConfiguration" wire:loading.attr="disabled">
                    <x-loading-label target="copyConfiguration" loading="Menyalin...">Salin Sekarang</x-loading-label>
                </x-primary-button>
            </x-modal-actions>
        </div>
    </x-modal>

    <x-confirm-delete-modal title="Hapus outlet ini?" description="Hanya outlet tanpa riwayat transaksi atau stok yang bisa dihapus. Selain itu, nonaktifkan saja." />
</div>
