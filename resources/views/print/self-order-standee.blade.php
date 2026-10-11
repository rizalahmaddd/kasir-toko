<x-layouts.print :title="'QR Take Away '.$outlet->name">
    <style>@page { size: A5 portrait; margin: 10mm; }</style>

    <div class="paper-sheet bg-white text-slate-900 rounded-xl border border-slate-300 mx-auto p-8 text-center" style="width: 148mm; min-height: 210mm;">
        <p class="text-lg font-extrabold uppercase tracking-wide text-slate-900">{{ \App\Support\Branding::companyName() }}</p>
        @if (app(\App\Support\CurrentOutlet::class)->isMultiOutlet())
            <p class="text-xs text-slate-500">{{ $outlet->name }}</p>
        @endif

        <p class="mt-8 text-3xl font-extrabold leading-tight text-slate-900">Pesan bawa pulang<br>tanpa antre</p>

        <div class="mx-auto mt-7 w-72 h-72 [&>svg]:w-full [&>svg]:h-full" role="img" aria-label="QR pesanan take away">{!! $qr !!}</div>

        <ol class="mx-auto mt-7 max-w-xs space-y-1.5 text-left text-sm text-slate-700 list-decimal list-inside">
            <li>Pindai QR dengan kamera HP.</li>
            <li>Pilih menu dan kirim pesanan.</li>
            <li>Tunggu nomor antrean Anda dipanggil.</li>
        </ol>
    </div>
</x-layouts.print>
