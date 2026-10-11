<x-layouts.self-order :title="$storeName.' - Pesan'" :logo="$logo" :captcha="(bool) $captchaSiteKey">
    <div x-data="selfOrderMenu(@js($config))" x-cloak class="mx-auto max-w-2xl">
        <header class="sticky top-0 z-20 border-b border-slate-700 bg-slate-900 px-4 pt-[calc(0.75rem+env(safe-area-inset-top))] pb-3">
            <div class="flex items-center gap-3">
                <button type="button" x-show="view !== 'menu'" @click="backToMenu()" class="-ml-2 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-slate-300 hover:bg-slate-800" aria-label="Kembali ke menu">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                </button>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-base font-bold text-slate-100">{{ $storeName }}</p>
                    <p class="truncate text-xs text-slate-400">
                        {{ $table ? 'Meja '.$table->name.' · makan di tempat' : 'Bawa pulang' }}@if ($outletName && $outletName !== $storeName) · {{ $outletName }}@endif
                    </p>
                </div>
            </div>
        </header>

        {{-- MENU --}}
        <main x-show="view === 'menu'" class="px-4 pb-32 pt-4">
            <template x-if="activeOrder">
                <a :href="activeOrder.url" class="mb-4 flex min-h-[56px] items-center justify-between gap-3 rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3">
                    <span class="min-w-0">
                        <span class="block text-sm font-bold text-slate-100" x-text="'Pesanan ' + activeOrder.number"></span>
                        <span class="block text-xs text-slate-300" x-text="activeOrder.status_label + '. Menu di bawah untuk menambah pesanan.'"></span>
                    </span>
                    <span class="shrink-0 text-xs font-bold text-emerald-400">Lihat Status</span>
                </a>
            </template>

            <div x-show="!open && !loading" class="mb-4 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-slate-200">
                <p class="font-bold">Belum bisa memesan</p>
                <p class="mt-0.5 text-xs text-slate-300" x-text="closedMessage"></p>
            </div>

            <div x-show="error && view === 'menu'" role="alert" class="mb-4 rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-xs text-slate-200" x-text="error"></div>

            <label class="sr-only" for="menu-search">Cari menu</label>
            <input id="menu-search" type="search" x-model.debounce.200ms="search" placeholder="Cari menu" autocomplete="off"
                class="h-12 w-full rounded-xl border border-slate-700 bg-slate-900 px-4 text-base text-slate-100 placeholder:text-slate-500 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">

            <div x-show="categories.length > 1" class="-mx-4 mt-3 flex gap-2 overflow-x-auto px-4 pb-1">
                <button type="button" @click="categoryId = null" :aria-pressed="categoryId === null"
                    :class="categoryId === null ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-700 bg-slate-900 text-slate-300'"
                    class="inline-flex h-11 shrink-0 items-center rounded-full border px-4 text-sm font-semibold">Semua</button>
                <template x-for="category in categories" :key="category.id">
                    <button type="button" @click="categoryId = category.id" :aria-pressed="categoryId === category.id"
                        :class="categoryId === category.id ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-700 bg-slate-900 text-slate-300'"
                        class="inline-flex h-11 shrink-0 items-center rounded-full border px-4 text-sm font-semibold" x-text="category.name"></button>
                </template>
            </div>

            <p x-show="loading" class="py-16 text-center text-sm text-slate-400">Memuat menu...</p>

            <div x-show="loadError" class="py-16 text-center">
                <p class="text-sm text-slate-300">Menu belum bisa dimuat. Periksa koneksi internet Anda.</p>
                <button type="button" @click="loadMenu()" class="mt-4 inline-flex h-11 items-center rounded-lg border border-slate-700 bg-slate-900 px-5 text-sm font-semibold text-slate-100">Muat Ulang Menu</button>
            </div>

            <p x-show="!loading && !loadError && !visibleProducts.length" class="py-16 text-center text-sm text-slate-400"
                x-text="products.length ? 'Tidak ada menu yang cocok. Coba kata lain atau pilih kategori Semua.' : 'Belum ada menu yang bisa dipesan dari QR. Silakan pesan ke kasir.'"></p>

            <ul class="mt-4 divide-y divide-slate-800">
                <template x-for="product in visibleProducts" :key="product.id">
                    <li class="flex items-center gap-3 py-3" :class="isSoldOut(product) && 'opacity-60'">
                        <template x-if="product.image">
                            <img :src="product.image" alt="" loading="lazy" class="h-16 w-16 shrink-0 rounded-lg object-cover">
                        </template>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold leading-snug text-slate-100" x-text="product.name"></p>
                            <p class="mt-0.5 text-sm text-slate-300" x-text="displayPrice(product)"></p>
                            <p x-show="isSoldOut(product)" class="mt-0.5 text-xs font-semibold text-rose-400">Habis</p>
                        </div>

                        <div class="shrink-0" x-show="open && !isSoldOut(product)">
                            <template x-if="plainLine(product) && !product.variants.length && !product.modifier_groups.length">
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="decrement(plainLine(product))" class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-slate-700 bg-slate-900 text-slate-100" :aria-label="'Kurangi ' + product.name"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/></svg></button>
                                    <span class="w-7 text-center text-sm font-bold tabular-nums text-slate-100" x-text="plainLine(product).quantity"></span>
                                    <button type="button" @click="increment(plainLine(product))" class="inline-flex h-11 w-11 items-center justify-center rounded-lg bg-emerald-600 text-white" :aria-label="'Tambah ' + product.name"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg></button>
                                </div>
                            </template>
                            <template x-if="!(plainLine(product) && !product.variants.length && !product.modifier_groups.length)">
                                <button type="button" @click="choose(product)" class="inline-flex h-11 items-center gap-1.5 rounded-lg border border-emerald-600 px-4 text-sm font-bold text-emerald-400">
                                    <span>Tambah</span>
                                    <span x-show="qtyInFamily(product) > 0" class="rounded-full bg-emerald-600 px-1.5 text-xs text-white tabular-nums" x-text="qtyInFamily(product)"></span>
                                </button>
                            </template>
                        </div>
                    </li>
                </template>
            </ul>
        </main>

        {{-- PILIHAN VARIAN / TAMBAHAN --}}
        <template x-if="picker">
            <main x-show="view === 'options'" class="px-4 pb-32 pt-5">
                <h1 class="text-lg font-bold text-slate-100" x-text="picker.product.name"></h1>

                <template x-if="picker.product.variants.length">
                    <fieldset class="mt-5">
                        <legend class="text-sm font-bold text-slate-100">Pilih varian</legend>
                        <div class="mt-2 space-y-2">
                            <template x-for="variant in picker.product.variants" :key="variant.id">
                                <button type="button" @click="pickVariant(variant)" :disabled="variant.sold_out" :aria-pressed="picker.variant?.id === variant.id"
                                    :class="picker.variant?.id === variant.id ? 'border-emerald-500 bg-emerald-500/10' : 'border-slate-700 bg-slate-900'"
                                    class="flex min-h-[52px] w-full items-center justify-between gap-3 rounded-xl border px-4 py-3 text-left disabled:opacity-50">
                                    <span class="text-sm font-semibold text-slate-100" x-text="variant.variant || variant.name"></span>
                                    <span class="shrink-0 text-sm text-slate-300" x-text="variant.sold_out ? 'Habis' : rupiah(variant.price)"></span>
                                </button>
                            </template>
                        </div>
                    </fieldset>
                </template>

                <template x-for="group in pickerGroups()" :key="group.id">
                    <fieldset class="mt-6">
                        <legend class="text-sm font-bold text-slate-100" x-text="group.name"></legend>
                        <p class="text-xs text-slate-400" x-text="group.rule"></p>
                        <div class="mt-2 space-y-2">
                            <template x-for="modifier in group.modifiers" :key="modifier.id">
                                <button type="button" @click="toggleModifier(group, modifier)" :aria-pressed="isChosen(modifier)"
                                    :class="isChosen(modifier) ? 'border-emerald-500 bg-emerald-500/10' : 'border-slate-700 bg-slate-900'"
                                    class="flex min-h-[52px] w-full items-center justify-between gap-3 rounded-xl border px-4 py-3 text-left">
                                    <span class="text-sm font-semibold text-slate-100" x-text="modifier.name"></span>
                                    <span class="shrink-0 text-sm text-slate-300" x-text="modifier.price > 0 ? '+' + rupiah(modifier.price) : 'Gratis'"></span>
                                </button>
                            </template>
                        </div>
                    </fieldset>
                </template>

                <div class="mt-6">
                    <label for="picker-note" class="text-sm font-bold text-slate-100">Catatan untuk dapur</label>
                    <input id="picker-note" type="text" x-model="picker.note" maxlength="150" placeholder="Tidak pedas, es dipisah"
                        class="mt-2 h-12 w-full rounded-xl border border-slate-700 bg-slate-900 px-4 text-base text-slate-100 placeholder:text-slate-500 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                </div>

                <p x-show="picker.error" role="alert" class="mt-4 text-sm font-semibold text-rose-400" x-text="picker.error"></p>

                <div class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-700 bg-slate-900 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
                    <button type="button" @click="confirmPicker()" class="mx-auto flex h-12 w-full max-w-2xl items-center justify-center rounded-xl bg-emerald-600 text-sm font-bold text-white">
                        <span x-text="pickerPrice === null ? 'Masukkan ke Keranjang' : 'Masukkan ke Keranjang · ' + rupiah(pickerPrice)"></span>
                    </button>
                </div>
            </main>
        </template>

        {{-- KERANJANG & KIRIM --}}
        <main x-show="view === 'cart'" class="px-4 pb-10 pt-5">
            <h1 class="text-lg font-bold text-slate-100">Pesanan Anda</h1>

            <ul class="mt-3 divide-y divide-slate-800">
                <template x-for="line in cart.items" :key="line.key">
                    <li class="flex items-start gap-3 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-100" x-text="line.name"></p>
                            <p x-show="line.modifiers.length" class="text-xs text-slate-400" x-text="line.modifiers.map((m) => m.name).join(', ')"></p>
                            <p x-show="line.note" class="text-xs text-slate-400" x-text="'Catatan: ' + line.note"></p>
                            <p class="mt-1 text-sm tabular-nums text-slate-300" x-text="rupiah(lineTotal(line))"></p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <button type="button" @click="decrement(line)" class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-slate-700 bg-slate-900 text-slate-100" :aria-label="'Kurangi ' + line.name"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/></svg></button>
                            <span class="w-7 text-center text-sm font-bold tabular-nums text-slate-100" x-text="line.quantity"></span>
                            <button type="button" @click="increment(line)" class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-slate-700 bg-slate-900 text-slate-100" :aria-label="'Tambah ' + line.name"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg></button>
                        </div>
                    </li>
                </template>
            </ul>

            <dl class="mt-2 space-y-1.5 border-t border-slate-700 pt-3 text-sm">
                <div class="flex justify-between text-slate-300"><dt>Subtotal</dt><dd class="tabular-nums" x-text="rupiah(totals.subtotal)"></dd></div>
                <div x-show="totals.serviceAmount > 0" class="flex justify-between text-slate-300"><dt>Service charge</dt><dd class="tabular-nums" x-text="rupiah(totals.serviceAmount)"></dd></div>
                <div x-show="totals.taxAmount > 0" class="flex justify-between text-slate-300"><dt>{{ $config['taxLabel'] }}</dt><dd class="tabular-nums" x-text="rupiah(totals.taxAmount)"></dd></div>
                <div class="flex justify-between pt-1 text-base font-bold text-slate-100"><dt>Total</dt><dd class="tabular-nums" x-text="rupiah(totals.total)"></dd></div>
            </dl>

            <form @submit.prevent="submit()" class="mt-7 space-y-5" novalidate>
                <div>
                    <label for="customer-name" class="text-sm font-bold text-slate-100">Nama pemesan</label>
                    <input id="customer-name" x-ref="name" type="text" x-model="form.name" maxlength="100" autocomplete="given-name" required
                        class="mt-2 h-12 w-full rounded-xl border border-slate-700 bg-slate-900 px-4 text-base text-slate-100 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                </div>

                <div>
                    <label for="customer-phone" class="text-sm font-bold text-slate-100">Nomor WhatsApp <span class="font-normal text-slate-400">(boleh kosong)</span></label>
                    <input id="customer-phone" type="tel" inputmode="tel" x-model="form.phone" maxlength="25" autocomplete="tel"
                        class="mt-2 h-12 w-full rounded-xl border border-slate-700 bg-slate-900 px-4 text-base text-slate-100 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                </div>

                <div>
                    <label for="order-notes" class="text-sm font-bold text-slate-100">Catatan pesanan <span class="font-normal text-slate-400">(boleh kosong)</span></label>
                    <textarea id="order-notes" x-model="form.notes" maxlength="200" rows="2"
                        class="mt-2 w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-base text-slate-100 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500"></textarea>
                </div>

                <div class="hidden" aria-hidden="true">
                    <label for="website">Website</label>
                    <input id="website" type="text" x-model="form.website" tabindex="-1" autocomplete="off">
                </div>

                @if ($config['qris'])
                    <fieldset>
                        <legend class="text-sm font-bold text-slate-100">Cara bayar</legend>
                        <div class="mt-2 space-y-2">
                            <label class="flex min-h-[56px] cursor-pointer items-center gap-3 rounded-xl border px-4 py-3" :class="form.method === 'cashier' ? 'border-emerald-500 bg-emerald-500/10' : 'border-slate-700 bg-slate-900'">
                                <input type="radio" name="method" value="cashier" x-model="form.method" class="h-5 w-5 text-emerald-600 focus:ring-emerald-500">
                                <span>
                                    <span class="block text-sm font-semibold text-slate-100">Bayar di kasir</span>
                                    <span class="block text-xs text-slate-400">{{ $config['payFirst'] ? 'Tunai atau non-tunai, saat pesanan dikonfirmasi.' : 'Dibayar setelah selesai makan.' }}</span>
                                </span>
                            </label>
                            <label class="flex min-h-[56px] cursor-pointer items-center gap-3 rounded-xl border px-4 py-3" :class="form.method === 'qris' ? 'border-emerald-500 bg-emerald-500/10' : 'border-slate-700 bg-slate-900'">
                                <input type="radio" name="method" value="qris" x-model="form.method" class="h-5 w-5 text-emerald-600 focus:ring-emerald-500">
                                <span>
                                    <span class="block text-sm font-semibold text-slate-100">QRIS sekarang</span>
                                    <span class="block text-xs text-slate-400">QR pembayaran muncul setelah pesanan dikirim. Kasir memeriksa pembayarannya.</span>
                                </span>
                            </label>
                        </div>
                    </fieldset>
                @else
                    <p class="text-sm text-slate-300">{{ $config['payFirst'] ? 'Pembayaran dilakukan di kasir saat pesanan dikonfirmasi.' : 'Pembayaran dilakukan di kasir setelah selesai makan.' }}</p>
                @endif

                @if ($captchaSiteKey)
                    <div x-ref="captcha"></div>
                @endif

                <p x-show="error" role="alert" class="rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-slate-200" x-text="error"></p>

                <button type="submit" :disabled="submitting || !open" class="flex h-12 w-full items-center justify-center rounded-xl bg-emerald-600 text-sm font-bold text-white disabled:opacity-50">
                    <span x-text="submitting ? 'Mengirim pesanan...' : (open ? 'Kirim Pesanan · ' + rupiah(totals.total) : 'Pemesanan sedang ditutup')"></span>
                </button>
            </form>
        </main>

        {{-- BAR KERANJANG --}}
        <div x-show="view === 'menu' && cart.items.length" class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-700 bg-slate-900 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
            <button type="button" @click="openCart()" class="mx-auto flex h-12 w-full max-w-2xl items-center justify-between rounded-xl bg-emerald-600 px-5 text-sm font-bold text-white">
                <span x-text="itemCount + ' item'"></span>
                <span x-text="'Lihat Keranjang · ' + rupiah(totals.total)"></span>
            </button>
        </div>
    </div>
</x-layouts.self-order>
