<x-layouts.self-order :title="$storeName.' - Status Pesanan'" :logo="$logo">
    <div x-data="selfOrderStatus(@js($config))" x-cloak class="mx-auto max-w-md px-4 pb-12 pt-[calc(1.25rem+env(safe-area-inset-top))]">
        <p class="text-sm font-semibold text-slate-300">{{ $storeName }}</p>

        <section class="mt-3 rounded-2xl border border-slate-700 bg-slate-900 p-5 shadow-sm" aria-live="polite">
            <p class="text-xs font-semibold text-slate-400" x-text="state.table ? 'Meja ' + state.table : 'Nomor antrean'"></p>
            <p class="text-5xl font-extrabold leading-none tabular-nums text-slate-100" x-show="!state.table" x-text="state.queue_number"></p>

            <h1 class="mt-4 text-xl font-bold leading-snug" :class="stopped ? 'text-rose-400' : (state.status === 'ready' ? 'text-emerald-400' : 'text-slate-100')" x-text="headline"></h1>
            <p class="mt-1 text-sm leading-relaxed text-slate-300" x-text="detail"></p>

            <ol x-show="!stopped" class="mt-5 space-y-2.5">
                <template x-for="step in steps" :key="step.label">
                    <li class="flex items-center gap-3 text-sm" :class="step.done || step.active ? 'text-slate-100' : 'text-slate-500'">
                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border text-xs font-bold"
                            :class="step.done ? 'border-emerald-600 bg-emerald-600 text-white' : (step.active ? 'border-emerald-500 text-emerald-400' : 'border-slate-700')">
                            <svg x-show="step.done" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        </span>
                        <span :class="step.active && 'font-bold'" x-text="step.label"></span>
                    </li>
                </template>
            </ol>
        </section>

        <p x-show="fetchFailed" class="mt-3 text-xs text-amber-400">Koneksi terputus. Status diperbarui lagi saat internet kembali.</p>

        <template x-if="state.show_qris">
            <section class="mt-4 rounded-2xl border border-slate-700 bg-slate-900 p-5 text-center">
                <h2 class="text-sm font-bold text-slate-100">Bayar dengan QRIS</h2>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-slate-100" x-text="rupiah(state.total)"></p>
                <img :src="config.qrisUrl" alt="QR pembayaran QRIS" class="mx-auto mt-3 h-64 w-64 max-w-full rounded-xl bg-white p-2">
                <p x-show="config.merchant" class="mt-2 text-xs text-slate-400" x-text="'Penerima: ' + config.merchant"></p>
                <p class="mt-2 text-xs leading-relaxed text-slate-300">Nominal sudah terisi. Setelah membayar, simpan bukti transfernya; kasir memeriksa pembayaran sebelum pesanan dilanjutkan.</p>
            </section>
        </template>

        <section x-show="!finished && !alertsOn" class="mt-4 rounded-2xl border border-slate-700 bg-slate-900 p-4">
            <p class="text-sm text-slate-200">Mau diberi tahu dengan bunyi saat pesanan siap?</p>
            <button type="button" @click="enableAlerts()" class="mt-3 inline-flex h-11 w-full items-center justify-center rounded-lg border border-emerald-600 text-sm font-bold text-emerald-400">Aktifkan Notifikasi</button>
        </section>

        <section class="mt-4 rounded-2xl border border-slate-700 bg-slate-900 p-5">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="text-sm font-bold text-slate-100">Rincian pesanan</h2>
                <p class="text-xs text-slate-400" x-text="state.number"></p>
            </div>
            <ul class="mt-3 space-y-2.5 text-sm">
                <template x-for="(item, index) in state.items" :key="index">
                    <li class="flex justify-between gap-3">
                        <span class="min-w-0">
                            <span class="text-slate-100" x-text="item.quantity + '× ' + item.name"></span>
                            <span x-show="item.modifiers.length" class="block text-xs text-slate-400" x-text="item.modifiers.join(', ')"></span>
                            <span x-show="item.note" class="block text-xs text-slate-400" x-text="'Catatan: ' + item.note"></span>
                        </span>
                        <span class="shrink-0 tabular-nums text-slate-300" x-text="rupiah(item.total)"></span>
                    </li>
                </template>
            </ul>
            <dl class="mt-3 space-y-1.5 border-t border-slate-700 pt-3 text-sm">
                <div x-show="state.service_charge_amount > 0" class="flex justify-between text-slate-300"><dt>Service charge</dt><dd class="tabular-nums" x-text="rupiah(state.service_charge_amount)"></dd></div>
                <div x-show="state.tax_amount > 0" class="flex justify-between text-slate-300"><dt>Pajak</dt><dd class="tabular-nums" x-text="rupiah(state.tax_amount)"></dd></div>
                <div class="flex justify-between text-base font-bold text-slate-100"><dt>Total</dt><dd class="tabular-nums" x-text="rupiah(state.total)"></dd></div>
                <div class="flex justify-between text-slate-300"><dt>Pembayaran</dt><dd x-text="state.payment_label"></dd></div>
            </dl>
        </section>

        <p x-show="error" role="alert" class="mt-4 rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-slate-200" x-text="error"></p>

        <div class="mt-5 space-y-3">
            <a href="{{ $config['menuUrl'] }}" class="flex h-12 w-full items-center justify-center rounded-xl bg-emerald-600 text-sm font-bold text-white" x-text="finished ? 'Pesan Lagi' : 'Tambah Menu'"></a>

            <template x-if="state.cancellable">
                <div>
                    <button type="button" x-show="!confirmCancel" @click="confirmCancel = true" class="flex h-11 w-full items-center justify-center rounded-xl text-sm font-semibold text-rose-400">Batalkan Pesanan</button>
                    <div x-show="confirmCancel" class="rounded-xl border border-rose-500/40 bg-rose-500/10 p-4">
                        <p class="text-sm text-slate-200" x-text="state.payment_method === 'qris' ? 'Kalau Anda sudah membayar lewat QRIS, jangan batalkan dari sini. Hubungi kasir supaya uangnya tercatat.' : 'Pesanan dihapus dari antrean kasir.'"></p>
                        <div class="mt-3 flex gap-2">
                            <button type="button" @click="confirmCancel = false" class="inline-flex h-11 flex-1 items-center justify-center rounded-lg border border-slate-700 bg-slate-900 text-sm font-semibold text-slate-100">Tidak Jadi</button>
                            <button type="button" @click="cancel()" :disabled="cancelling" class="inline-flex h-11 flex-1 items-center justify-center rounded-lg bg-rose-600 text-sm font-bold text-white disabled:opacity-50" x-text="cancelling ? 'Membatalkan...' : 'Ya, Batalkan'"></button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</x-layouts.self-order>
