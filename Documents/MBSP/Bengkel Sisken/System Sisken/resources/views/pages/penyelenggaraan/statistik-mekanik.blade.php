@extends('layouts.app')

@section('content')
@php
    $fmtHours = function ($h) {
        if ($h === null) return '-';
        return $h >= 24 ? round($h / 24, 1) . ' hari' : $h . ' jam';
    };
    $rateColor = fn ($r) => $r >= 75 ? 'bg-emerald-500' : ($r >= 40 ? 'bg-amber-500' : 'bg-rose-500');
    $maxGroupTotal = max(1, collect($groups)->max(fn ($g) => $g['stats']['total']) ?? 1);
    $maxPersonalTotal = max(1, collect($personal)->max(fn ($p) => $p['stats']['total']) ?? 1);
@endphp

<style>
    .sm-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 18px 20px; }
    .sm-kpi-label { font-size: 12px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: #6b7280; }
    .sm-kpi-value { font-size: 30px; font-weight: 700; line-height: 1.1; color: #111827; margin-top: 6px; }
    .sm-kpi-sub { font-size: 12px; color: #6b7280; margin-top: 4px; }
    .sm-tab { padding: 8px 18px; border-radius: 999px; font-size: 14px; font-weight: 600; color: #4b5563; border: 1px solid #e5e7eb; background: #fff; cursor: pointer; }
    .sm-tab.active { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
    .sm-bar { height: 8px; border-radius: 999px; background: #f3f4f6; overflow: hidden; display: flex; }
    .sm-chip { display: inline-flex; align-items: center; gap: 4px; padding: 2px 10px; border-radius: 999px; font-size: 12px; background: #f3f4f6; color: #374151; }
    .sm-chip.leader { background: #fef3c7; color: #92400e; font-weight: 600; }
    .sm-pill { font-size: 12px; font-weight: 600; padding: 2px 10px; border-radius: 999px; }
    .sm-table { width: 100%; font-size: 14px; border-collapse: collapse; }
    .sm-table th { text-align: left; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; padding: 10px 12px; border-bottom: 1px solid #e5e7eb; }
    .sm-table td { padding: 12px; border-bottom: 1px solid #f3f4f6; vertical-align: middle; }
</style>

<div class="container-fluid" x-data="{ tab: 'ringkasan' }">

    {{-- Header + filters --}}
    <div class="flex flex-wrap items-end justify-between gap-4 mb-5">
        <div>
            <h3 class="text-3xl font-bold text-gray-900">{{ $title }}</h3>
            <p class="mt-1 text-sm text-gray-500">
                Prestasi kerja penyelenggaraan mengikut kumpulan dan individu mekanik, tahun {{ $year }}.
            </p>
        </div>

        <form method="GET" action="{{ route('statistik-mekanik') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Tahun</label>
                <select name="tahun" class="form-control" onchange="this.form.submit()">
                    @foreach($years as $y)
                        <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Kategori</label>
                <select name="kategori" class="form-control" onchange="this.form.submit()">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $c)
                        <option value="{{ $c }}" @selected($c === $kategori)>{{ $c }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    {{-- KPI row --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-5">
        <div class="sm-card">
            <div class="sm-kpi-label">Jumlah Tugasan</div>
            <div class="sm-kpi-value">{{ $overall['total'] }}</div>
            <div class="sm-kpi-sub">Kumpulan {{ $overallGroup['total'] }} &middot; Individu {{ $overallPersonal['total'] }}</div>
        </div>
        <div class="sm-card">
            <div class="sm-kpi-label">Selesai</div>
            <div class="sm-kpi-value" style="color:#059669">{{ $overall['selesai'] }}</div>
            <div class="sm-kpi-sub">{{ $overall['rate'] }}% kadar siap</div>
        </div>
        <div class="sm-card">
            <div class="sm-kpi-label">Dalam Proses</div>
            <div class="sm-kpi-value" style="color:#d97706">{{ $overall['aktif'] }}</div>
            <div class="sm-kpi-sub">Belum disiapkan</div>
        </div>
        <div class="sm-card">
            <div class="sm-kpi-label">Dibatalkan</div>
            <div class="sm-kpi-value" style="color:#e11d48">{{ $overall['batal'] }}</div>
            <div class="sm-kpi-sub">&nbsp;</div>
        </div>
        <div class="sm-card">
            <div class="sm-kpi-label">Purata Masa Siap</div>
            <div class="sm-kpi-value">{{ $fmtHours($overall['avg_hours']) }}</div>
            <div class="sm-kpi-sub">Tugasan &rarr; selesai</div>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2 mb-5">
        <button type="button" class="sm-tab" :class="{ 'active': tab === 'ringkasan' }" @click="tab = 'ringkasan'">Ringkasan</button>
        <button type="button" class="sm-tab" :class="{ 'active': tab === 'kumpulan' }" @click="tab = 'kumpulan'">Kumpulan ({{ count($groups) }})</button>
        <button type="button" class="sm-tab" :class="{ 'active': tab === 'individu' }" @click="tab = 'individu'">Individu ({{ count($personal) }})</button>
    </div>

    {{-- RINGKASAN --}}
    <div x-show="tab === 'ringkasan'" class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="sm-card lg:col-span-2">
            <h4 class="font-semibold text-gray-900 mb-1">Tren bulanan</h4>
            <p class="text-xs text-gray-500 mb-3">Tugasan diberi dan yang telah selesai, mengikut bulan tugasan.</p>
            <div style="height:280px"><canvas id="chartMonthly"></canvas></div>
        </div>
        <div class="sm-card">
            <h4 class="font-semibold text-gray-900 mb-1">Mengikut kategori</h4>
            <p class="text-xs text-gray-500 mb-3">Bilangan tugasan setiap kategori kerja.</p>
            <div style="height:280px"><canvas id="chartCategory"></canvas></div>
        </div>
        <div class="sm-card lg:col-span-3">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach([['Kumpulan', $overallGroup], ['Individu', $overallPersonal]] as [$label, $s])
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-semibold text-gray-900">{{ $label }}</span>
                            <span class="text-sm text-gray-500">{{ $s['total'] }} tugasan &middot; {{ $s['rate'] }}% siap &middot; purata {{ $fmtHours($s['avg_hours']) }}</span>
                        </div>
                        <div class="sm-bar">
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
    </div>

    {{-- KUMPULAN --}}
    <div x-show="tab === 'kumpulan'" x-cloak>
        @if(count($groups))
            <div class="sm-card mb-4">
                <h4 class="font-semibold text-gray-900 mb-1">Beban kerja kumpulan</h4>
                <p class="text-xs text-gray-500 mb-3">Selesai berbanding belum selesai bagi setiap kumpulan.</p>
                <div style="height: {{ max(160, count($groups) * 44) }}px"><canvas id="chartGroups"></canvas></div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                @foreach($groups as $g)
                    @php $s = $g['stats']; @endphp
                    <div class="sm-card">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="font-semibold text-gray-900">{{ $g['group_name'] }}</div>
                                <div class="text-xs text-gray-500">{{ $g['category_code'] }} &middot; {{ count($g['members']) }} ahli</div>
                            </div>
                            <span class="sm-pill" style="background:#eff6ff;color:#1d4ed8">{{ $s['total'] }} tugasan</span>
                        </div>

                        <div class="grid grid-cols-4 gap-2 mt-4 text-center">
                            <div><div class="text-xl font-bold" style="color:#059669">{{ $s['selesai'] }}</div><div class="text-xs text-gray-500">Selesai</div></div>
                            <div><div class="text-xl font-bold" style="color:#d97706">{{ $s['aktif'] }}</div><div class="text-xs text-gray-500">Proses</div></div>
                            <div><div class="text-xl font-bold" style="color:#e11d48">{{ $s['batal'] }}</div><div class="text-xs text-gray-500">Batal</div></div>
                            <div><div class="text-xl font-bold text-gray-900">{{ $fmtHours($s['avg_hours']) }}</div><div class="text-xs text-gray-500">Purata</div></div>
                        </div>

                        <div class="mt-4">
                            <div class="flex justify-between text-xs text-gray-500 mb-1"><span>Kadar siap</span><span>{{ $s['rate'] }}%</span></div>
                            <div class="sm-bar"><div class="{{ $rateColor($s['rate']) }}" style="width: {{ $s['rate'] }}%"></div></div>
                        </div>

                        @if(count($g['categories']))
                            <div class="flex flex-wrap gap-1 mt-3">
                                @foreach($g['categories'] as $cat => $n)
                                    <span class="sm-chip">{{ $cat }} <b>{{ $n }}</b></span>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-4 pt-3 border-t border-gray-100">
                            <div class="text-xs font-semibold text-gray-500 mb-2">Ahli kumpulan</div>
                            <div class="flex flex-wrap gap-1">
                                @forelse($g['members'] as $m)
                                    <span class="sm-chip {{ $m['leader'] ? 'leader' : '' }}">{{ $m['leader'] ? '★ ' : '' }}{{ $m['nama'] }}</span>
                                @empty
                                    <span class="text-xs text-gray-400">Tiada ahli aktif</span>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="sm-card text-center text-gray-500">Tiada kumpulan mekanik aktif.</div>
        @endif
    </div>

    {{-- INDIVIDU --}}
    <div x-show="tab === 'individu'" x-cloak>
        @if(count($personal))
            <div class="sm-card mb-4">
                <h4 class="font-semibold text-gray-900 mb-1">Beban kerja individu</h4>
                <p class="text-xs text-gray-500 mb-3">Tugasan penyelenggaraan yang diberi terus kepada seorang mekanik.</p>
                <div style="height: {{ max(160, count($personal) * 44) }}px"><canvas id="chartPersonal"></canvas></div>
            </div>

            <div class="sm-card overflow-x-auto">
                <table class="sm-table">
                    <thead>
                        <tr>
                            <th>Bil</th>
                            <th>Mekanik</th>
                            <th>Jawatan / Jabatan</th>
                            <th class="text-center">Jumlah</th>
                            <th class="text-center">Selesai</th>
                            <th class="text-center">Proses</th>
                            <th class="text-center">Batal</th>
                            <th>Purata</th>
                            <th style="min-width:150px">Kadar siap</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($personal as $i => $p)
                            @php $s = $p['stats']; @endphp
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <div class="font-semibold text-gray-900">{{ $p['nama'] }}</div>
                                    <div class="text-xs text-gray-500">{{ $p['nostaff'] }}</div>
                                </td>
                                <td>
                                    <div>{{ $p['jawatan'] ?: '-' }}</div>
                                    <div class="text-xs text-gray-500">{{ $p['jabatan'] ?: '-' }}</div>
                                </td>
                                <td class="text-center font-semibold">{{ $s['total'] }}</td>
                                <td class="text-center" style="color:#059669">{{ $s['selesai'] }}</td>
                                <td class="text-center" style="color:#d97706">{{ $s['aktif'] }}</td>
                                <td class="text-center" style="color:#e11d48">{{ $s['batal'] }}</td>
                                <td>{{ $fmtHours($s['avg_hours']) }}</td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <div class="sm-bar flex-1"><div class="{{ $rateColor($s['rate']) }}" style="width: {{ $s['rate'] }}%"></div></div>
                                        <span class="text-xs text-gray-600 w-9 text-right">{{ $s['rate'] }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="sm-card text-center text-gray-500">Tiada mekanik individu direkodkan.</div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const monthly = @json($monthly);
        const bulan = @json($bulan);
        const byCategory = @json($byCategory);
        const groups = @json(collect($groups)->map(fn ($g) => ['n' => $g['group_name'], 's' => $g['stats']])->values());
        const personal = @json(collect($personal)->map(fn ($p) => ['n' => $p['nama'], 's' => $p['stats']])->values());

        const C = { selesai: '#10b981', aktif: '#f59e0b', batal: '#f43f5e', blue: '#2563eb' };
        const palette = ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6', '#f43f5e', '#06b6d4', '#84cc16'];
        const intAxis = { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f3f4f6' } };

        const el = id => document.getElementById(id);

        if (el('chartMonthly')) {
            new Chart(el('chartMonthly'), {
                type: 'bar',
                data: {
                    labels: bulan,
                    datasets: [
                        { label: 'Tugasan', data: monthly.assigned, backgroundColor: '#bfdbfe', borderRadius: 4 },
                        { label: 'Selesai', data: monthly.selesai, backgroundColor: C.selesai, borderRadius: 4 },
                    ],
                },
                options: { maintainAspectRatio: false, scales: { y: intAxis, x: { grid: { display: false } } }, plugins: { legend: { position: 'bottom' } } },
            });
        }

        if (el('chartCategory')) {
            const labels = Object.keys(byCategory);
            new Chart(el('chartCategory'), {
                type: 'doughnut',
                data: { labels, datasets: [{ data: Object.values(byCategory), backgroundColor: labels.map((_, i) => palette[i % palette.length]), borderWidth: 0 }] },
                options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } },
            });
        }

        function stacked(id, rows) {
            if (!el(id) || !rows.length) return;
            new Chart(el(id), {
                type: 'bar',
                data: {
                    labels: rows.map(r => r.n),
                    datasets: [
                        { label: 'Selesai', data: rows.map(r => r.s.selesai), backgroundColor: C.selesai },
                        { label: 'Dalam proses', data: rows.map(r => r.s.aktif), backgroundColor: C.aktif },
                        { label: 'Batal', data: rows.map(r => r.s.batal), backgroundColor: C.batal },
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

        // Charts inside hidden tabs have zero size until shown; build them on first reveal.
        const pending = { kumpulan: () => stacked('chartGroups', groups), individu: () => stacked('chartPersonal', personal) };
        document.querySelectorAll('.sm-tab').forEach(btn => btn.addEventListener('click', () => {
            const key = btn.textContent.trim().toLowerCase().split(' ')[0];
            if (pending[key]) { setTimeout(pending[key], 30); delete pending[key]; }
        }));
    })();
</script>
@endpush
