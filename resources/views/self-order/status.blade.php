<x-layouts.self-order :title="$storeName.' - Status Pesanan'" :logo="$logo">
    <div x-data="selfOrderStatus(@js($config))" x-cloak class="mx-auto max-w-md min-h-dvh flex flex-col justify-between px-4 pb-12 pt-[calc(1.25rem+env(safe-area-inset-top))] bg-slate-950 text-slate-100">
        <div>
            {{-- Header Store Info --}}
            <div class="flex items-center justify-between gap-3 mb-3.5">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $storeName }}</p>
                </div>
                <span class="text-xs font-bold text-slate-400 font-mono" x-text="state.number"></span>
            </div>

            {{-- Main Tracker Card --}}
            <section class="rounded-3xl border border-slate-700/80 bg-slate-900 p-6 shadow-sm relative overflow-hidden" aria-live="polite">
                {{-- Table / Queue Badge --}}
                <div class="flex items-center justify-between gap-2 border-b border-slate-800 pb-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400" x-text="state.table ? 'Tempat Duduk' : 'Nomor Antrean'"></p>
                        <template x-if="state.table">
                            <div class="flex items-baseline gap-1.5 mt-1">
                                <span class="text-xs font-bold text-slate-400">MEJA</span>
                                <span class="text-3xl font-extrabold text-slate-100 leading-none" x-text="state.table"></span>
                            </div>
                        </template>
                        <template x-if="!state.table">
                            <p class="text-3xl font-extrabold tabular-nums text-slate-100 leading-none mt-1" x-text="'#' + state.queue_number"></p>
                        </template>
                    </div>

                    <div class="text-right">
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold uppercase tracking-wide border"
                            :class="stopped ? 'bg-rose-500/15 text-rose-700 dark:text-rose-400 border-rose-500/30' : (state.status === 'ready' ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border-emerald-500/30' : 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border-amber-500/30')">
                            <span class="w-2 h-2 rounded-full" :class="stopped ? 'bg-rose-500' : (state.status === 'ready' ? 'bg-emerald-500 animate-ping' : 'bg-amber-500 animate-pulse')"></span>
                            <span x-text="state.status_label || (stopped ? 'Selesai' : 'Diproses')"></span>
                        </span>
                    </div>
                </div>

                {{-- Headline & Detail --}}
                <div class="mt-4.5">
                    <h1 class="text-xl font-bold leading-snug"
                        :class="stopped ? 'text-rose-600 dark:text-rose-400' : (state.status === 'ready' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-100')"
                        x-text="headline"></h1>
                    <p class="mt-2 text-sm leading-relaxed text-slate-300" x-text="detail"></p>
                </div>

                {{-- Step Progress Indicator --}}
                <div x-show="!stopped" class="mt-6 pt-5 border-t border-slate-800">
                    <ol class="space-y-4">
                        <template x-for="(step, sIndex) in steps" :key="step.label">
                            <li class="flex items-center gap-3.5 text-sm" :class="step.done || step.active ? 'text-slate-100 font-extrabold' : 'text-slate-400'">
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border text-xs font-black transition"
                                    :class="step.done ? 'border-emerald-600 bg-emerald-600 text-white shadow-2xs' : (step.active ? 'border-emerald-600 bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 ring-2 ring-emerald-600/20' : 'border-slate-700 bg-slate-800 text-slate-400')">
                                    <template x-if="step.done">
                                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    </template>
                                    <template x-if="!step.done">
                                        <span x-text="sIndex + 1"></span>
                                    </template>
                                </span>
                                <div class="min-w-0 flex-1 flex items-center justify-between">
                                    <span :class="step.active && 'text-emerald-700 dark:text-emerald-300 font-black'" x-text="step.label"></span>
                                    <span x-show="step.active" class="text-[11px] uppercase tracking-wider font-extrabold text-emerald-700 dark:text-emerald-300 bg-emerald-500/20 px-2.5 py-0.5 rounded-md border border-emerald-500/30">Saat Ini</span>
                                </div>
                            </li>
                        </template>
                    </ol>
                </div>
            </section>

            {{-- Connection Offline Banner --}}
            <p x-show="fetchFailed" class="mt-3.5 rounded-2xl border border-amber-500/30 bg-amber-500/10 p-3.5 text-xs font-bold text-amber-800 dark:text-amber-200">Koneksi terputus. Status otomatis diperbarui saat internet kembali terhubung.</p>

            {{-- QRIS Official Payment Card --}}
            <template x-if="state.show_qris">
                <section class="mt-4.5 rounded-3xl border border-slate-700 bg-slate-900 p-5 sm:p-6 text-center shadow-md">
                    <div class="flex items-center justify-center gap-2 mb-2">
                        <span class="px-2.5 py-0.5 rounded-md bg-emerald-600 text-white text-[11px] font-black tracking-wider uppercase">QRIS</span>
                        <span class="text-sm font-bold text-slate-200">Pembayaran Cepat</span>
                    </div>

                    <p class="text-xs text-slate-400">Total yang harus dibayar:</p>
                    <p class="text-3xl font-bold tabular-nums text-slate-100 mt-0.5 tracking-tight" x-text="rupiah(state.total)"></p>

                    <div class="relative mx-auto mt-4 inline-block p-3.5 rounded-2xl bg-white border border-slate-200 shadow-sm">
                        <img :src="config.qrisUrl" alt="QR pembayaran QRIS" class="h-64 w-64 max-w-full rounded-xl object-contain">
                    </div>

                    <p x-show="config.merchant" class="mt-3.5 text-sm font-bold text-slate-200" x-text="'Penerima: ' + config.merchant"></p>
                    <p class="mt-1 text-xs leading-relaxed text-slate-400">
                        Scan dengan GoPay, OVO, Dana, BCA, atau aplikasi perbankan apa pun. Nominal sudah terisi otomatis.
                    </p>
                </section>
            </template>

            {{-- Sound Notification Request Card --}}
            <section x-show="!finished && !alertsOn" class="mt-4.5 rounded-2xl sm:rounded-3xl border border-emerald-500/30 bg-emerald-500/10 p-4 sm:p-5 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-slate-100">Nyalakan Notifikasi Suara?</p>
                        <p class="text-xs text-slate-300 mt-0.5">Dapatkan notifikasi audio saat pesanan Anda siap disajikan.</p>
                        <button type="button" @click="enableAlerts()"
                            class="mt-3 inline-flex h-10 items-center justify-center rounded-xl bg-emerald-600 px-5 text-xs font-bold text-white shadow-xs hover:bg-emerald-500 active:scale-95 transition">
                            Aktifkan Notifikasi Suara
                        </button>
                    </div>
                </div>
            </section>

            {{-- Digital Receipt Details Card --}}
            <section class="mt-4.5 rounded-3xl border border-slate-700 bg-slate-900 p-5 sm:p-6 shadow-xs">
                <div class="flex items-baseline justify-between gap-3 border-b border-slate-800 pb-3">
                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-slate-100">Rincian Menu</h2>
                    <span class="text-xs font-semibold text-slate-400" x-text="state.items?.length + ' Menu'"></span>
                </div>

                <ul class="mt-3.5 space-y-3.5 text-sm divide-y divide-slate-800">
                    <template x-for="(item, index) in state.items" :key="index">
                        <li class="pt-3 first:pt-0 flex justify-between gap-3">
                            <div class="min-w-0">
                                <span class="font-semibold text-slate-100" x-text="item.quantity + '× ' + item.name"></span>
                                <span x-show="item.modifiers?.length" class="block text-xs text-slate-400 mt-0.5" x-text="item.modifiers.join(', ')"></span>
                                <span x-show="item.note" class="block text-xs text-amber-700 dark:text-amber-400 italic mt-0.5" x-text="'Catatan: ' + item.note"></span>
                            </div>
                            <span class="shrink-0 tabular-nums font-bold text-slate-200" x-text="rupiah(item.total)"></span>
                        </li>
                    </template>
                </ul>

                <dl class="mt-4.5 space-y-2 border-t border-slate-700 pt-3 text-xs sm:text-sm">
                    <div x-show="state.service_charge_amount > 0" class="flex justify-between text-slate-300"><dt>Service charge</dt><dd class="tabular-nums font-semibold text-slate-100" x-text="rupiah(state.service_charge_amount)"></dd></div>
                    <div x-show="state.tax_amount > 0" class="flex justify-between text-slate-300"><dt>Pajak</dt><dd class="tabular-nums font-semibold text-slate-100" x-text="rupiah(state.tax_amount)"></dd></div>
                    <div class="flex justify-between border-t border-slate-700 pt-2.5 text-base font-bold text-slate-100">
                        <dt>Total</dt>
                        <dd class="tabular-nums font-extrabold text-emerald-600 dark:text-emerald-400" x-text="rupiah(state.total)"></dd>
                    </div>
                    <div class="flex justify-between text-xs text-slate-400 pt-1">
                        <dt>Status Bayar</dt>
                        <dd class="font-bold text-slate-200" x-text="state.payment_label"></dd>
                    </div>
                </dl>
            </section>

            <p x-show="error" role="alert" class="mt-4 rounded-2xl border border-rose-500/30 bg-rose-500/10 p-4 text-xs font-bold text-rose-600 dark:text-rose-300" x-text="error"></p>
        </div>

        {{-- Bottom Actions --}}
        <div class="mt-6 space-y-3">
            <a href="{{ $config['menuUrl'] }}"
                class="flex h-13 sm:h-14 w-full items-center justify-center gap-2 rounded-2xl bg-emerald-600 text-base font-black text-white shadow-lg shadow-emerald-600/30 hover:bg-emerald-500 active:scale-98 transition">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                <span x-text="finished ? 'Pesan Menu Lagi' : 'Tambah Menu Lain'"></span>
            </a>

            <template x-if="state.cancellable">
                <div>
                    <button type="button" x-show="!confirmCancel" @click="confirmCancel = true"
                        class="flex h-11 w-full items-center justify-center rounded-xl text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-500/10 transition">
                        Batalkan Pesanan Ini
                    </button>

                    <div x-show="confirmCancel" class="rounded-2xl border border-rose-500/30 bg-rose-500/10 p-4 space-y-3">
                        <p class="text-xs font-semibold text-rose-800 dark:text-rose-200" x-text="state.payment_method === 'qris' ? 'Jika Anda sudah membayar via QRIS, harap hubungi kasir agar mutasi diverifikasi.' : 'Pesanan akan dihapus dari antrean kasir dan dapur.'"></p>
                        <div class="flex gap-2.5">
                            <button type="button" @click="confirmCancel = false" class="inline-flex h-11 flex-1 items-center justify-center rounded-xl border border-slate-700 bg-slate-800 text-xs font-bold text-slate-200 shadow-2xs hover:bg-slate-700">Tidak Jadi</button>
                            <button type="button" @click="cancel()" :disabled="cancelling" class="inline-flex h-11 flex-1 items-center justify-center rounded-xl bg-rose-600 text-xs font-bold text-white shadow-2xs hover:bg-rose-700 disabled:opacity-50" x-text="cancelling ? 'Membatalkan...' : 'Ya, Batalkan'"></button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</x-layouts.self-order>
