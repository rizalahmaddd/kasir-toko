<x-layouts.print :title="'QR Meja '.$outlet->name">
    <style>@page { size: A4 portrait; margin: 10mm; }</style>

    <div class="paper-sheet bg-white text-slate-900 rounded-xl border border-slate-300 p-6">
        <p class="no-print mb-4 text-xs text-slate-500">{{ $tables->count() }} meja aktif di {{ $outlet->name }}. Potong mengikuti garis putus-putus.</p>

        @if ($tables->isEmpty())
            <p class="py-16 text-center text-sm text-slate-600">Belum ada meja aktif di outlet ini. Tambahkan meja dulu di halaman Meja & QR.</p>
        @else
            <div class="grid grid-cols-2 gap-0">
                @foreach ($tables as $table)
                    <div class="border border-dashed border-slate-400 p-4 text-center" style="break-inside: avoid; height: 66mm;">
                        <div class="flex h-full items-center justify-center gap-4">
                            <div class="w-36 h-36 shrink-0 [&>svg]:w-full [&>svg]:h-full" role="img" aria-label="QR pesanan Meja {{ $table['name'] }}">{!! $table['qr'] !!}</div>
                            <div class="text-left">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Meja</p>
                                <p class="text-4xl font-extrabold leading-none text-slate-900">{{ $table['name'] }}</p>
                                @if ($table['area'])
                                    <p class="mt-1 text-[11px] text-slate-500">{{ $table['area'] }}</p>
                                @endif
                                <p class="mt-3 text-xs font-bold text-slate-900">Pindai untuk memesan</p>
                                <p class="text-[10px] text-slate-600">{{ \App\Support\Branding::companyName() }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.print>
