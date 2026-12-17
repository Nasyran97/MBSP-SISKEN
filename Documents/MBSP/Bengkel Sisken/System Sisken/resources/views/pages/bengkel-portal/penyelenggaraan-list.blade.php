@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h3 class="text-3xl font-bold text-gray-900">{{ $title ?? 'Senarai Penyelenggaraan' }}</h3>
        <p class="mt-1 text-sm text-gray-500">
            Kerja penyelenggaraan yang ditugaskan kepada {{ session('bengkel_nama') }}.
        </p>
    </div>

    @php
        $isDone = fn ($r) => in_array(strtoupper(trim((string) ($r->STATUS ?? ''))), ['COMPLETED', 'COMPLETE', 'SELESAI'], true);
        $countSelesai = $rows->filter($isDone)->count();
        $countProses = $rows->count() - $countSelesai;
    @endphp

    <x-common.component-card title="Senarai Penyelenggaraan">
        <div class="bengkel-tabs">
            <button type="button" class="tab-btn active" data-tab="PROGRESS">Dalam Proses <span class="tab-count">{{ $countProses }}</span></button>
            <button type="button" class="tab-btn" data-tab="COMPLETED">Selesai <span class="tab-count tab-count-neutral">{{ $countSelesai }}</span></button>
        </div>

        <div class="p-1 overflow-x-auto">
            <table id="bengkelKerjaTable" class="user-table">
                <thead>
                    <tr>
                        <th class="col-bil">Bil</th>
                        <th>No Arahan Kerja</th>
                        <th>No Plat</th>
                        <th>Model Kenderaan</th>
                        <th>Jenis Kenderaan</th>
                        <th>Odometer</th>
                        <th>Kategori Kerja</th>
                        <th class="col-center">Tempoh (Hari)</th>
                        <th>Tarikh Lulus</th>
                        <th>Catatan</th>
                        <th>Status Sebutharga</th>
                        <th>Tarikh Selesai</th>
                        <th class="col-center">Tindakan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $i => $row)
                        @php
                            $ids = array_filter(array_map('trim', explode(',', (string) ($row->JC_KATEGORI_IDS ?? ''))));
                            $kategori = collect($ids)->map(fn ($id) => $kategoriNames[$id] ?? null)->filter()->implode(' / ');
                            $catatan = trim((string) ($row->JC_KATEGORI_REMARK ?: ($row->JC_REMARK ?: $row->REPAIR_REMARK)));
                            $done = $isDone($row);
                            $accepted = !empty($row->BENGKEL_ACCEPTED_AT);
                            $submitted = !empty($row->SH_SUBMITTED_AT);
                            $shStatus = $submitted ? strtoupper((string) ($row->SH_STATUS ?: 'MENUNGGU')) : '';
                            $shApproved = $shStatus === 'LULUS';
                            [$shLabel, $shClass] = match ($shStatus) {
                                'MENUNGGU' => ['Menunggu Kelulusan', 'sh-st-wait'],
                                'LULUS' => ['Diluluskan', 'sh-st-ok'],
                                'DITOLAK' => ['Ditolak', 'sh-st-no'],
                                default => $accepted ? ['Belum Dihantar', 'sh-st-none'] : [null, null],
                            };
                            $items = ($shItems[$row->ID] ?? collect())->values();
                            $siapDate = $row->SH_JANGKA_SIAP ? \Carbon\Carbon::parse($row->SH_JANGKA_SIAP) : null;
                            $maxSiap = $row->MAX_SIAP ? \Carbon\Carbon::parse($row->MAX_SIAP) : null;
                            $bulan = $items->pluck('tempoh_jaminan')->filter(fn ($b) => $b !== null && $b !== '')->map(fn ($b) => (int) $b)->unique()->sort()->values();
                            $jaminanText = match (true) {
                                $bulan->isEmpty() => '-',
                                $bulan->count() === 1 => $bulan[0] . ' BULAN',
                                default => $bulan->slice(0, -1)->implode(',') . ' DAN ' . $bulan->last() . ' BULAN',
                            };
                            $dash = fn ($v) => ($v === null || $v === '') ? '-' : $v;
                            $info = [
                                'plat' => $row->NO_PLAT ?: '-',
                                'model' => trim(($row->BUATAN ?? '') . ' ' . ($row->MODEL ?? '')) ?: '-',
                                'noArahan' => $row->NO_ARAHAN_KERJA ?: '-',
                                'jobStatus' => $done ? ['Selesai', 'sh-st-ok'] : ['Dalam Proses', 'sh-st-wait'],
                                'kenderaan' => [
                                    ['No Plat', $row->NO_PLAT ?: '-'],
                                    ['Model Kenderaan', trim(($row->BUATAN ?? '') . ' ' . ($row->MODEL ?? '')) ?: '-'],
                                    ['Jenis Kenderaan', $row->JENIS_KENDERAAN ?: '-'],
                                    ['Odometer', $row->ODOMETER !== null ? number_format((float) $row->ODOMETER) . ' km' : '-'],
                                ],
                                'kerja' => [
                                    ['No Arahan Kerja', $row->NO_ARAHAN_KERJA ?: '-'],
                                    ['Kategori Kerja', $kategori ?: ($row->KATEGORI_NAMA ?: '-')],
                                    ['Tempoh (Hari Bekerja)', $dash($row->JC_TEMPOH_HARI)],
                                    ['Tarikh Lulus', $row->JURUTERA_AT ? \Carbon\Carbon::parse($row->JURUTERA_AT)->format('d/m/Y') : '-'],
                                    ['Tarikh Terima', $accepted ? \Carbon\Carbon::parse($row->BENGKEL_ACCEPTED_AT)->format('d/m/Y') : '-'],
                                    ['Tarikh Maksimum Siap', $maxSiap ? $maxSiap->format('d/m/Y') : '-'],
                                ],
                                'catatan' => $catatan !== '' ? $catatan : '-',
                                'sh' => [
                                    'badge' => $shLabel ? [$shLabel, $shClass] : null,
                                    'rows' => [
                                        ['No Sebutharga', $row->SH_NO ?: '-'],
                                        ['Tarikh Sebutharga', $submitted ? \Carbon\Carbon::parse($row->SH_SUBMITTED_AT)->format('d/m/Y H:i') : '-'],
                                        ['Jangka Kenderaan Siap', $siapDate ? $siapDate->format('d/m/Y') : '-'],
                                        ['Tempoh Jaminan', $jaminanText],
                                    ],
                                    'reject' => ($shStatus === 'DITOLAK' && $row->SH_REMARK) ? $row->SH_REMARK : null,
                                    'jumlah' => $submitted ? number_format((float) $row->SH_JUMLAH, 2) : null,
                                    'items' => $items->map(fn ($it) => [
                                        'alat' => $it['alat_ganti'],
                                        'jaminan' => $it['tempoh_jaminan'],
                                        'unit' => $it['unit'],
                                        'seunit' => number_format((float) $it['harga_seunit'], 2),
                                        'harga' => number_format($it['unit'] * (float) $it['harga_seunit'], 2),
                                    ])->values(),
                                ],
                            ];
                        @endphp
                        <tr data-tab="{{ $isDone($row) ? 'COMPLETED' : 'PROGRESS' }}">
                            <td class="col-bil">{{ $i + 1 }}</td>
                            <td>{{ $row->NO_ARAHAN_KERJA ?: '-' }}</td>
                            <td><strong>{{ $row->NO_PLAT ?: '-' }}</strong></td>
                            <td>{{ trim(($row->BUATAN ?? '') . ' ' . ($row->MODEL ?? '')) ?: '-' }}</td>
                            <td>{{ $row->JENIS_KENDERAAN ?: '-' }}</td>
                            <td>{{ $row->ODOMETER !== null ? number_format((float) $row->ODOMETER) . ' km' : '-' }}</td>
                            <td>{{ $kategori ?: ($row->KATEGORI_NAMA ?: '-') }}</td>
                            <td class="col-center">{{ $row->JC_TEMPOH_HARI ?: '-' }}</td>
                            <td>{{ $row->JURUTERA_AT ? \Carbon\Carbon::parse($row->JURUTERA_AT)->format('d/m/Y') : '-' }}</td>
                            <td class="cell-text">{{ $catatan !== '' ? $catatan : '-' }}</td>
                            <td>
                                @if($shLabel)
                                    <span class="sh-badge {{ $shClass }}">{{ $shLabel }}</span>
                                    @if($row->SH_NO)
                                        <div class="sh-ref">{{ $row->SH_NO }}@if($submitted) &middot; {{ \Carbon\Carbon::parse($row->SH_SUBMITTED_AT)->format('d/m/Y') }}@endif</div>
                                    @endif
                                    @if($shStatus === 'DITOLAK' && $row->SH_REMARK)
                                        <div class="sh-reject-reason"><strong>Sebab ditolak:</strong> {{ $row->SH_REMARK }}</div>
                                        <div class="sh-reject-hint">Sila betulkan dan hantar semula sebutharga.</div>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $row->COMPLETED_AT ? \Carbon\Carbon::parse($row->COMPLETED_AT)->format('d/m/Y') : '-' }}</td>
                            <td class="col-center">
                                <div class="act-wrap">
                                    <button type="button" class="act-btn act-info" title="Maklumat" data-info="{{ json_encode($info) }}">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                                    </button>
                                    @if(!$done && $row->NO_ARAHAN_KERJA)
                                        <a href="{{ route('bengkel-penyelenggaraan.arahan-kerja', $row->ID) }}" target="_blank" rel="noopener"
                                           class="act-btn act-info" title="Arahan Kerja (PDF)">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5ZM14 3v5h5M9 13h6M9 17h6"/></svg>
                                        </a>
                                    @endif
                                    @if(!$done)
                                        @if(!$accepted)
                                            <button type="button" class="act-btn act-terima" data-id="{{ $row->ID }}" data-plat="{{ $row->NO_PLAT }}">Terima</button>
                                        @elseif(!$shApproved)
                                            <button type="button" class="act-btn act-sh {{ $submitted ? 'is-done' : '' }}"
                                                data-id="{{ $row->ID }}" data-plat="{{ $row->NO_PLAT }}"
                                                data-items="{{ json_encode($items) }}"
                                                data-siap="{{ $siapDate ? $siapDate->format('Y-m-d') : '' }}"
                                                data-max="{{ $maxSiap ? $maxSiap->format('Y-m-d') : '' }}"
                                                data-hari="{{ $row->JC_TEMPOH_HARI ?: '' }}"
                                                data-no="{{ $row->SH_NO }}"
                                                data-reject="{{ $shStatus === 'DITOLAK' ? $row->SH_REMARK : '' }}">
                                                {{ $shStatus === 'DITOLAK' ? 'Hantar Semula Sebutharga' : ($submitted ? 'Kemaskini Sebutharga' : 'Sebutharga') }}
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                            <td>{{ $done ? 'COMPLETED' : 'PROGRESS' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-common.component-card>
</div>

{{-- Maklumat modal --}}
<dialog class="bp-modal" id="infoModal">
    <div class="bp-dialog bp-info">
        <div class="inf-hero">
            <button type="button" class="inf-x" data-close aria-label="Tutup">&times;</button>
            <div class="inf-kicker">Maklumat Kerja</div>
            <div class="inf-plat" id="infPlat">-</div>
            <div class="inf-sub"><span id="infModel">-</span> <span class="inf-dot">&bull;</span> <span id="infArahan">-</span></div>
            <span class="sh-badge" id="infStatus"></span>
        </div>
        <div class="bp-body inf-body" id="infoBody"></div>
        <div class="bp-foot"><button type="button" class="bp-btn bp-btn-light" data-close>Tutup</button></div>
    </div>
</dialog>

{{-- Terima modal --}}
<dialog class="bp-modal" id="terimaModal">
    <div class="bp-dialog">
        <div class="bp-head"><h4>Terima Kerja</h4><button type="button" class="bp-x" data-close>&times;</button></div>
        <div class="bp-body">
            <div id="terimaError" class="bp-error" style="display:none"></div>
            <p style="margin:0;font-size:14px;color:#344054;">Terima kerja penyelenggaraan untuk kenderaan <strong id="terimaPlat"></strong>?</p>
        </div>
        <div class="bp-foot">
            <button type="button" class="bp-btn bp-btn-light" data-close>Batal</button>
            <button type="button" class="bp-btn bp-btn-primary" id="terimaConfirm">Terima</button>
        </div>
    </div>
</dialog>

{{-- Sebutharga modal --}}
<dialog class="bp-modal" id="shModal">
    <div class="bp-dialog bp-wide">
        <div class="bp-head"><h4>Sebutharga <span id="shPlat" class="bp-sub"></span></h4><button type="button" class="bp-x" data-close>&times;</button></div>
        <div class="bp-body">
            <div id="shReject" class="bp-reject" style="display:none"></div>
            <div id="shError" class="bp-error" style="display:none"></div>
            <div class="overflow-x-auto">
                <table class="sh-table">
                    <thead>
                        <tr>
                            <th>Alat Ganti</th>
                            <th style="width:130px">Tempoh Jaminan (Bulan)</th>
                            <th style="width:90px">Unit</th>
                            <th style="width:140px">Harga Seunit (RM)</th>
                            <th style="width:140px">Harga (RM)</th>
                            <th style="width:44px"></th>
                        </tr>
                    </thead>
                    <tbody id="shRows"></tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="sh-total-label">Jumlah Harga (RM)</td>
                            <td class="sh-total" id="shTotal">0.00</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="sh-jaminan">Tempoh Jaminan: <strong id="shJaminan">-</strong></div>
            <button type="button" class="bp-btn bp-btn-outline" id="shAdd">+ Tambah Item</button>
            <div class="sh-siap">
                <label for="shSiap">Jangka Kenderaan Siap</label>
                <input type="text" id="shSiap" placeholder="Pilih tarikh" readonly>
                <small id="shSiapHint" style="display:none;margin-top:6px;color:#667085;font-size:12px;"></small>
            </div>
        </div>
        <div class="bp-foot">
            <button type="button" class="bp-btn bp-btn-light" data-close>Batal</button>
            <button type="button" class="bp-btn bp-btn-primary" id="shSubmit">Hantar Sebutharga</button>
        </div>
    </div>
</dialog>

<style>
    .user-table { width:100% !important; min-width:1000px; border-collapse:separate; border-spacing:0; font-size:13px; }
    .user-table thead th { background:#f8f9fb; color:#344054; font-weight:700; font-size:12px; text-transform:uppercase; letter-spacing:.3px; padding:14px 16px; border-bottom:1px solid #e9ecef; white-space:nowrap; }
    .user-table thead th, .user-table tbody td { text-align:left; }
    .user-table thead th.col-center, .user-table tbody td.col-center { text-align:center; }
    .user-table tbody td { padding:14px 16px; border-bottom:1px solid #eef1f4; vertical-align:middle; color:#101828; white-space:nowrap; }
    .user-table tbody td.cell-text { white-space:normal; min-width:240px; line-height:1.45; }
    .user-table .col-bil { width:60px; }
    .user-table tbody tr:hover td { background:#fafbfc; }

    .sh-badge { display:inline-block; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; white-space:nowrap; }
    .sh-st-wait { background:#fffaeb; color:#b54708; }
    .sh-st-ok { background:#ecfdf3; color:#027a48; }
    .sh-st-no { background:#fef3f2; color:#b42318; }
    .sh-st-none { background:#f2f4f7; color:#475467; }
    .sh-reject-reason { margin-top:6px; font-size:12px; color:#b42318; white-space:normal; max-width:240px; }
    .sh-ref { margin-top:4px; font-size:11px; font-weight:600; color:#667085; white-space:nowrap; }
    .sh-reject-hint { margin-top:2px; font-size:11px; color:#667085; white-space:normal; max-width:240px; }
    .bp-reject { background:#fef3f2; border:1px solid #fecdca; border-left:4px solid #d92d20; color:#7a271a; padding:12px 14px; border-radius:8px; font-size:13px; margin-bottom:14px; }
    .bp-reject strong { color:#b42318; }
    .act-wrap { display:flex; align-items:center; justify-content:center; gap:8px; }
    .act-btn { border:1px solid #d0d5dd; background:#fff; color:#344054; font-size:12px; font-weight:600; padding:7px 12px; border-radius:8px; cursor:pointer; white-space:nowrap; }
    .act-btn:hover { background:#f2f4f7; }
    .act-info { padding:6px; display:inline-flex; color:#175cd3; border-color:#b2ddff; background:#eff8ff; }
    .act-terima { background:#039855; border-color:#039855; color:#fff; }
    .act-terima:hover { background:#027a48; }
    .act-sh { background:#465fff; border-color:#465fff; color:#fff; }
    .act-sh:hover { background:#3641f5; }
    .act-sh.is-done { background:#fff; color:#465fff; }

    /* Native <dialog> + showModal(): rendered in the browser top layer, above the sidebar and header,
       and everything behind it (including the side menu) becomes unclickable. */
    dialog.bp-modal { border:0; margin:0; padding:16px; width:100vw; height:100vh; max-width:none; max-height:none; background:transparent; overflow:hidden; }
    dialog.bp-modal[open] { display:flex; align-items:center; justify-content:center; }
    dialog.bp-modal::backdrop { background:rgba(16,24,40,.55); }
    .sh-siap .flatpickr-wrapper { display:block; }
    .bp-dialog { background:#fff; border-radius:14px; width:100%; max-width:560px; max-height:92vh; display:flex; flex-direction:column; box-shadow:0 20px 50px rgba(16,24,40,.3); }
    .bp-dialog.bp-wide { max-width:860px; }
    .bp-head { display:flex; align-items:center; justify-content:space-between; padding:16px 20px; border-bottom:1px solid #eef1f4; }
    .bp-head h4 { margin:0; font-size:17px; font-weight:700; color:#101828; }
    .bp-sub { font-weight:500; color:#667085; font-size:14px; margin-left:6px; }
    .bp-x { border:none; background:none; font-size:26px; line-height:1; color:#667085; cursor:pointer; }
    .bp-body { padding:18px 20px; overflow-y:auto; }
    .bp-foot { display:flex; justify-content:flex-end; gap:10px; padding:14px 20px; border-top:1px solid #eef1f4; }
    .bp-btn { border-radius:8px; font-size:13px; font-weight:600; padding:9px 16px; cursor:pointer; border:1px solid transparent; }
    .bp-btn-light { background:#fff; border-color:#d0d5dd; color:#344054; }
    .bp-btn-primary { background:#465fff; color:#fff; }
    .bp-btn-primary:disabled { opacity:.6; cursor:not-allowed; }
    .bp-btn-outline { background:#fff; border-color:#465fff; color:#465fff; margin-top:10px; }
    .bp-error { background:#fef3f2; border:1px solid #fecdca; color:#b42318; padding:10px 12px; border-radius:8px; font-size:13px; margin-bottom:12px; }

    .bp-dialog.bp-info { max-width:720px; overflow:hidden; }
    .inf-hero { position:relative; padding:22px 24px 20px; color:#fff; background:linear-gradient(135deg,#1d2b64 0%,#465fff 100%); }
    .inf-x { position:absolute; top:12px; right:16px; border:none; background:rgba(255,255,255,.16); color:#fff; width:30px; height:30px; border-radius:999px; font-size:20px; line-height:1; cursor:pointer; }
    .inf-x:hover { background:rgba(255,255,255,.28); }
    .inf-kicker { font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; opacity:.75; }
    .inf-plat { margin-top:4px; font-size:28px; font-weight:800; letter-spacing:.02em; line-height:1.15; }
    .inf-sub { margin:4px 0 12px; font-size:13px; opacity:.9; }
    .inf-dot { margin:0 4px; opacity:.6; }
    .inf-hero .sh-badge { background:#fff; }
    .inf-body { background:#f9fafb; display:flex; flex-direction:column; gap:14px; }
    .inf-card { background:#fff; border:1px solid #eaecf0; border-radius:12px; padding:14px 16px; }
    .inf-card h5 { display:flex; align-items:center; gap:8px; margin:0 0 12px; font-size:12px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#475467; }
    .inf-card h5 .inf-ico { display:inline-flex; width:26px; height:26px; align-items:center; justify-content:center; border-radius:8px; background:#eff4ff; color:#3538cd; }
    .inf-card h5 .sh-badge { margin-left:auto; text-transform:none; letter-spacing:0; }
    .inf-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px 20px; }
    .inf-grid .inf-wide { grid-column:1 / -1; }
    .inf-lbl { font-size:11px; font-weight:600; color:#667085; text-transform:uppercase; letter-spacing:.04em; }
    .inf-val { margin-top:2px; font-size:14px; font-weight:600; color:#101828; word-break:break-word; }
    .inf-val.is-empty { color:#98a2b3; font-weight:500; }
    .inf-note { margin-top:2px; font-size:13.5px; line-height:1.5; color:#344054; background:#f9fafb; border-radius:8px; padding:10px 12px; white-space:pre-wrap; }
    .inf-items { width:100%; margin-top:14px; border-collapse:separate; border-spacing:0; font-size:12.5px; border:1px solid #eaecf0; border-radius:10px; overflow:hidden; }
    .inf-items th { background:#f8f9fb; padding:8px 10px; font-size:11px; letter-spacing:.04em; text-transform:uppercase; color:#475467; text-align:left; border-bottom:1px solid #eaecf0; }
    .inf-items td { padding:8px 10px; border-bottom:1px solid #f2f4f7; color:#101828; }
    .inf-items tr:last-child td { border-bottom:0; }
    .inf-items .num { text-align:right; white-space:nowrap; }
    .inf-items .ctr { text-align:center; white-space:nowrap; }
    .inf-total { display:flex; align-items:center; justify-content:space-between; margin-top:12px; padding:12px 16px; border-radius:10px; background:linear-gradient(135deg,#ecfdf3,#d1fadf); border:1px solid #abefc6; }
    .inf-total span { font-size:12px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#027a48; }
    .inf-total strong { font-size:20px; font-weight:800; color:#054f31; }
    .inf-reject { margin-top:12px; padding:10px 14px; border-radius:8px; background:#fef3f2; border:1px solid #fecdca; border-left:4px solid #d92d20; font-size:13px; color:#7a271a; }
    .inf-reject strong { color:#b42318; }
    @media (max-width:560px) { .inf-grid { grid-template-columns:1fr; } .inf-plat { font-size:24px; } }

    .sh-table { width:100%; border-collapse:collapse; font-size:13px; min-width:640px; }
    .sh-table th { text-align:left; font-size:12px; color:#344054; background:#f8f9fb; padding:10px 8px; border-bottom:1px solid #e9ecef; }
    .sh-table td { padding:8px 6px; border-bottom:1px solid #eef1f4; }
    .sh-table input { width:100%; border:1px solid #d0d5dd; border-radius:8px; padding:8px 10px; font-size:13px; }
    .sh-table input[readonly] { background:#f9fafb; text-align:right; font-weight:600; }
    .sh-table input.bad { border-color:#d92d20; }
    .sh-del { border:none; background:none; color:#d92d20; font-size:20px; cursor:pointer; }
    .sh-total-label { text-align:right; font-weight:700; padding-top:12px; }
    .sh-total { text-align:right; font-weight:800; font-size:15px; padding:12px 14px 12px 6px; }
    .sh-jaminan { margin-top:12px; font-size:13px; color:#344054; }
    .flatpickr-calendar { z-index:2147483600 !important; }
    .sh-siap { margin-top:18px; max-width:260px; }
    .sh-siap label { display:block; font-size:13px; font-weight:600; color:#344054; margin-bottom:6px; }
    .sh-siap input { width:100%; border:1px solid #d0d5dd; border-radius:8px; padding:9px 10px; font-size:13px; }
    .sh-siap input.bad { border-color:#d92d20; }

    .bengkel-tabs { display:flex; align-items:center; gap:6px; padding:4px; margin:0 0 16px; background:#f8f9fb; border:1px solid #eef1f4; border-radius:12px; width:fit-content; }
    .bengkel-tabs .tab-btn { border:none; background:transparent; color:#667085; font-size:13px; font-weight:600; padding:9px 18px; border-radius:9px; cursor:pointer; transition:all .15s ease; }
    .bengkel-tabs .tab-btn:hover { color:#344054; }
    .bengkel-tabs .tab-btn.active { box-shadow:0 1px 3px rgba(16,24,40,.12); }
    .bengkel-tabs .tab-btn[data-tab="PROGRESS"].active { background:#fffaeb; color:#b54708; }
    .bengkel-tabs .tab-btn[data-tab="COMPLETED"].active { background:#ecfdf3; color:#027a48; }
    .bengkel-tabs .tab-count { display:inline-flex; align-items:center; justify-content:center; min-width:20px; height:20px; padding:0 6px; margin-left:6px; border-radius:999px; background:#d92d20; color:#fff; font-size:11px; font-weight:700; line-height:1; vertical-align:middle; }
    .bengkel-tabs .tab-count-neutral { background:#98a2b3; }
</style>

@push('scripts')
<script>
$(document).ready(function () {
    const table = $('#bengkelKerjaTable').DataTable({
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        autoWidth: false,
        scrollX: true,
        scrollCollapse: true,
        columnDefs: [{ targets: 13, visible: false, searchable: true }],
        language: {
            search: "Carian:", lengthMenu: "Papar _MENU_ rekod",
            zeroRecords: "Tiada kerja dalam proses ditugaskan kepada anda.",
            emptyTable: "Tiada kerja dalam proses ditugaskan kepada anda.",
            info: "Paparan _START_ hingga _END_ daripada _TOTAL_ rekod", infoEmpty: "Tiada rekod",
            infoFiltered: "(ditapis daripada _MAX_ jumlah rekod)",
            paginate: { first: "Pertama", last: "Akhir", next: "Seterusnya", previous: "Sebelumnya" }
        }
    });

    const patterns = { PROGRESS: '^PROGRESS$', COMPLETED: '^COMPLETED$' };

    function applyTab(tab) {
        table.column(11).visible(tab === 'COMPLETED', false);   // Tarikh Selesai only on the Selesai tab
        table.column(13).search(patterns[tab], true, false).draw();
        table.columns.adjust();
    }

    document.querySelectorAll('.bengkel-tabs .tab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.bengkel-tabs .tab-btn').forEach(function (b) { b.classList.remove('active'); });
            this.classList.add('active');
            applyTab(this.dataset.tab);
        });
    });

    applyTab('PROGRESS');

    setTimeout(function () { table.columns.adjust().draw(false); }, 300);
    $(window).on('resize', function () { table.columns.adjust(); });

    // ---------- Tindakan: Maklumat / Terima / Sebutharga ----------
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const base = @json(url('/bengkel/penyelenggaraan'));
    const byId = function (x) { return document.getElementById(x); };
    const esc = function (t) { const d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; };
    const syncScrollLock = function () {
        document.body.style.overflow = document.querySelector('dialog.bp-modal[open]') ? 'hidden' : '';
    };
    const openModal = function (m) { if (!m.open) m.showModal(); syncScrollLock(); };
    const closeModal = function (m) { if (m.open) m.close(); syncScrollLock(); };

    document.querySelectorAll('dialog.bp-modal').forEach(function (m) {
        m.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', function () { closeModal(m); }); });
        m.addEventListener('mousedown', function (e) { if (e.target === m) closeModal(m); });
        m.addEventListener('close', syncScrollLock);   // Esc closes a <dialog> natively
    });

    function post(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify(body || {})
        }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, json: j }; }); });
    }

    // Maklumat
    $(document).on('click', '.act-info', function () {
        const info = JSON.parse(this.getAttribute('data-info'));

        byId('infPlat').textContent = info.plat;
        byId('infModel').textContent = info.model;
        byId('infArahan').textContent = info.noArahan;
        const st = byId('infStatus');
        st.textContent = info.jobStatus[0];
        st.className = 'sh-badge ' + info.jobStatus[1];

        const icon = {
            car: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 17h14M6 17l1.5-6h9L18 17M7 17v2M17 17v2M8 14h.01M16 14h.01"/></svg>',
            tool: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/></svg>',
            doc: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h4"/></svg>'
        };

        const rows = function (list) {
            return '<div class="inf-grid">' + list.map(function (r) {
                const empty = r[1] === '-' || r[1] === '';
                return '<div><div class="inf-lbl">' + esc(r[0]) + '</div><div class="inf-val' + (empty ? ' is-empty' : '') + '">' + esc(empty ? '-' : r[1]) + '</div></div>';
            }).join('') + '</div>';
        };

        const sh = info.sh;
        let shHtml = '<div class="inf-card"><h5><span class="inf-ico">' + icon.doc + '</span>Sebutharga' +
            (sh.badge ? '<span class="sh-badge ' + esc(sh.badge[1]) + '">' + esc(sh.badge[0]) + '</span>' : '') + '</h5>' + rows(sh.rows);

        if (sh.reject) {
            shHtml += '<div class="inf-reject"><strong>Sebab ditolak:</strong> ' + esc(sh.reject) +
                '<br><small>Sila betulkan dan hantar semula sebutharga.</small></div>';
        }
        if (sh.items && sh.items.length) {
            shHtml += '<table class="inf-items"><thead><tr><th>Alat Ganti</th><th class="ctr">Jaminan</th><th class="ctr">Unit</th>' +
                '<th class="num">Harga Seunit (RM)</th><th class="num">Harga (RM)</th></tr></thead><tbody>' +
                sh.items.map(function (i) {
                    return '<tr><td>' + esc(i.alat) + '</td><td class="ctr">' + esc(i.jaminan) + ' bulan</td><td class="ctr">' + esc(i.unit) +
                        '</td><td class="num">' + esc(i.seunit) + '</td><td class="num"><strong>' + esc(i.harga) + '</strong></td></tr>';
                }).join('') + '</tbody></table>';
        }
        if (sh.jumlah) {
            shHtml += '<div class="inf-total"><span>Jumlah Harga</span><strong>RM ' + esc(sh.jumlah) + '</strong></div>';
        }
        shHtml += '</div>';

        byId('infoBody').innerHTML =
            '<div class="inf-card"><h5><span class="inf-ico">' + icon.car + '</span>Kenderaan</h5>' + rows(info.kenderaan) + '</div>' +
            '<div class="inf-card"><h5><span class="inf-ico">' + icon.tool + '</span>Arahan Kerja</h5>' + rows(info.kerja) +
                '<div class="inf-lbl" style="margin-top:14px">Catatan</div><div class="inf-note">' + esc(info.catatan === '-' ? 'Tiada catatan.' : info.catatan) + '</div></div>' +
            shHtml;

        byId('infoBody').scrollTop = 0;
        openModal(byId('infoModal'));
    });

    // Terima -> reload; the row then shows the Sebutharga button
    let terimaId = null;
    $(document).on('click', '.act-terima', function () {
        terimaId = this.dataset.id;
        byId('terimaPlat').textContent = this.dataset.plat || '';
        byId('terimaError').style.display = 'none';
        byId('terimaConfirm').disabled = false;
        openModal(byId('terimaModal'));
    });

    byId('terimaConfirm').addEventListener('click', function () {
        const btn = this, err = byId('terimaError');
        btn.disabled = true;
        err.style.display = 'none';
        post(base + '/' + terimaId + '/terima').then(function (res) {
            if (res.ok) { window.location.href = window.location.pathname; return; }
            btn.disabled = false;
            err.textContent = res.json.message || 'Gagal menerima kerja.';
            err.style.display = 'block';
        }).catch(function () {
            btn.disabled = false;
            err.textContent = 'Ralat rangkaian.';
            err.style.display = 'block';
        });
    });

    // Sebutharga
    let shJobId = null;
    const shRows = byId('shRows');
    const fmt = function (n) { return n.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

    function recalc() {
        let total = 0;
        shRows.querySelectorAll('tr').forEach(function (tr) {
            const u = parseFloat(tr.querySelector('.f-unit').value) || 0;
            const h = parseFloat(tr.querySelector('.f-seunit').value) || 0;
            const line = Math.round(u * h * 100) / 100;
            tr.querySelector('.f-harga').value = line ? line.toFixed(2) : '';
            total += line;
        });
        byId('shTotal').textContent = fmt(total);

        // Tempoh jaminan summary: "1 BULAN", "1 DAN 2 BULAN", "1,2 DAN 3 BULAN"
        const set = [];
        shRows.querySelectorAll('.f-jaminan').forEach(function (i) {
            const v = parseInt(i.value);
            if (!isNaN(v) && v >= 0 && set.indexOf(v) === -1) set.push(v);
        });
        set.sort(function (a, b) { return a - b; });
        byId('shJaminan').textContent = !set.length ? '-'
            : set.length === 1 ? set[0] + ' BULAN'
            : set.slice(0, -1).join(',') + ' DAN ' + set[set.length - 1] + ' BULAN';
    }

    function addRow(d) {
        d = d || {};
        const tr = document.createElement('tr');
        tr.innerHTML =
            '<td><input type="text" class="f-alat" maxlength="255" placeholder="Nama alat ganti"></td>' +
            '<td><input type="number" class="f-jaminan" min="0" max="600" step="1"></td>' +
            '<td><input type="number" class="f-unit" min="1" step="1"></td>' +
            '<td><input type="number" class="f-seunit" min="0" step="0.01"></td>' +
            '<td><input type="text" class="f-harga" readonly tabindex="-1"></td>' +
            '<td><button type="button" class="sh-del" title="Buang">&times;</button></td>';
        tr.querySelector('.f-alat').value = d.alat_ganti || '';
        tr.querySelector('.f-jaminan').value = d.tempoh_jaminan != null ? d.tempoh_jaminan : '';
        tr.querySelector('.f-unit').value = d.unit || '';
        tr.querySelector('.f-seunit').value = d.harga_seunit != null ? d.harga_seunit : '';
        shRows.appendChild(tr);
        recalc();
    }

    shRows.addEventListener('input', recalc);
    shRows.addEventListener('click', function (e) {
        if (!e.target.classList.contains('sh-del')) return;
        if (shRows.children.length > 1) { e.target.closest('tr').remove(); recalc(); }
    });
    byId('shAdd').addEventListener('click', function () { addRow(); });

    const siapPicker = flatpickr('#shSiap', {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd/m/Y',
        minDate: 'today',
        disableMobile: true,
        allowInput: false,
        // Must live inside the dialog: a calendar appended to <body> would sit under the dialog's top layer.
        static: true,
        onOpen: function () {
            setTimeout(function () { siapPicker.calendarContainer.scrollIntoView({ block: 'nearest' }); }, 0);
        }
    });

    function openSebutHarga(id, plat, items, siap, maxDate, hari, reject, no) {
        shJobId = id;
        const rej = byId('shReject');
        if (reject) {
            rej.innerHTML = '<strong>Sebutharga ' + esc(no || '') + ' ditolak.</strong><br>Sebab: ' + esc(reject) +
                '<br><small>Sila betulkan dan hantar semula sebutharga.</small>';
            rej.style.display = 'block';
        } else {
            rej.style.display = 'none';
        }
        siapPicker.set('maxDate', maxDate || null);
        const hint = byId('shSiapHint');
        if (maxDate) {
            hint.textContent = 'Maksimum ' + maxDate.split('-').reverse().join('/') + ' (' + hari + ' hari bekerja dari tarikh terima, tidak termasuk hujung minggu dan cuti umum).';
            hint.style.display = 'block';
        } else {
            hint.style.display = 'none';
        }
        byId('shPlat').textContent = plat ? '- ' + plat : '';
        byId('shError').style.display = 'none';
        siapPicker.altInput.classList.remove('bad');
        siapPicker.setDate(siap || null, false);
        shRows.innerHTML = '';
        (items && items.length ? items : [{}]).forEach(addRow);
        recalc();
        openModal(byId('shModal'));
    }

    $(document).on('click', '.act-sh', function () {
        openSebutHarga(this.dataset.id, this.dataset.plat, JSON.parse(this.getAttribute('data-items') || '[]'), this.dataset.siap, this.dataset.max, this.dataset.hari, this.dataset.reject, this.dataset.no);
    });

    byId('shSubmit').addEventListener('click', function () {
        const btn = this, err = byId('shError');
        const items = [];
        let bad = false;
        shRows.querySelectorAll('input').forEach(function (i) { i.classList.remove('bad'); });
        siapPicker.altInput.classList.remove('bad');

        shRows.querySelectorAll('tr').forEach(function (tr) {
            const alat = tr.querySelector('.f-alat'), jam = tr.querySelector('.f-jaminan'),
                  unit = tr.querySelector('.f-unit'), se = tr.querySelector('.f-seunit');
            if (!alat.value.trim()) { alat.classList.add('bad'); bad = true; }
            if (jam.value === '' || +jam.value < 0) { jam.classList.add('bad'); bad = true; }
            if (!(parseInt(unit.value) >= 1)) { unit.classList.add('bad'); bad = true; }
            if (se.value === '' || +se.value < 0) { se.classList.add('bad'); bad = true; }
            items.push({
                alat_ganti: alat.value.trim(), tempoh_jaminan: parseInt(jam.value),
                unit: parseInt(unit.value), harga_seunit: parseFloat(se.value)
            });
        });
        if (!byId('shSiap').value) { siapPicker.altInput.classList.add('bad'); bad = true; }
        if (bad) {
            err.textContent = 'Sila lengkapkan semua maklumat yang bertanda merah.';
            err.style.display = 'block';
            return;
        }

        err.style.display = 'none';
        btn.disabled = true;
        post(base + '/' + shJobId + '/sebut-harga', { items: items, jangka_siap: byId('shSiap').value }).then(function (res) {
            if (res.ok) { window.location.href = window.location.pathname; return; }
            btn.disabled = false;
            const errs = res.json.errors ? Object.values(res.json.errors).flat() : [res.json.message || 'Gagal menghantar sebutharga.'];
            err.innerHTML = errs.map(esc).join('<br>');
            err.style.display = 'block';
        }).catch(function () { btn.disabled = false; err.textContent = 'Ralat rangkaian.'; err.style.display = 'block'; });
    });

    const wrapper = document.querySelector('#bengkelKerjaTable').closest('.p-1');
    if (wrapper && window.ResizeObserver) {
        let raf = null;
        new ResizeObserver(function () {
            cancelAnimationFrame(raf);
            raf = requestAnimationFrame(function () { table.columns.adjust(); });
        }).observe(wrapper);
    }
});
</script>
@endpush
@endsection
