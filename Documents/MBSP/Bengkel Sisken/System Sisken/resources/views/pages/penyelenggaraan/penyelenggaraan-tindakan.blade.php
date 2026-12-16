@extends('layouts.app')

@section('content')
@php
    $fmtDt = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y H:i') : '-';
    $chip = [
        'blue' => 'background:#eff6ff;color:#1d4ed8;',
        'violet' => 'background:#f5f3ff;color:#6d28d9;',
        'amber' => 'background:#fffbeb;color:#b45309;',
        'teal' => 'background:#f0fdfa;color:#0f766e;',
        'orange' => 'background:#fff7ed;color:#c2410c;',
    ];
    $types = collect($tasks)->groupBy('tindakan')->map->count();
@endphp

<div class="container-fluid">
    <div class="mb-4">
        <h3 class="text-3xl font-bold text-gray-900 dark:text-white">{{ $title }}</h3>
        <p class="mt-1 text-sm text-gray-500">Senarai kerja penyelenggaraan yang menunggu tindakan anda, contohnya kelulusan PJ.</p>
    </div>

    <x-common.component-card title="Menunggu Tindakan Anda">
        @if($types->isNotEmpty())
            <div class="mb-4 flex flex-wrap gap-2">
                <button type="button" class="tdk-filter active" data-filter="">Semua <span>{{ count($tasks) }}</span></button>
                @foreach($types as $name => $n)
                    <button type="button" class="tdk-filter" data-filter="{{ $name }}">{{ $name }} <span>{{ $n }}</span></button>
                @endforeach
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-sm" id="tindakanTable">
                <thead>
                    <tr class="bg-gray-50 text-left text-xs font-bold uppercase text-gray-700">
                        <th class="px-4 py-3">Bil</th>
                        <th class="px-4 py-3">Tindakan</th>
                        <th class="px-4 py-3">No Plat</th>
                        <th class="px-4 py-3">Model</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">No Arahan Kerja</th>
                        <th class="px-4 py-3">Keterangan</th>
                        <th class="px-4 py-3">Sejak</th>
                        <th class="px-4 py-3 text-center">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tasks as $i => $t)
                        @php
                            $url = route('penyelenggaraan-list', ['tab' => $t['tab'], 'mode' => $t['mode'], 'cari' => $t['plat']]);
                        @endphp
                        <tr class="border-b border-gray-100 hover:bg-gray-50" data-tindakan="{{ $t['tindakan'] }}">
                            <td class="px-4 py-3 tdk-bil">{{ $i + 1 }}</td>
                            <td class="px-4 py-3">
                                <span class="tdk-chip" style="{{ $chip[$t['warna']] ?? '' }}">{{ $t['tindakan'] }}</span>
                                <div class="mt-1 text-xs text-gray-400">Sebagai {{ $t['sebagai'] }}</div>
                            </td>
                            <td class="px-4 py-3 font-semibold">{{ $t['plat'] }}</td>
                            <td class="px-4 py-3">{{ $t['model'] }}</td>
                            <td class="px-4 py-3">{{ $t['kategori'] }}</td>
                            <td class="px-4 py-3">{{ $t['no_arahan'] }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $t['keterangan'] }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $fmtDt($t['tarikh']) }}</td>
                            <td class="px-4 py-3 text-center">
                                <a href="{{ $url }}"
                                   class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">Lihat</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-10 text-center text-gray-500">Tiada tindakan diperlukan buat masa ini.</td></tr>
                    @endforelse
                    <tr id="tdkEmpty" style="display:none"><td colspan="9" class="px-4 py-10 text-center text-gray-500">Tiada rekod.</td></tr>
                </tbody>
            </table>
        </div>
    </x-common.component-card>
</div>

<style>
    .tdk-chip { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; white-space: nowrap; }
    .tdk-filter { border: 1px solid #e4e7ec; background: #fff; color: #475467; border-radius: 999px; padding: 6px 14px; font-size: 13px; font-weight: 600; cursor: pointer; }
    .tdk-filter span { margin-left: 4px; background: #f2f4f7; border-radius: 999px; padding: 1px 8px; font-size: 12px; }
    .tdk-filter.active { background: #2563eb; border-color: #2563eb; color: #fff; }
    .tdk-filter.active span { background: rgba(255,255,255,.25); }
</style>

<script>
(function () {
    var buttons = document.querySelectorAll('.tdk-filter');
    var rows = document.querySelectorAll('#tindakanTable tbody tr[data-tindakan]');
    var empty = document.getElementById('tdkEmpty');

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            buttons.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');

            var f = btn.dataset.filter, n = 0;
            rows.forEach(function (r) {
                var show = !f || r.dataset.tindakan === f;
                r.style.display = show ? '' : 'none';
                if (show) { n++; r.querySelector('.tdk-bil').textContent = n; }
            });
            if (empty) empty.style.display = n ? 'none' : '';
        });
    });
})();
</script>
@endsection
