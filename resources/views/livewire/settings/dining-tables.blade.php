<div class="space-y-4 sm:space-y-6">
    @unless ($this->featureOn)
        <div class="rounded-xl border border-amber-500/30 bg-amber-500/5 p-4 text-xs text-amber-200 flex items-start gap-3">
            <i data-lucide="triangle-alert" class="w-4 h-4 shrink-0 text-amber-400 mt-0.5"></i>
            <p>Pesan Lewat QR belum menyala di outlet {{ $this->outlet->name }}. Nyalakan bersama Tipe Pesanan & Meja di <x-feature-link :href="route('settings.features')" wire:navigate class="font-semibold underline">Pengaturan Fitur</x-feature-link> atau di kapabilitas outlet. Meja dan QR tetap bisa disiapkan dari sekarang.</p>
        </div>
    @endunless

    <section class="rounded-2xl border border-slate-800 bg-gradient-to-br from-slate-900 to-slate-800 shadow-lg p-4 sm:p-6 grid gap-5 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
        <div class="space-y-3 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-base sm:text-lg font-bold text-slate-100">Pemesanan QR di {{ $this->outlet->name }}</h2>
                @if ($this->closedReason === null)
                    <x-badge color="emerald">TERBUKA</x-badge>
                @else
                    <x-badge color="{{ $this->closedReason === 'no_shift' ? 'amber' : 'slate' }}">TUTUP</x-badge>
                @endif
            </div>

            <p class="text-sm text-slate-300 leading-relaxed">
                @if ($this->closedReason === null)
                    Pelanggan yang memindai QR bisa memesan sekarang. Pesanan masuk ke kotak masuk kasir.
                @elseif ($this->closedReason === 'no_shift')
                    Sakelar sudah dibuka, tapi belum ada shift kasir yang berjalan di outlet ini. Pesanan butuh kasir yang menanggapi, jadi pelanggan hanya bisa melihat menu sampai ada yang membuka shift di outlet {{ $this->outlet->name }} lewat layar Kasir.
                @elseif ($this->closedReason === 'disabled')
                    Pelanggan yang memindai QR hanya bisa melihat menu. Buka pemesanan saat outlet siap menerima pesanan.
                @else
                    {{ \App\Services\Pos\SelfOrderGate::message($this->closedReason) }}
                @endif
            </p>

            @unless ($hasQris)
                <p class="text-xs text-slate-400">QRIS bernominal belum diatur, jadi pelanggan hanya ditawari bayar di kasir. Unggah QRIS di <x-feature-link :href="route('settings.pos')" wire:navigate class="text-emerald-400 hover:underline">Pengaturan Kasir</x-feature-link>.</p>
            @endunless

            @if ($this->canManage())
                <div class="flex flex-wrap gap-2 pt-1">
                    @if ($this->closedReason === 'no_shift' && auth()->user()->can('pos.sell'))
                        <x-primary-button :href="route('pos.cashier')" wire:navigate>Buka Shift di Kasir</x-primary-button>
                    @endif
                    @if ($this->orderingOn)
                        <x-secondary-button wire:click="toggleOrdering" wire:loading.attr="disabled">
                            <x-loading-label target="toggleOrdering" loading="Menutup...">Tutup Pemesanan</x-loading-label>
                        </x-secondary-button>
                    @else
                        <x-primary-button wire:click="toggleOrdering" wire:loading.attr="disabled">
                            <x-loading-label target="toggleOrdering" loading="Membuka...">Buka Pemesanan</x-loading-label>
                        </x-primary-button>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4 rounded-xl border border-slate-700/70 bg-slate-950/40 p-3.5">
            <div class="w-28 h-28 shrink-0 rounded-lg bg-white p-1.5 [&>svg]:w-full [&>svg]:h-full" role="img" aria-label="QR take away {{ $this->outlet->name }}">{!! $this->standee['qr'] !!}</div>
            <div class="space-y-2 min-w-0">
                <p class="text-xs font-bold text-slate-100">QR take away</p>
                <p class="text-[11px] text-slate-400 leading-relaxed max-w-[14rem]">Satu QR untuk standee di meja kasir. Pesanannya memakai nomor antrean.</p>
                <div class="flex flex-wrap gap-x-3 gap-y-1">
                    <a href="{{ route('print.self-order-standee') }}" target="_blank" rel="noopener" class="text-xs font-semibold text-emerald-400 hover:underline min-h-[44px] sm:min-h-0 inline-flex items-center">Cetak standee</a>
                    @if ($this->canManage())
                        <x-text-button size="sm" wire:click="confirmRotate(0)">Buat ulang QR</x-text-button>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if ($this->canManage())
        <form wire:submit="saveSettings" class="bg-slate-900/80 border border-slate-800/80 rounded-xl p-4 sm:p-5 space-y-4">
            <h3 class="text-sm font-bold text-slate-100">Alur pesanan</h3>
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <x-input-label for="kitchenFlow" value="Pesanan masuk dapur" />
                    <x-select id="kitchenFlow" wire:model.live="kitchenFlow">
                        <option value="confirm">Setelah diterima kasir</option>
                        <option value="auto">Langsung, tanpa konfirmasi</option>
                    </x-select>
                    <x-input-error :messages="$errors->get('kitchenFlow')" class="mt-1.5" />
                </div>
                <div>
                    <x-input-label for="dineInPayment" value="Makan di tempat dibayar" />
                    <x-select id="dineInPayment" wire:model="dineInPayment">
                        <option value="after">Setelah makan (open bill meja)</option>
                        <option value="before">Sebelum pesanan dibuat</option>
                    </x-select>
                    <p class="text-[11px] text-slate-400 mt-1">Take away selalu dibayar dulu bila pesanan menunggu konfirmasi kasir.</p>
                    <x-input-error :messages="$errors->get('dineInPayment')" class="mt-1.5" />
                </div>
                <div>
                    <x-input-label for="expireMinutes" value="Batalkan otomatis setelah" />
                    <div class="relative">
                        <x-text-input wire:model="expireMinutes" id="expireMinutes" type="number" min="1" max="240" class="w-full pr-16 font-mono" />
                        <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-xs text-slate-400 font-semibold">menit</span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">Untuk pesanan yang belum ditanggapi kasir.</p>
                    <x-input-error :messages="$errors->get('expireMinutes')" class="mt-1.5" />
                </div>
            </div>

            @if ($kitchenFlow === 'auto')
                <div class="rounded-lg border border-amber-500/30 bg-amber-500/5 p-3 text-xs text-amber-200 flex items-start gap-2.5">
                    <i data-lucide="triangle-alert" class="w-4 h-4 shrink-0 text-amber-400 mt-0.5"></i>
                    <p>QR meja bisa difoto dan dipindai dari luar. Tanpa konfirmasi kasir, pesanan iseng langsung dimasak. Pakai mode ini hanya bila meja diawasi, dan buat ulang QR kalau ada yang menyalahgunakan.</p>
                </div>
            @endif

            <div class="flex justify-end">
                <x-primary-button type="submit" size="sm" wire:loading.attr="disabled">
                    <x-loading-label target="saveSettings" loading="Menyimpan...">Simpan Alur Pesanan</x-loading-label>
                </x-primary-button>
            </div>
        </form>
    @endif

    <x-list-toolbar
        description="Setiap meja punya QR sendiri. Nama meja muncul di open bill dan tiket dapur."
        search-placeholder="Cari nama meja atau area..."
        :can-manage="$this->canManage()"
        add-label="Tambah Meja"
    >
        <x-slot:actions>
            @if ($tableCount > 0)
                <a href="{{ route('print.table-grid') }}" target="_blank" rel="noopener" class="inline-flex shrink-0 whitespace-nowrap items-center justify-center gap-1.5 h-11 sm:h-[38px] px-3 rounded-lg border border-slate-800 bg-slate-900 text-xs font-semibold text-slate-200 hover:bg-slate-800 transition">
                    <i data-lucide="printer" class="w-4 h-4"></i>
                    <span>Cetak Semua QR</span>
                </a>
            @endif
        </x-slot:actions>
    </x-list-toolbar>

    @if ($tables->isEmpty())
        <div class="bg-slate-900/80 rounded-xl border border-slate-800/80 overflow-hidden">
            <x-empty-state
                icon="qr-code"
                title="{{ $search ? 'Tidak ada meja yang cocok' : 'Belum ada meja' }}"
                description="{{ $search ? 'Coba kata kunci lain, atau hapus pencarian.' : 'Tambahkan meja lewat tombol Tambah Meja, lalu cetak QR-nya untuk ditempel di meja.' }}"
            />
        </div>
    @else
        <x-table :pagination="$tables">
            <thead class="bg-slate-950 text-slate-400 font-semibold uppercase tracking-wider border-b border-slate-800">
                <tr>
                    <x-table.th sortable field="name">Meja</x-table.th>
                    <x-table.th sortable field="area">Area</x-table.th>
                    <x-table.th sortable field="capacity" align="right">Kursi</x-table.th>
                    <x-table.th sortable field="is_active">Status</x-table.th>
                    <x-table.th align="right">Aksi</x-table.th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                @foreach ($tables as $table)
                    <x-table.tr wire:key="table-{{ $table->id }}">
                        <x-table.td class="font-semibold text-slate-100">Meja {{ $table->name }}</x-table.td>
                        <x-table.td class="text-slate-400">{{ $table->area ?: '-' }}</x-table.td>
                        <x-table.td align="right" class="tabular-nums text-slate-300">{{ $table->capacity }}</x-table.td>
                        <x-table.td><x-status-badge :active="$table->is_active" /></x-table.td>
                        <x-table.td align="right">
                            <div class="flex items-center justify-end gap-1">
                                <a href="{{ route('print.table-tent', $table) }}" target="_blank" rel="noopener" aria-label="Cetak QR Meja {{ $table->name }}" title="Cetak QR" class="inline-flex items-center justify-center w-11 h-11 sm:w-8 sm:h-8 rounded-md text-slate-400 hover:text-slate-100 hover:bg-slate-800 transition">
                                    <i data-lucide="printer" class="w-4 h-4"></i>
                                </a>
                                @if ($this->canManage())
                                    <x-icon-button icon="refresh-cw" :label="'Buat ulang QR Meja '.$table->name" wire:click="confirmRotate({{ $table->id }})" />
                                    <x-icon-button icon="pencil" :label="'Edit Meja '.$table->name" tone="edit" @click="$dispatch('open-modal', 'record-form')" wire:click="openEditModal({{ $table->id }})" />
                                    <x-icon-button icon="trash" :label="'Hapus Meja '.$table->name" tone="danger" @click="$dispatch('open-modal', 'confirm-delete')" wire:click="confirmDelete({{ $table->id }})" />
                                @endif
                            </div>
                        </x-table.td>
                    </x-table.tr>
                @endforeach
            </tbody>
        </x-table>
    @endif

    <x-record-form-modal
        :title="$editingId ? 'Edit Meja' : 'Tambah Meja'"
        subtitle="Nama meja dipakai di QR, open bill, dan tiket dapur"
        icon="qr-code"
        max-width="lg"
    >
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <x-input-label for="name" value="Nama / nomor meja *" />
                    <x-text-input wire:model="name" id="name" class="w-full" maxlength="30" placeholder="05" autofocus />
                    <p class="text-[11px] text-slate-400 mt-1">Tanpa kata "Meja"; ditambahkan otomatis.</p>
                    <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
                </div>
                <div>
                    <x-input-label for="area" value="Area" />
                    <x-text-input wire:model="area" id="area" class="w-full" maxlength="50" placeholder="Teras, Lantai 2" />
                    <x-input-error :messages="$errors->get('area')" class="mt-1.5" />
                </div>
                <div>
                    <x-input-label for="capacity" value="Jumlah kursi *" />
                    <x-text-input wire:model="capacity" id="capacity" type="number" min="1" class="w-full font-mono" />
                    <x-input-error :messages="$errors->get('capacity')" class="mt-1.5" />
                </div>
                <div>
                    <x-input-label for="sort_order" value="Urutan cetak" />
                    <x-text-input wire:model="sort_order" id="sort_order" type="number" min="0" class="w-full font-mono" />
                    <x-input-error :messages="$errors->get('sort_order')" class="mt-1.5" />
                </div>
            </div>

            <x-checkbox-card wire:model="is_active" label="Meja aktif" description="QR meja nonaktif tidak bisa dipakai memesan." />

            <div class="pt-4 border-t border-slate-800/80 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 [&>*]:w-full sm:[&>*]:w-auto">
                <x-secondary-button type="button" wire:click="closeModal">Batal</x-secondary-button>
                <x-primary-button type="submit" wire:loading.attr="disabled">
                    <x-loading-label target="save" loading="Menyimpan...">{{ $editingId ? 'Perbarui Meja' : 'Simpan Meja' }}</x-loading-label>
                </x-primary-button>
            </div>
        </form>
    </x-record-form-modal>

    <x-confirm-delete-modal title="Hapus meja ini?" description="QR meja ini berhenti berfungsi. Riwayat pesanannya tetap tersimpan." />

    <x-modal name="rotate-token" :show="false" max-width="sm">
        <div class="p-4 sm:p-6 pb-[calc(1rem+env(safe-area-inset-bottom))] sm:pb-6 space-y-4">
            <x-modal-header icon="refresh-cw" tone="amber" title="Buat ulang QR?">QR yang sudah dicetak langsung tidak bisa dipakai. Cetak dan pasang QR baru setelah ini.</x-modal-header>

            <x-modal-actions>
                <x-secondary-button @click="$dispatch('close')" class="justify-center">Batal</x-secondary-button>
                <x-primary-button wire:click="rotateToken" wire:loading.attr="disabled" class="justify-center">
                    <x-loading-label target="rotateToken" loading="Membuat...">Buat QR Baru</x-loading-label>
                </x-primary-button>
            </x-modal-actions>
        </div>
    </x-modal>
</div>
