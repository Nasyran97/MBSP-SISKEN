@extends('layouts.app')

@section('content')
@php
    $fmtHours = function ($h) {
        if ($h === null) return '-';
        return $h >= 24 ? round($h / 24, 1) . ' hari' : $h . ' jam';
    };
    $rateColor = fn ($r) => $r >= 75 ? 'bg-emerald-500' : ($r >= 40 ? 'bg-amber-500' : 'bg-rose-500');
@endphp

<style>
    .sp-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 18px 20px; }
    .sp-kpi-label { font-size: 12px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: #6b7280; }
    .sp-kpi-value { font-size: 30px; font-weight: 700; line-height: 1.1; color: #111827; margin-top: 6px; }
    .sp-kpi-sub { font-size: 12px; color: #6b7280; margin-top: 4px; }
    .sp-bar { height: 8px; border-radius: 999px; background: #f3f4f6; overflow: hidden; display: flex; }
    .sp-table { width: 100%; font-size: 14px; border-collapse: collapse; }
    .sp-table th { text-align: left; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; padding: 10px 12px; border-bottom: 1px solid #e5e7eb; }
    .sp-table td { padding: 12px; border-bottom: 1px solid #f3f4f6; vertical-align: middle; }
</style>

<div class="container-fluid">

    <div class="flex flex-wrap items-end justify-between gap-4 mb-5">
        <div>
            <h3 class="text-3xl font-bold text-gray-900">{{ $title }}</h3>
            <p class="mt-1 text-sm text-gray-500">
                Statistik kerja penyelenggaraan kenderaan, bengkel dalam dan bengkel panel luar, tahun {{ $year }}.
            </p>
        </div>

        <form method="GET" action="{{ route('statistik-penyelenggaraan') }}" class="flex items-end gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Tahun</label>
                <select name="tahun" class="form-control" onchange="this.form.submit()">
                    @foreach($years as $y)
                        <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    {{-- KPI row --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-5">
        <div class="sp-card">
            <div class="sp-kpi-label">Jumlah Kerja</div>
            <div class="sp-kpi-value">{{ $overall['total'] }}</div>
            <div class="sp-kpi-sub">Belum dinilai {{ $belumDinilai }}</div>
        </div>
        <div class="sp-card">
            <div class="sp-kpi-label">Bengkel Dalam</div>
            <div class="sp-kpi-value" style="color:#1d4ed8">{{ $dalam['total'] }}</div>
            <div class="sp-kpi-sub">{{ $dalam['rate'] }}% kadar siap</div>
        </div>
        <div class="sp-card">
            <div class="sp-kpi-label">Bengkel Panel Luar</div>
            <div class="sp-kpi-value" style="color:#7c3aed">{{ $luar['total'] }}</div>
            <div class="sp-kpi-sub">{{ $luar['rate'] }}% kadar siap</div>
        </div>
        <div class="sp-card">
            <div class="sp-kpi-label">Selesai</div>
            <div class="sp-kpi-value" style="color:#059669">{{ $overall['selesai'] }}</div>
            <div class="sp-kpi-sub">{{ $overall['aktif'] }} dalam proses &middot; {{ $overall['batal'] }} batal</div>
        </div>
        <div class="sp-card">
            <div class="sp-kpi-label">Sebutharga Luar</div>
            <div class="sp-kpi-value" style="font-size:24px">RM {{ number_format($kosLuar, 2) }}</div>
            <div class="sp-kpi-sub">Jumlah sebutharga bengkel panel</div>
        </div>
    </div>

    {{-- Dalam vs luar comparison --}}
    <div class="sp-card mb-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach([['Bengkel Dalam', $dalam, '#1d4ed8'], ['Bengkel Panel Luar', $luar, '#7c3aed']] as [$label, $s, $color])
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-semibold" style="color:{{ $color }}">{{ $label }}</span>
                        <span class="text-sm text-gray-500">{{ $s['total'] }} kerja &middot; {{ $s['rate'] }}% siap &middot; purata {{ $fmtHours($s['avg_hours']) }}</span>
                    </div>
                    <div class="sp-bar">
                        @if($s['total'])
                            <div style="width: {{ $s['selesai'] / $s['total'] * 100 }}%; background:#10b981"></div>
                            <div style="width: {{ $s['aktif'] / $s['total'] * 100 }}%; background:#f59e0b"></div>
                            <div style="width: {{ $s['batal'] / $s['total'] * 100 }}%; background:#f43f5e"></div>
                        @endif
                    </div>
                    <div class="flex gap-4 mt-2 text-xs text-gray-500">
                        <span>&#9632; <span style="color:#10b981">Selesai</span> {{ $s['selesai'] }}</span>
                        <span>&#9632; <span style="color:#f59e0b">Dalam proses</span> {{ $s['aktif'] }}</span>
                        <span>&#9632; <span style="color:#f43f5e">Batal</span> {{ $s['batal'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-5">
        <div class="sp-card lg:col-span-2">
            <h4 class="font-semibold text-gray-900 mb-1">Tren bulanan</h4>
            <p class="text-xs text-gray-500 mb-3">Kerja baharu mengikut bulan permohonan.</p>
            <div style="height:280px"><canvas id="chartMonthly"></canvas></div>
        </div>
        <div class="sp-card">
            <h4 class="font-semibold text-gray-900 mb-1">Dalam vs luar</h4>
            <p class="text-xs text-gray-500 mb-3">Pecahan kerja yang telah dinilai.</p>
            <div style="height:280px"><canvas id="chartSplit"></canvas></div>
        </div>
    </div>

    <div class="sp-card mb-5">
        <h4 class="font-semibold text-gray-900 mb-1">Mengikut kategori (10 teratas)</h4>
        <p class="text-xs text-gray-500 mb-3">Bilangan kerja setiap kategori penyelenggaraan.</p>
        <div style="height: {{ max(160, count($byKategori) * 40) }}px"><canvas id="chartKategori"></canvas></div>
    </div>

    {{-- Bengkel panel luar: shown only when there are jobs. Overall first, details on click. --}}
    @if(count($panels))
        <div x-data="{ open: null }" class="mb-5">
            <div class="mb-3 mt-2">
                <h4 class="text-xl font-bold text-gray-900">Statistik Bengkel Panel Luar</h4>
                <p class="text-sm text-gray-500">Ringkasan keseluruhan tahun {{ $year }}. Klik satu bengkel untuk melihat statistik penuh.</p>
            </div>

            <div class="sp-card mb-4">
                <h4 class="font-semibold text-gray-900 mb-1">Perbandingan bengkel</h4>
                <p class="text-xs text-gray-500 mb-3">Selesai berbanding belum selesai bagi setiap bengkel panel.</p>
                <div style="height: {{ max(160, count($panels) * 44) }}px"><canvas id="chartPanels"></canvas></div>
            </div>

            {{-- Compact selector --}}
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3 mb-4">
                @foreach($panels as $i => $p)
                    @php $s = $p['stats']; @endphp
                    <button type="button" @click="open = (open === {{ $i }} ? null : {{ $i }}); $nextTick(() => window.spRenderPanel && window.spRenderPanel({{ $i }}))"
                        class="sp-card text-left transition hover:shadow-md"
                        :style="open === {{ $i }} ? 'border-color:#7c3aed; box-shadow:0 0 0 2px #ede9fe' : ''">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-gray-900 truncate">{{ $p['nama'] }}</span>
                            <span class="text-xs font-semibold" style="color:#7c3aed">{{ $s['total'] }} kerja</span>
                        </div>
                        <div class="sp-bar mt-3"><div class="{{ $rateColor($s['rate']) }}" style="width: {{ $s['rate'] }}%"></div></div>
                        <div class="flex justify-between mt-1 text-xs text-gray-500">
                            <span>{{ $s['rate'] }}% siap</span>
                            <span x-text="open === {{ $i }} ? 'Sembunyi ▲' : 'Lihat butiran ▼'"></span>
                        </div>
                    </button>
                @endforeach
            </div>

            {{-- Full details of the selected bengkel --}}
            @foreach($panels as $i => $p)
                @php $s = $p['stats']; @endphp
                <div x-show="open === {{ $i }}" x-cloak x-transition class="sp-card" style="border-color:#c4b5fd">
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div>
                            <div class="text-lg font-bold text-gray-900">{{ $p['nama'] }}</div>
                            <div class="text-xs text-gray-500">{{ $s['total'] }} kerja &middot; {{ $p['bil_sebutharga'] }} sebutharga dikemukakan &middot; tahun {{ $year }}</div>
                        </div>
                        <button type="button" @click="open = null" class="text-sm text-gray-400 hover:text-gray-700">Tutup &#10005;</button>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-center">
                        <div class="rounded-xl bg-gray-50 py-3"><div class="text-2xl font-bold" style="color:#059669">{{ $s['selesai'] }}</div><div class="text-xs text-gray-500">Selesai</div></div>
                        <div class="rounded-xl bg-gray-50 py-3"><div class="text-2xl font-bold" style="color:#d97706">{{ $s['aktif'] }}</div><div class="text-xs text-gray-500">Dalam proses</div></div>
                        <div class="rounded-xl bg-gray-50 py-3"><div class="text-2xl font-bold" style="color:#e11d48">{{ $s['batal'] }}</div><div class="text-xs text-gray-500">Batal</div></div>
                        <div class="rounded-xl bg-gray-50 py-3"><div class="text-2xl font-bold text-gray-900">{{ $fmtHours($s['avg_hours']) }}</div><div class="text-xs text-gray-500">Purata siap</div></div>
                    </div>

                    <div class="mt-4">
                        <div class="flex justify-between text-xs text-gray-500 mb-1"><span>Kadar siap</span><span>{{ $s['rate'] }}%</span></div>
                        <div class="sp-bar"><div class="{{ $rateColor($s['rate']) }}" style="width: {{ $s['rate'] }}%"></div></div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-4">
                        <div class="rounded-xl bg-violet-50 px-4 py-3">
                            <div class="text-xs text-gray-500">Jumlah sebutharga</div>
                            <div class="text-lg font-semibold text-gray-900">RM {{ number_format($p['kos'], 2) }}</div>
                        </div>
                        <div class="rounded-xl bg-violet-50 px-4 py-3">
                            <div class="text-xs text-gray-500">Purata sebutharga</div>
                            <div class="text-lg font-semibold text-gray-900">{{ $p['avg_kos'] !== null ? 'RM ' . number_format($p['avg_kos'], 2) : '-' }}</div>
                        </div>
                    </div>

                    @if(count($p['categories']))
                        <div class="mt-4">
                            <div class="text-xs font-semibold text-gray-500 mb-2">Kategori kerja</div>
                            <div class="flex flex-wrap gap-1">
                                @foreach($p['categories'] as $cat => $n)
                                    <span style="display:inline-flex;gap:4px;padding:2px 10px;border-radius:999px;font-size:12px;background:#f3f4f6;color:#374151">{{ $cat }} <b>{{ $n }}</b></span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="mt-4">
                        <div class="text-xs font-semibold text-gray-500 mb-2">Kerja mengikut bulan</div>
                        <div style="height:180px"><canvas id="panelMonthly{{ $i }}"></canvas></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const monthly = @json($monthly);
        const bulan = @json($bulan);
        const kategori = @json($byKategori);
        const panels = @json(collect($panels)->map(fn ($p) => ['n' => $p['nama'], 's' => $p['stats']])->values());
        const split = [{{ $dalam['total'] }}, {{ $luar['total'] }}];
        const DALAM = '#2563eb', LUAR = '#8b5cf6';
        const intAxis = { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f3f4f6' } };
        const el = id => document.getElementById(id);

        new Chart(el('chartMonthly'), {
            type: 'bar',
            data: {
                labels: bulan,
                datasets: [
                    { label: 'Bengkel Dalam', data: monthly.dalam, backgroundColor: DALAM, borderRadius: 4 },
                    { label: 'Bengkel Panel Luar', data: monthly.luar, backgroundColor: LUAR, borderRadius: 4 },
                ],
            },
            options: { maintainAspectRatio: false, scales: { y: intAxis, x: { grid: { display: false } } }, plugins: { legend: { position: 'bottom' } } },
        });

        new Chart(el('chartSplit'), {
            type: 'doughnut',
            data: { labels: ['Bengkel Dalam', 'Bengkel Panel Luar'], datasets: [{ data: split, backgroundColor: [DALAM, LUAR], borderWidth: 0 }] },
            options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } },
        });

        if (panels.length) {
            new Chart(el('chartPanels'), {
                type: 'bar',
                data: {
                    labels: panels.map(p => p.n),
                    datasets: [
                        { label: 'Selesai', data: panels.map(p => p.s.selesai), backgroundColor: '#10b981' },
                        { label: 'Dalam proses', data: panels.map(p => p.s.aktif), backgroundColor: '#f59e0b' },
                        { label: 'Batal', data: panels.map(p => p.s.batal), backgroundColor: '#f43f5e' },
                    ],
                },
                options: {
                    indexAxis: 'y', maintainAspectRatio: false,
                    scales: { x: { ...intAxis, stacked: true }, y: { stacked: true, grid: { display: false } } },
                    plugins: { legend: { position: 'bottom' } },
                },
            });

            // Detail charts sit in hidden blocks; draw each one the first time it is opened.
            const panelMonthly = @json(collect($panels)->pluck('monthly')->values());
            const drawn = {};
            window.spRenderPanel = function (i) {
                const c = el('panelMonthly' + i);
                if (!c || drawn[i]) return;
                drawn[i] = true;
                new Chart(c, {
                    type: 'bar',
                    data: { labels: bulan, datasets: [{ label: 'Kerja', data: panelMonthly[i], backgroundColor: LUAR, borderRadius: 4 }] },
                    options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: intAxis, x: { grid: { display: false } } } },
                });
            };
        }

        const labels = Object.keys(kategori);
        if (labels.length) {
            new Chart(el('chartKategori'), {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        { label: 'Bengkel Dalam', data: labels.map(k => kategori[k].dalam), backgroundColor: DALAM },
                        { label: 'Bengkel Panel Luar', data: labels.map(k => kategori[k].luar), backgroundColor: LUAR },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    maintainAspectRatio: false,
                    scales: { x: { ...intAxis, stacked: true }, y: { stacked: true, grid: { display: false } } },
                    plugins: { legend: { position: 'bottom' } },
                },
            });
        }
    })();
</script>
@endpush
