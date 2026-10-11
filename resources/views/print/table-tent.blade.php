<x-layouts.print :title="'QR Meja '.$table->name">
    <style>@page { size: A6 portrait; margin: 8mm; }</style>

    <div class="paper-sheet bg-white text-slate-900 rounded-xl border border-slate-300 mx-auto p-6 text-center" style="width: 105mm; min-height: 148mm;">
        <p class="text-sm font-bold uppercase tracking-wide text-slate-700">{{ \App\Support\Branding::companyName() }}</p>
        @if (app(\App\Support\CurrentOutlet::class)->isMultiOutlet())
            <p class="text-[11px] text-slate-500">{{ $outlet->name }}</p>
        @endif

        <p class="mt-5 text-xs font-semibold uppercase tracking-wider text-slate-500">Meja</p>
        <p class="text-5xl font-extrabold leading-none text-slate-900">{{ $table->name }}</p>

        <div class="mx-auto mt-5 w-56 h-56 [&>svg]:w-full [&>svg]:h-full" role="img" aria-label="QR pesanan Meja {{ $table->name }}">{!! $qr !!}</div>

        <p class="mt-4 text-base font-bold text-slate-900">Pindai untuk memesan</p>
        <p class="mt-1 text-xs text-slate-600 leading-relaxed">Buka kamera HP, arahkan ke QR, lalu pilih menu. Tidak perlu memasang aplikasi.</p>
    </div>
</x-layouts.print>
