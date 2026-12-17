@extends('layouts.app')

@section('content')
@php
    // Names of the kategori selenggara a Job Controller picked (stored as comma-separated IDs).
    $jcKategoriNameMap = [];
    foreach (($kategoriSelenggara ?? []) as $kat) {
        $jcKategoriNameMap[(string) ($kat->ID ?? $kat->id)] = $kat->KATEGORI_NAME ?? $kat->kategori_name;
    }

    $jcKategoriText = function ($row) use ($jcKategoriNameMap) {
        $ids = array_filter(array_map('trim', explode(',', (string) ($row->JC_KATEGORI_IDS ?? $row->jc_kategori_ids ?? ''))));

        return implode(' / ', array_map(fn ($id) => $jcKategoriNameMap[$id] ?? ('#' . $id), $ids));
    };
@endphp
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<div class="container-fluid">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-3xl font-bold text-gray-900">{{ $title }}</h3>
            <p class="mt-1 text-sm text-gray-500">
                Senarai rekod permohonan penyelenggaraan kenderaan.
            </p>
        </div>
        
        @if($canApplyPenyelenggaraan)
        <a href="{{ route('penyelenggaraan-add') }}"
           class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-5 py-3 text-sm font-medium text-white hover:bg-brand-600">
            + Permohonan Penyelenggaraan
        </a>
        @endif
    </div>

    <x-common.component-card title="Senarai Penyelenggaraan">
        @php
            $statusMalay = [
                'PENDING' => 'MENUNGGU',
                'IN PROGRESS' => 'DALAM PROSES',
                'IN_PROGRESS' => 'DALAM PROSES',
                'COMPLETED' => 'SELESAI',
                'COMPLETE' => 'SELESAI',
                'CANCELLED' => 'BATAL',
                'CANCELED' => 'BATAL',
            ];
            $tabCounts = ['PENDING' => 0, 'PENGESAHAN' => 0, 'PROGRESS' => 0];
            // Sub-tab counts: status bucket x repair type (DALAM = pembaikan dalaman, LUAR = bengkel panel luar).
            $modeCounts = [
                'PROGRESS' => ['DALAM' => 0, 'LUAR' => 0],
                'COMPLETED' => ['DALAM' => 0, 'LUAR' => 0],
                'CANCELLED' => ['DALAM' => 0, 'LUAR' => 0],
            ];

            foreach ($penyelenggaraan as $countRow) {
                $countDeleted = strtoupper(trim($countRow->STATUS_DATA ?? $countRow->status_data ?? 'ACTIVE')) === 'DELETE';
                $countStatus = $countDeleted
                    ? 'BATAL'
                    : strtoupper(trim($countRow->STATUS ?? $countRow->status ?? 'PENDING'));

                $countMode = (strtoupper(trim($countRow->REPAIR_MODE ?? $countRow->repair_mode ?? '')) === 'BENGKEL_PANEL'
                    || strtoupper(trim($countRow->BREAKDOWN_RESULT ?? $countRow->breakdown_result ?? '')) === 'BENGKEL_PANEL')
                    ? 'LUAR' : 'DALAM';

                if (!$countDeleted) {
                    if ($countStatus === 'PENDING') {
                        $tabCounts['PENDING']++;
                    } elseif (in_array($countStatus, ['PENGESAHAN', 'PENGESAHAN JURUTERA'], true)) {
                        $tabCounts['PENGESAHAN']++;
                    } elseif (in_array($countStatus, ['IN PROGRESS', 'IN_PROGRESS', 'DALAM PROSES'])) {
                        $tabCounts['PROGRESS']++;
                    }
                }

                $bucket = match (true) {
                    in_array($countStatus, ['IN PROGRESS', 'IN_PROGRESS', 'DALAM PROSES'], true) => 'PROGRESS',
                    in_array($countStatus, ['COMPLETED', 'COMPLETE', 'SELESAI'], true) => 'COMPLETED',
                    in_array($countStatus, ['CANCELLED', 'CANCELED', 'BATAL'], true) => 'CANCELLED',
                    default => null,
                };

                if ($bucket) {
                    $modeCounts[$bucket][$countMode]++;
                }
            }
        @endphp

        <div class="penyelenggaraan-tabs">
            @if(!($storOnly ?? false))
            <button type="button" class="tab-btn active" data-status-tab="PENDING">Menunggu @if($tabCounts['PENDING'] > 0)<span class="tab-count">{{ $tabCounts['PENDING'] }}</span>@endif</button>
            <button type="button" class="tab-btn" data-status-tab="PENGESAHAN">Pengesahan @if($tabCounts['PENGESAHAN'] > 0)<span class="tab-count">{{ $tabCounts['PENGESAHAN'] }}</span>@endif</button>
            @endif
            <button type="button" class="tab-btn {{ ($storOnly ?? false) ? 'active' : '' }}" data-status-tab="PROGRESS">Dalam Proses @if($tabCounts['PROGRESS'] > 0)<span class="tab-count">{{ $tabCounts['PROGRESS'] }}</span>@endif</button>
            <button type="button" class="tab-btn" data-status-tab="COMPLETED">Selesai</button>
            <button type="button" class="tab-btn" data-status-tab="CANCELLED">Batal</button>
        </div>

        {{-- Dalam Proses / Selesai / Batal are split by repair type. --}}
        <div class="penyelenggaraan-subtabs" id="penyelenggaraanSubtabs" hidden>
            <button type="button" class="subtab-btn active" data-mode-tab="DALAM">Pembaikan Dalaman <span class="subtab-count" data-mode-count="DALAM">0</span></button>
            <button type="button" class="subtab-btn" data-mode-tab="LUAR">Bengkel Panel Luar <span class="subtab-count" data-mode-count="LUAR">0</span></button>
        </div>

        <div class="p-1 overflow-x-auto">
            <table id="penyelenggaraanTable" class="user-table penyelenggaraan-table">
                <thead>
                    <tr>
                        <th>Bil</th>
                        <th>No Plat</th>
                        <th>PIC</th>
                        <th>No Arahan Kerja</th>
                        <th>Model Kenderaan</th>
                        <th>Jenis Kenderaan</th>
                        <th>Odometer</th>
                        <th>Kategori</th>
                        <th>Mekanik/Kumpulan</th>
                        <th>Remark</th>
                        <th>Status</th>
                        <th>Alat Ganti</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($penyelenggaraan as $i => $row)
                        @php
                            $id = $row->ID ?? $row->id ?? null;

                            $pic = $row->PIC ?? $row->pic ?? '-';
                            $picNoStaff = $row->PIC_NOSTAFF ?? $row->pic_nostaff ?? null;

                            $noPlat = $row->NO_PLAT ?? $row->no_plat ?? '-';
                            $noArahanKerja = $row->NO_ARAHAN_KERJA ?? $row->no_arahan_kerja ?? '-';

                            $buatan = $row->BUATAN ?? $row->buatan ?? '';
                            $model = $row->MODEL ?? $row->model ?? '-';
                            $modelKenderaan = trim($buatan . ' ' . $model);

                            $jenisKenderaan = $row->JENIS_KENDERAAN ?? $row->jenis_kenderaan ?? '-';
                            $odometer = $row->ODOMETER ?? $row->odometer ?? null;
                            $kategori = $row->KATEGORI_PENYELENGGARAAN_NAMA ?? $row->kategori_penyelenggaraan_nama ?? '-';
                            $remark = $row->REPAIR_REMARK ?? $row->repair_remark ?? '-';

                            $assignmentType = strtoupper(trim($row->ASSIGNMENT_TYPE ?? $row->assignment_type ?? ''));
                            $assignedGroupId = $row->ASSIGNED_GROUP_ID ?? $row->assigned_group_id ?? null;
                            $assignedGroupName = $row->ASSIGNED_GROUP_NAME ?? $row->assigned_group_name ?? null;
                            $assignedUserId = $row->ASSIGNED_USER_ID ?? $row->assigned_user_id ?? null;
                            $assignedMekanikName = $row->ASSIGNED_MEKANIK_NAME ?? $row->assigned_mekanik_name ?? null;
                            $assignedMekanikNoStaff = $row->ASSIGNED_MEKANIK_NOSTAFF ?? $row->assigned_mekanik_nostaff ?? null;

                            $assignedDisplay = match($assignmentType) {
                                'GROUP' => $assignedGroupName ?: '-',
                                'INDIVIDUAL' => $assignedMekanikName
                                    ? trim(($assignedMekanikNoStaff ? $assignedMekanikNoStaff . ' - ' : '') . $assignedMekanikName)
                                    : '-',
                                default => '-',
                            };

                            $statusData = strtoupper(trim($row->STATUS_DATA ?? $row->status_data ?? 'ACTIVE'));
                            $isDeletedRow = $statusData === 'DELETE';

                            $status = $isDeletedRow
                                ? 'BATAL'
                                : strtoupper(trim($row->STATUS ?? $row->status ?? 'PENDING'));

                            $statusClass = match($status) {
                                'PENDING' => 'status-pending',
                                'PENGESAHAN', 'PENGESAHAN JURUTERA' => 'status-pengesahan',
                                'IN PROGRESS', 'IN_PROGRESS', 'DALAM PROSES' => 'status-progress',
                                'COMPLETED', 'COMPLETE', 'SELESAI' => 'status-completed',
                                'CANCELLED', 'CANCELED', 'BATAL' => 'status-cancelled',
                                default => 'status-default',
                            };

                            // Job Controller -> PJ -> Pegawai Jurutera flow (Kimpalan, Aircond, Pembaikan Berat/Ringan, Servis).
                            $kategoriNorm = strtoupper(trim(str_replace('_', ' ', $kategori)));
                            $isFlow = in_array($kategoriNorm, $flowKategori ?? [], true);
                            $isJcForRow = $isFlow && in_array($kategoriNorm, $jcKategori ?? [], true);
                            $repairMode = strtoupper(trim($row->REPAIR_MODE ?? $row->repair_mode ?? ''));
                            $rowMode = ($repairMode === 'BENGKEL_PANEL' || strtoupper(trim($row->BREAKDOWN_RESULT ?? $row->breakdown_result ?? '')) === 'BENGKEL_PANEL') ? 'LUAR' : 'DALAM';
                            $noArahanKerja = $row->NO_ARAHAN_KERJA ?? $row->no_arahan_kerja ?? null;
                            // Pegawai PUSKEB accepts first; the Job Controller then assesses in Pengesahan.
                            $canJcRow = !$isDeletedRow && $isJcForRow
                                && $status === 'PENGESAHAN' && $repairMode === '';
                            $canPjRow = !$isDeletedRow && $status === 'PENGESAHAN' && $repairMode !== '' && $isFlow && ($canApprovePj ?? false);
                            $canJuteraRow = !$isDeletedRow && $status === 'PENGESAHAN JURUTERA' && $isFlow && ($canApproveJurutera ?? false);

                            $createdBy = $row->CREATED_BY ?? $row->created_by ?? null;
                            $isOwnRow = $createdBy && $createdBy === session('nostaff');
                            $canManageRow = !$isDeletedRow
                                && ($isSuperAdmin || $isOwnRow);
                            $canEditRow = $canManageRow && $status === 'PENDING';
                            $canDeleteRow = $canManageRow && !in_array($status, ['COMPLETED', 'COMPLETE', 'SELESAI', 'CANCELLED', 'CANCELED']);
                            $canConfirmRow = !$isDeletedRow && $status === 'PENGESAHAN' && $canConfirmPenyelenggaraan && !$isFlow;

                            $isLeaderOfAssignedGroup = $assignmentType === 'GROUP'
                                && $assignedGroupId
                                && in_array($assignedGroupId, $leaderGroupIds ?? []);

                            $isAssignedIndividualSelf = $assignmentType === 'INDIVIDUAL'
                                && $assignedUserId
                                && (string) $assignedUserId === (string) ($currentUserId ?? '');

                            $canMarkDoneRow = !$isDeletedRow
                                && $status === 'IN PROGRESS'
                                && ($isSuperAdmin || $isLeaderOfAssignedGroup || $isAssignedIndividualSelf
                                    || ($isJcForRow && ($repairMode === 'BENGKEL_PANEL' || $assignmentType === '')));

                            // Alat ganti request (mekanik leader <-> Pegawai Stor).
                            $alatReq = $alatRequestMap[$id] ?? null;
                            $alatOpen = $alatReq && in_array($alatReq['status'], ['DIMINTA', 'DITERIMA', 'SEDIA'], true);
                            $canAlatRow = !$isDeletedRow
                                && $status === 'IN PROGRESS'
                                && $rowMode !== 'LUAR' // bengkel panel luar does not use alat ganti
                                && ($isSuperAdmin || $isLeaderOfAssignedGroup || $isAssignedIndividualSelf);
                            // Arahan Kerja PDF: bengkel panel luar, dalam proses, after the Pegawai Jurutera's kelulusan.
                            $canArahanPdfRow = !$isDeletedRow && $rowMode === 'LUAR' && in_array($status, ['IN PROGRESS','COMPLETED','COMPLETE','SELESAI'], true) && !empty($noArahanKerja);
                            // Kerja selesai only after any alat ganti request is confirmed memuaskan.
                            $canMarkDoneRow = $canMarkDoneRow && !$alatOpen;
                            $alatLabel = match($alatReq['status'] ?? null) {
                                'DIMINTA' => ($alatReq['round'] ?? 1) > 1 ? 'Alat ganti: dikembalikan ke Stor' : 'Alat ganti: menunggu Stor',
                                'DITERIMA' => 'Alat ganti: Stor sedang sediakan',
                                'SEDIA' => 'Alat ganti: sedia, sila sahkan',
                                default => null,
                            };
                        @endphp

                        <tr data-mode="{{ $rowMode }}">
                            <td class="text-center">{{ $i + 1 }}</td>

                            <td class="font-semibold">
                                {{ $noPlat }}
                            </td>

                            <td class="cell-text">
                                <div class="font-semibold">
                                    {{ $pic }}
                                </div>
                            
                                @if($picNoStaff)
                                    <div class="text-xs text-gray-500">
                                        {{ $picNoStaff }}
                                    </div>
                                @endif
                            </td>

                            <td class="font-semibold">
                                {{ $noArahanKerja }}
                            </td>

                            <td class="cell-text">
                                {{ $modelKenderaan ?: '-' }}
                            </td>

                            <td class="cell-text">
                                {{ $jenisKenderaan }}
                            </td>

                            <td class="text-right">
                                {{ $odometer !== null ? number_format((float) $odometer, 0) . ' KM' : '-' }}
                            </td>

                            <td>
                                <span class="category-badge">
                                    {{ str_replace('_', ' ', $kategori) }}
                                </span>
                            </td>

                            <td class="cell-text">
                                @if($assignedDisplay !== '-')
                                    <button type="button"
                                            class="mekanik-link"
                                            onclick="openPenyelenggaraanModal('mekanik-modal-{{ $id }}')">
                                        {{ $assignedDisplay }}
                                    </button>
                                @else
                                    {{ $assignedDisplay }}
                                @endif
                            </td>

                            <td class="cell-text">
                                {{ \Illuminate\Support\Str::limit($remark, 80) }}
                            </td>

                            @php
                                // Which approval a flow job is waiting for: 0 = Job Controller, 1 = Penolong Jurutera, 2 = Pegawai Jurutera.
                                $approvalStep = null;
                                $statusLabel = $statusMalay[$status] ?? $status;

                                if ($isFlow && !$isDeletedRow) {
                                    if ($status === 'PENGESAHAN') {
                                        $approvalStep = $repairMode === '' ? 0 : 1;
                                    } elseif ($status === 'PENGESAHAN JURUTERA') {
                                        $approvalStep = 2;
                                    }

                                    if (str_starts_with($status, 'PENGESAHAN')) {
                                        $statusLabel = 'PENGESAHAN (' . ['JC', 'PENOLONG JURUTERA', 'PEGAWAI JURUTERA'][$approvalStep] . ')';
                                    }
                                }

                                // What the earlier approvers did, shown in the approve / deny dialog.
                                $fmtApproval = function ($date) {
                                    try {
                                        return $date ? \Carbon\Carbon::parse($date)->format('d/m/Y H:i') : '';
                                    } catch (\Throwable $e) {
                                        return '';
                                    }
                                };

                                $decisionInfo = [
                                    'kategori' => str_replace('_', ' ', $kategori),
                                    'masalah' => $remark,
                                    'mode' => $repairMode === 'INTERNAL' ? 'Pembaikan Dalaman' : ($repairMode === 'BENGKEL_PANEL' ? 'Bengkel Panel' : ''),
                                    'panel' => $row->BENGKEL_PANEL_NAMA ?? $row->bengkel_panel_nama ?? '',
                                    'jcRemark' => $row->JC_REMARK ?? $row->jc_remark ?? '',
                                    'jcKategori' => $jcKategoriText($row),
                                    'jcKategoriRemark' => $row->JC_KATEGORI_REMARK ?? $row->jc_kategori_remark ?? '',
                                    'jcTempoh' => ($row->JC_TEMPOH_HARI ?? $row->jc_tempoh_hari ?? null) ? 'Tidak melebihi ' . ($row->JC_TEMPOH_HARI ?? $row->jc_tempoh_hari) . ' hari' : '',
                                    'jcBy' => $row->JC_NAMA ?? $row->jc_nama ?? ($row->JC_BY ?? $row->jc_by ?? ''),
                                    'jcAt' => $fmtApproval($row->JC_AT ?? $row->jc_at ?? null),
                                    'pjBy' => $row->PJ_NAMA ?? $row->pj_nama ?? '',
                                    'pjAt' => $fmtApproval($row->PJ_AT ?? $row->pj_at ?? null),
                                ];

                                // Sebutharga from the bengkel panel luar (approved by Penolong Jurutera only).
                                $shStatusRow = (!$isDeletedRow && $repairMode === 'BENGKEL_PANEL' && ($row->SH_SUBMITTED_AT ?? $row->sh_submitted_at ?? null))
                                    ? strtoupper(trim($row->SH_STATUS ?? $row->sh_status ?? '') ?: 'MENUNGGU')
                                    : '';
                                [$shLabelRow, $shClassRow] = match ($shStatusRow) {
                                    'MENUNGGU' => ['Menunggu Kelulusan', 'sh-row-wait'],
                                    'LULUS' => ['Diluluskan', 'sh-row-ok'],
                                    'DITOLAK' => ['Ditolak', 'sh-row-no'],
                                    default => [null, null],
                                };
                                $canShRow = $shStatusRow === 'MENUNGGU' && $status === 'IN PROGRESS' && ($canApprovePj ?? false);

                                $approvalSteps = ['JC', 'PJ', 'PEG. JURUTERA'];
                                $approvalStepTitles = ['Job Controller', 'Penolong Jurutera', 'Pegawai Jurutera'];
                            @endphp

                            <td class="text-center">
                                <span class="status-badge status-badge-wrap {{ $statusClass }}">
                                    {{ $statusLabel }}
                                </span>

                                @if($approvalStep !== null)
                                    <div class="stage-tracker" title="Menunggu: {{ $approvalStepTitles[$approvalStep] }}">
                                        @foreach($approvalSteps as $stepIndex => $stepName)
                                            <span class="stage-step {{ $stepIndex < $approvalStep ? 'done' : ($stepIndex === $approvalStep ? 'current' : '') }}"
                                                  title="{{ $approvalStepTitles[$stepIndex] }}">
                                                {{ $stepIndex < $approvalStep ? '✓' : '' }} {{ $stepName }}
                                            </span>
                                        @endforeach
                                    </div>
                                    <div class="stage-left">Baki: {{ 3 - $approvalStep }}</div>
                                @endif

                                @if($shLabelRow)
                                    <div class="sh-row-status">
                                        <span class="sh-row-badge {{ $shClassRow }}">Sebutharga: {{ $shLabelRow }}</span>
                                        @if($row->SH_NO ?? $row->sh_no ?? null)
                                            <div class="sh-row-ref">{{ $row->SH_NO ?? $row->sh_no }}</div>
                                        @endif
                                        @if($shStatusRow === 'DITOLAK' && ($row->SH_REMARK ?? $row->sh_remark ?? null))
                                            <div class="sh-row-reason"><strong>Sebab:</strong> {{ $row->SH_REMARK ?? $row->sh_remark }}</div>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td class="cell-text">
                                @php
                                    $colItems = $alatReq['all_items'] ?? [];
                                    $colStatus = match($alatReq['status'] ?? null) {
                                        'DIMINTA' => ($alatReq['round'] ?? 1) > 1 ? ['Dikembalikan ke Stor', 'alat-st-wait'] : ['Menunggu Stor', 'alat-st-wait'],
                                        'DITERIMA' => ['Diterima Stor', 'alat-st-recv'],
                                        'SEDIA' => ['Sedia - menunggu pengesahan', 'alat-st-ready'],
                                        'SELESAI' => ['Disahkan memuaskan', 'alat-st-done'],
                                        default => null,
                                    };
                                @endphp

                                @if(count($colItems))
                                    <ul class="alat-col-list">
                                        @foreach($colItems as $ci)
                                            <li>{{ $ci['name'] }} &times; {{ $ci['qty'] }}</li>
                                        @endforeach
                                    </ul>
                                    @if($colStatus)
                                        <span class="alat-col-badge {{ $colStatus[1] }}">{{ $colStatus[0] }}</span>
                                    @endif

                                    @if(!empty($alatReq['remark_satisfy']) && ($alatReq['status'] ?? '') !== 'SELESAI')
                                        <div class="alat-reject-reason">
                                            <strong>Sebab ditolak:</strong> {{ $alatReq['remark_satisfy'] }}
                                        </div>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>

                            <td class="text-center">
                                <div class="action-btn-group">
                                    <button type="button"
                                            class="action-btn info-btn"
                                            title="Maklumat"
                                            onclick="openPenyelenggaraanModal('penyelenggaraan-modal-{{ $id }}')">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                            <path d="M12 17V11M12 7H12.01M21 12A9 9 0 1 1 3 12A9 9 0 0 1 21 12Z"
                                                  stroke="currentColor"
                                                  stroke-width="1.8"
                                                  stroke-linecap="round"
                                                  stroke-linejoin="round" />
                                        </svg>
                                    </button>

                                    @if($canJcRow)
                                        <button type="button"
                                                class="action-btn jc-btn"
                                                title="Nilai Masalah"
                                                onclick="openJcModal({{ $id }}, @js($noPlat), @js($noArahanKerja), @js($kategori), @js($remark))">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2M9 5h6M9 12h6M9 16h4"
                                                      stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </button>
                                    @endif

                                    @if($canPjRow || $canJuteraRow)
                                        <button type="button"
                                                class="action-btn sahkan-btn"
                                                title="{{ $canPjRow ? 'Lulus / Tolak (Penolong Jurutera)' : 'Lulus / Tolak Arahan Kerja (Pegawai Jurutera)' }}"
                                                onclick="decidePenyelenggaraan({{ $id }}, '{{ $canPjRow ? 'pj' : 'jurutera' }}', @js($noPlat), @js($noArahanKerja), @js($decisionInfo))">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <path d="M5 12L10 17L19 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </button>
                                    @endif

                                    @if($canShRow)
                                        <button type="button"
                                                class="action-btn sahkan-btn"
                                                title="Semak &amp; Lulus Sebutharga (Penolong Jurutera)"
                                                onclick="decideSebutHarga({{ $id }}, @js($noPlat), @js($noArahanKerja))">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2M9 5h6M9 14l2 2 4-4"
                                                      stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </button>
                                    @endif

                                    @if($canAcceptPenyelenggaraan && $status === 'PENDING' && !$isDeletedRow)
                                        <form method="POST" action="{{ route('penyelenggaraan-accept', $id) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="action-btn terima-btn"
                                                    title="Terima"
                                                    onclick="return confirmFormSubmit(this, 'Terima Permohonan', 'Adakah anda pasti mahu terima permohonan penyelenggaraan ini?', 'Ya, Terima')">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                    <path d="M5 12L10 17L19 8"
                                                          stroke="currentColor"
                                                          stroke-width="1.8"
                                                          stroke-linecap="round"
                                                          stroke-linejoin="round" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif

                                    @if($canConfirmRow)
                                        <form method="POST" action="{{ route('penyelenggaraan-confirm', $id) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="action-btn sahkan-btn"
                                                    title="Sahkan"
                                                    onclick="return confirmFormSubmit(this, 'Sahkan Permohonan', 'Adakah anda pasti mahu sahkan permohonan penyelenggaraan ini?', 'Ya, Sahkan')">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                    <path d="M5 12L10 17L19 8"
                                                          stroke="currentColor"
                                                          stroke-width="1.8"
                                                          stroke-linecap="round"
                                                          stroke-linejoin="round" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif

                                    {{-- Pegawai Stor: mark the alat ganti ready (notifies the mekanik leader). --}}
                                    @if(($isStorUser ?? false) && !$isDeletedRow && $alatReq && in_array($alatReq['status'], ['DIMINTA', 'DITERIMA'], true))
                                        <form method="POST" action="{{ route('penyelenggaraan-alat-request-ready', $alatReq['id']) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="action-btn stor-sedia-btn"
                                                    title="Tandakan Alat Ganti Sedia"
                                                    onclick="return confirmFormSubmit(this, 'Alat Ganti Sedia', 'Tandakan alat ganti sedia? Ketua mekanik akan dimaklumkan.', 'Ya, Sedia')">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                    <path d="M21 8L12 3L3 8M21 8V16L12 21M21 8L12 13M12 21L3 16V8M12 21V13M3 8L12 13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                                    <path d="M8 12.5L10.5 15L16 9.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif

                                    @if($canArahanPdfRow)
                                        <a href="{{ route('penyelenggaraan-arahan-kerja', $id) }}"
                                           target="_blank" rel="noopener"
                                           class="action-btn info-btn"
                                           title="Arahan Kerja (PDF)">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5ZM14 3v5h5M9 13h6M9 17h6"
                                                      stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </a>
                                    @endif

                                    @if($canAlatRow)
                                        <button type="button"
                                                class="action-btn alat-btn"
                                                title="Alat Ganti"
                                                onclick="openAlatGanti({{ $id }}, @js($alatReq))">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <path d="M21 8L12 3L3 8M21 8V16L12 21M21 8L12 13M12 21L3 16V8M12 21V13M3 8L12 13"
                                                      stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </button>
                                    @endif

                                    @if($canMarkDoneRow)
                                        <form id="mark-done-form-{{ $id }}" method="POST" action="{{ route('penyelenggaraan-mark-done', $id) }}">
                                            @csrf
                                            <input type="hidden" name="remark_done" id="mark-done-remark-{{ $id }}">
                                            <input type="hidden" name="breakdown_result" id="mark-done-result-{{ $id }}">
                                            <input type="hidden" name="towing" id="mark-done-towing-{{ $id }}">
                                        </form>
                                        <button type="button"
                                                class="action-btn selesai-btn"
                                                title="Tandakan Selesai"
                                                onclick="markPenyelenggaraanDone({{ $id }}, {{ strtoupper(trim($kategori)) === 'BREAKDOWN' ? 'true' : 'false' }}, @js($noPlat), @js($noArahanKerja), @js($kategori))">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <path d="M5 12L10 17L19 8"
                                                      stroke="currentColor"
                                                      stroke-width="2.2"
                                                      stroke-linecap="round"
                                                      stroke-linejoin="round" />
                                            </svg>
                                        </button>
                                    @endif

                                    @if($canEditRow)
                                        <a href="{{ route('penyelenggaraan-edit', $id) }}"
                                           class="action-btn edit-btn"
                                           title="Edit">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <path d="M13.93 6.93L17.07 10.07M4 20H7.14L16.3 10.84C16.69 10.45 16.69 9.82 16.3 9.43L14.57 7.7C14.18 7.31 13.55 7.31 13.16 7.7L4 16.86V20Z"
                                                      stroke="currentColor"
                                                      stroke-width="1.8"
                                                      stroke-linecap="round"
                                                      stroke-linejoin="round" />
                                            </svg>
                                        </a>
                                    @endif

                                    @if($canDeleteRow)
                                        <form method="POST" action="{{ route('penyelenggaraan-delete', $id) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="action-btn delete-btn"
                                                    title="Delete"
                                                    onclick="return confirmFormSubmit(this, 'Padam Permohonan', 'Adakah anda pasti mahu padam permohonan penyelenggaraan ini?', 'Ya, Padam', true)">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                    <path d="M10 11V17M14 11V17M5 7H19M17 7L16.47 19.13C16.43 20.03 15.69 20.75 14.79 20.75H9.21C8.31 20.75 7.57 20.03 7.53 19.13L7 7M9 7V4.75C9 4.34 9.34 4 9.75 4H14.25C14.66 4 15 4.34 15 4.75V7"
                                                          stroke="currentColor"
                                                          stroke-width="1.8"
                                                          stroke-linecap="round"
                                                          stroke-linejoin="round" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-common.component-card>

    @foreach($penyelenggaraan as $row)
        @php
            $id = $row->ID ?? $row->id ?? null;

            $pic = $row->PIC ?? $row->pic ?? '-';
            $picNoStaff = $row->PIC_NOSTAFF ?? $row->pic_nostaff ?? null;

            $driverName = $row->DRIVER_NAME ?? $row->driver_name ?? '-';
            $driverNoStaff = $row->DRIVER_NOSTAFF ?? $row->driver_nostaff ?? null;
            $driverPhoneNum = $row->DRIVER_PHONE_NUM ?? $row->driver_phone_num ?? '-';

            $noPlat = $row->NO_PLAT ?? $row->no_plat ?? '-';
            $noArahanKerja = $row->NO_ARAHAN_KERJA ?? $row->no_arahan_kerja ?? '-';

            $lokasiPenempatan = $row->LOKASI_PENEMPATAN ?? $row->lokasi_penempatan ?? '-';
            $buatan = $row->BUATAN ?? $row->buatan ?? '';
            $model = $row->MODEL ?? $row->model ?? '-';
            $modelKenderaan = trim($buatan . ' ' . $model);

            $jenisKenderaan = $row->JENIS_KENDERAAN ?? $row->jenis_kenderaan ?? '-';
            $odometer = $row->ODOMETER ?? $row->odometer ?? null;

            $jkjgName = $row->JKJG_NAME ?? $row->jkjg_name ?? '-';
            $jkjgNoStaff = $row->JKJG_NOSTAFF ?? $row->jkjg_nostaff ?? null;

            $kategori = $row->KATEGORI_PENYELENGGARAAN_NAMA ?? $row->kategori_penyelenggaraan_nama ?? '-';
            $repairCategory = strtoupper(trim($kategori));

            $assignmentType = strtoupper(trim($row->ASSIGNMENT_TYPE ?? $row->assignment_type ?? ''));
            $assignedGroupId = $row->ASSIGNED_GROUP_ID ?? $row->assigned_group_id ?? null;
            $assignedGroupName = $row->ASSIGNED_GROUP_NAME ?? $row->assigned_group_name ?? null;
            $assignedMekanikName = $row->ASSIGNED_MEKANIK_NAME ?? $row->assigned_mekanik_name ?? null;
            $assignedMekanikNoStaff = $row->ASSIGNED_MEKANIK_NOSTAFF ?? $row->assigned_mekanik_nostaff ?? null;
            $assignedMekanikJabatan = $row->ASSIGNED_MEKANIK_JABATAN ?? $row->assigned_mekanik_jabatan ?? null;

            $assignedDisplay = match($assignmentType) {
                'GROUP' => $assignedGroupName ?: '-',
                'INDIVIDUAL' => $assignedMekanikName
                    ? trim(($assignedMekanikNoStaff ? $assignedMekanikNoStaff . ' - ' : '') . $assignedMekanikName)
                    : '-',
                default => '-',
            };

            $assignedGroupMembers = $assignmentType === 'GROUP' && $assignedGroupId
                ? $groupMembersMap->get($assignedGroupId, collect())
                : collect();

            $remark = $row->REPAIR_REMARK ?? $row->repair_remark ?? '-';
            $remarkDone = $row->REMARK_DONE ?? $row->remark_done ?? null;
            $completedAt = $row->COMPLETED_AT ?? $row->completed_at ?? null;

            $statusData = strtoupper(trim($row->STATUS_DATA ?? $row->status_data ?? 'ACTIVE'));
            $status = $statusData === 'DELETE'
                ? 'BATAL'
                : strtoupper(trim($row->STATUS ?? $row->status ?? 'PENDING'));

            $locationLatitude = $row->LOCATION_LATITUDE ?? $row->location_latitude ?? null;
            $locationLongitude = $row->LOCATION_LONGITUDE ?? $row->location_longitude ?? null;

            $locationCoordinate = (
                $locationLatitude !== null && $locationLatitude !== '' &&
                $locationLongitude !== null && $locationLongitude !== ''
            )
                ? '(' . $locationLatitude . ', ' . $locationLongitude . ')'
                : '-';

            $locationName = $row->LOCATION_NAME ?? $row->location_name ?? '-';
            $createdAt = $row->CREATED_AT ?? $row->created_at ?? null;
            $pengesahanAt = $row->PENGESAHAN_AT ?? $row->pengesahan_at ?? null;

            $hasBreakdownLocation = (
                $repairCategory === 'BREAKDOWN' &&
                $locationLatitude !== null && $locationLatitude !== '' &&
                $locationLongitude !== null && $locationLongitude !== ''
            );

            $formatDate = function ($date) {
                if (!$date) return '-';

                try {
                    return \Carbon\Carbon::parse($date)->format('d/m/Y H:i');
                } catch (\Exception $e) {
                    return '-';
                }
            };
        @endphp

        <div id="penyelenggaraan-modal-{{ $id }}" class="penyelenggaraan-modal hidden">
            <div class="penyelenggaraan-modal-overlay" onclick="closePenyelenggaraanModal('penyelenggaraan-modal-{{ $id }}')"></div>

            <div class="penyelenggaraan-modal-card">
                <div class="flex items-center justify-between border-b border-gray-200 pb-4 mb-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">
                            Maklumat Penyelenggaraan
                        </h3>
                        <p class="text-sm text-gray-500">
                            {{ $noPlat }} / {{ $noArahanKerja }}
                        </p>
                    </div>

                    <button type="button"
                            class="modal-close-btn"
                            onclick="closePenyelenggaraanModal('penyelenggaraan-modal-{{ $id }}')">
                        ×
                    </button>
                </div>

                @php
                    $dRepairMode = strtoupper(trim($row->REPAIR_MODE ?? $row->repair_mode ?? ''));
                    $dPanel = $row->BENGKEL_PANEL_NAMA ?? $row->bengkel_panel_nama ?? null;
                    $dJcRemark = $row->JC_REMARK ?? $row->jc_remark ?? null;
                    $dArahan = $row->NO_ARAHAN_KERJA ?? $row->no_arahan_kerja ?? null;
                    $dRejectRemark = $row->REMARK_REJECT ?? $row->remark_reject ?? null;
                    $dRejectStage = strtoupper(trim($row->REJECTED_STAGE ?? $row->rejected_stage ?? ''));
                    $breakdownResult = strtoupper(trim($row->BREAKDOWN_RESULT ?? $row->breakdown_result ?? ''));
                    $towingValue = strtoupper(trim($row->TOWING ?? $row->towing ?? ''));
                    $breakdownResultLabel = [
                        'PEMBAIKAN_TERUS' => 'Pembaikan Terus',
                        'PUSKEB' => 'PUSKEB',
                        'BENGKEL_PANEL' => 'Bengkel Panel',
                    ][$breakdownResult] ?? null;
                @endphp

                <div class="detail-grid">
                    {{-- MAKLUMAT KENDERAAN --}}
                    <h4 class="detail-section">Maklumat Kenderaan</h4>

                    <div>
                        <span>No Plat</span>
                        <strong>{{ $noPlat }}</strong>
                    </div>

                    <div>
                        <span>Model Kenderaan</span>
                        <strong>{{ $modelKenderaan ?: '-' }}</strong>
                    </div>

                    <div>
                        <span>Jenis Kenderaan</span>
                        <strong>{{ $jenisKenderaan }}</strong>
                    </div>

                    <div>
                        <span>Lokasi Penempatan</span>
                        <strong>{{ $lokasiPenempatan ?: '-' }}</strong>
                    </div>

                    <div>
                        <span>Odometer</span>
                        <strong>{{ $odometer !== null ? number_format((float) $odometer, 0) . ' KM' : '-' }}</strong>
                    </div>

                    {{-- MAKLUMAT KERJA --}}
                    <h4 class="detail-section">Maklumat Kerja</h4>

                    <div>
                        <span>No Arahan Kerja</span>
                        <strong>{{ $dArahan ?: '-' }}</strong>
                    </div>


                    <div>
                        <span>Kategori</span>
                        <strong>{{ str_replace('_', ' ', $kategori) }}</strong>
                    </div>

                    <div>
                        <span>Status</span>
                        <strong>{{ $statusMalay[$status] ?? $status }}</strong>
                    </div>

                    @if($dRepairMode)
                        <div>
                            <span>Jenis Pembaikan</span>
                            <strong>{{ $dRepairMode === 'INTERNAL' ? 'Pembaikan Dalaman' : 'Bengkel Panel' . ($dPanel ? ' - ' . $dPanel : '') }}</strong>
                        </div>
                    @endif

                    @if($breakdownResultLabel)
                        <div>
                            <span>Keputusan Breakdown</span>
                            <strong>{{ $breakdownResultLabel }}</strong>
                        </div>
                    @endif

                    @if($towingValue !== '')
                        <div>
                            <span>Towing</span>
                            <strong>{{ $towingValue === 'Y' ? 'Ya' : 'Tidak' }}</strong>
                        </div>
                    @endif

                    {{-- PIHAK TERLIBAT (SIAPA) --}}
                    <h4 class="detail-section">Pihak Terlibat</h4>

                    <div>
                        <span>Nama Pemandu</span>
                        <strong>{{ $driverNoStaff }} - {{ $driverName }}</strong>
                    </div>

                    <div>
                        <span>No Telefon Pemandu</span>
                        <strong>{{ $driverPhoneNum ?: '-' }}</strong>
                    </div>

                    <div>
                        <span>PIC</span>
                        <strong>{{ $picNoStaff }} - {{ $pic }}</strong>
                    </div>

                    <div>
                        <span>JKJG</span>
                        <strong>{{ $jkjgNoStaff }} - {{ $jkjgName }}</strong>
                    </div>

                    <div>
                        <span>Mekanik/Kumpulan Ditugaskan</span>
                        <strong>{{ $assignedDisplay }}</strong>
                    </div>

                    {{-- TARIKH --}}
                    <h4 class="detail-section">Tarikh</h4>

                    <div>
                        <span>Tarikh Daftar</span>
                        <strong>{{ $formatDate($createdAt) }}</strong>
                    </div>

                    <div>
                        <span>Tarikh Pengesahan</span>
                        <strong>{{ $pengesahanAt ? $formatDate($pengesahanAt) : '-' }}</strong>
                    </div>

                    <div>
                        <span>Tarikh Selesai</span>
                        <strong>{{ $completedAt ? $formatDate($completedAt) : '-' }}</strong>
                    </div>

                    {{-- LOKASI --}}
                    <h4 class="detail-section">Lokasi Breakdown</h4>

                    <div>
                        <span>Koordinat Lokasi</span>
                        <strong>{{ $locationCoordinate ?: '-' }}</strong>
                    </div>

                    <div>
                        <span>Nama Lokasi</span>
                        <strong>{{ $locationName ?: '-' }}</strong>
                    </div>

                    @if($hasBreakdownLocation)
                        <div class="detail-full">
                            <span>Peta Lokasi Breakdown</span>

                            <div
                                id="breakdown-map-{{ $id }}"
                                class="breakdown-modal-map"
                                data-lat="{{ $locationLatitude }}"
                                data-lng="{{ $locationLongitude }}"
                                data-title="{{ $locationName ?: 'Lokasi Breakdown' }}">
                            </div>
                        </div>
                    @endif

                    {{-- CATATAN --}}
                    <h4 class="detail-section">Catatan</h4>

                    <div class="detail-full">
                        <span>Catatan / Remark</span>
                        <strong>{{ $remark }}</strong>
                    </div>

                    @if($dJcRemark)
                        <div class="detail-full">
                            <span>Penilaian Job Controller</span>
                            <strong>{{ $dJcRemark }}</strong>
                        </div>
                    @endif

                    @if($jcKategoriText($row))
                        <div>
                            <span>Kategori</span>
                            <strong>{{ $jcKategoriText($row) }}</strong>
                        </div>
                    @endif

                    @if($row->JC_KATEGORI_REMARK ?? $row->jc_kategori_remark ?? null)
                        <div class="detail-full">
                            <span>Catatan Kategori</span>
                            <strong>{{ $row->JC_KATEGORI_REMARK ?? $row->jc_kategori_remark }}</strong>
                        </div>
                    @endif

                    @if($row->JC_TEMPOH_HARI ?? $row->jc_tempoh_hari ?? null)
                        <div>
                            <span>Tempoh Pembaikan</span>
                            <strong>Tidak melebihi {{ $row->JC_TEMPOH_HARI ?? $row->jc_tempoh_hari }} hari</strong>
                        </div>
                    @endif

                    @php $dAlatReject = $alatRequestMap[$id]['remark_satisfy'] ?? null; @endphp
                    @if($dAlatReject && ($alatRequestMap[$id]['status'] ?? '') !== 'SELESAI')
                        <div class="detail-full">
                            <span>Sebab Alat Ganti Ditolak (Ketua Mekanik)</span>
                            <strong>{{ $dAlatReject }}</strong>
                        </div>
                    @endif

                    @if($dRejectRemark)
                        <div class="detail-full">
                            <span>Sebab Ditolak ({{ $dRejectStage === 'JURUTERA' ? 'Pegawai Jurutera' : 'Penolong Jurutera' }})</span>
                            <strong>{{ $dRejectRemark }}</strong>
                        </div>
                    @endif

                    @if($remarkDone)
                        <div class="detail-full">
                            <span>Catatan Selesai</span>
                            <strong>{{ $remarkDone }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div id="mekanik-modal-{{ $id }}" class="penyelenggaraan-modal hidden">
            <div class="penyelenggaraan-modal-overlay" onclick="closePenyelenggaraanModal('mekanik-modal-{{ $id }}')"></div>

            <div class="penyelenggaraan-modal-card mekanik-modal-card">
                <div class="flex items-center justify-between border-b border-gray-200 pb-4 mb-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">
                            @if($assignmentType === 'GROUP')
                                Ahli Kumpulan Mekanik
                            @else
                                Mekanik Ditugaskan
                            @endif
                        </h3>
                        <p class="text-sm text-gray-500">
                            {{ $noPlat }} / {{ $noArahanKerja }}
                        </p>
                    </div>

                    <button type="button"
                            class="modal-close-btn"
                            onclick="closePenyelenggaraanModal('mekanik-modal-{{ $id }}')">
                        ×
                    </button>
                </div>

                @if($assignmentType === 'GROUP')
                    <div class="mb-3">
                        <span class="text-xs font-semibold uppercase text-gray-500">Kumpulan</span>
                        <div class="text-base font-bold text-gray-900">{{ $assignedGroupName ?: '-' }}</div>
                    </div>

                    @if($assignedGroupMembers->isNotEmpty())
                        <div class="mekanik-member-list">
                            @foreach($assignedGroupMembers as $member)
                                @php
                                    $memberName = $member->NAMA ?? $member->nama ?? '-';
                                    $memberNoStaff = $member->NOSTAFF ?? $member->nostaff ?? null;
                                    $memberJabatan = $member->JABATAN ?? $member->jabatan ?? null;
                                    $memberIsLeader = strtoupper(trim($member->IS_LEADER ?? $member->is_leader ?? '')) === 'Y';
                                @endphp

                                <div class="mekanik-member-row">
                                    <div>
                                        <div class="font-semibold text-gray-900">
                                            {{ $memberName }}
                                            @if($memberIsLeader)
                                                <span class="leader-badge">Ketua</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            {{ $memberNoStaff }}{{ $memberJabatan ? ' - ' . $memberJabatan : '' }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-gray-500">Tiada ahli aktif dalam kumpulan ini.</p>
                    @endif
                @elseif($assignmentType === 'INDIVIDUAL')
                    <div class="mekanik-member-list">
                        <div class="mekanik-member-row">
                            <div>
                                <div class="font-semibold text-gray-900">
                                    {{ $assignedMekanikName ?: '-' }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $assignedMekanikNoStaff }}{{ $assignedMekanikJabatan ? ' - ' . $assignedMekanikJabatan : '' }}
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <p class="text-sm text-gray-500">Belum ditugaskan.</p>
                @endif
            </div>
        </div>
    @endforeach
</div>

{{-- Alat ganti request / confirmation forms (Ketua Mekanik) --}}
<form id="alat-request-form" method="POST" class="hidden">
    @csrf
    <input type="hidden" name="items" id="alat-request-items">
    <input type="hidden" name="remark_request" id="alat-request-remark">
</form>
<form id="alat-satisfy-form" method="POST" class="hidden">
    @csrf
    <input type="hidden" name="satisfied" id="alat-satisfy-value">
    <input type="hidden" name="remark_satisfy" id="alat-satisfy-remark">
</form>

{{-- Shared approve / deny form (Penolong Jurutera & Pegawai Jurutera) --}}
<form id="decision-form" method="POST" class="hidden">
    @csrf
    <input type="hidden" name="decision" id="decision-value">
    <input type="hidden" name="remark_reject" id="decision-remark">
</form>

@if(!empty($jcKategori))
    <div id="jc-modal" class="jc-modal hidden">
        <div class="jc-overlay" onclick="closeJcModal()"></div>

        <div class="jc-card">
            <div class="jc-header">
                <div>
                    <h3>Penilaian Job Controller</h3>
                    <p id="jc-job-info"></p>
                </div>
                <button type="button" class="jc-close" onclick="closeJcModal()">&times;</button>
            </div>

            <form id="jc-form" method="POST">
                @csrf

                <div class="jc-problem">
                    <span>Masalah dilaporkan</span>
                    <strong id="jc-problem"></strong>
                </div>

                <div class="jc-field">
                    <label for="jc-remark">Penilaian masalah <em>*</em></label>
                    <textarea id="jc-remark" name="jc_remark" rows="3" placeholder="Nyatakan penilaian anda terhadap masalah kenderaan..."></textarea>
                </div>

                <div class="jc-field">
                    <label>Jenis pembaikan <em>*</em></label>
                    <div class="jc-options">
                        <label class="jc-option">
                            <input type="radio" name="repair_mode" value="INTERNAL">
                            <span class="jc-option-card">
                                <span class="jc-option-title">Pembaikan Dalaman</span>
                                <span class="jc-option-desc">Dibaiki oleh mekanik MBSP</span>
                            </span>
                        </label>
                        <label class="jc-option">
                            <input type="radio" name="repair_mode" value="BENGKEL_PANEL">
                            <span class="jc-option-card">
                                <span class="jc-option-title">Bengkel Panel</span>
                                <span class="jc-option-desc">Dihantar ke bengkel panel</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="jc-field" id="jc-panel-field" style="display:none">
                    <label for="jc-panel-search">Bengkel panel <em>*</em></label>
                    <div class="jc-combo">
                        <input type="text" id="jc-panel-search" placeholder="Cari nama / kod bengkel panel..." autocomplete="off" style="padding-right:34px">
                        <button type="button" id="jc-panel-clear" aria-label="Kosongkan" title="Kosongkan" style="display:none;position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:transparent;font-size:20px;line-height:1;color:#98a2b3;cursor:pointer;padding:2px 6px">&times;</button>
                        <input type="hidden" name="bengkel_panel_id" id="jc-panel-id">
                        <div class="jc-combo-list hidden" id="jc-panel-list"></div>
                    </div>

                    <div class="jc-panel-info" id="jc-panel-info" style="display:none">
                        <div class="jc-panel-info-row">
                            <span>Alamat</span>
                            <strong id="jc-panel-alamat">-</strong>
                        </div>
                        <div class="jc-panel-info-row">
                            <span>No. Telefon</span>
                            <strong id="jc-panel-tel">-</strong>
                        </div>
                    </div>
                </div>

                <div id="jc-panel-extra" style="display:none">
                <div class="jc-field">
                    <label>Kategori <em>*</em></label>
                    <div class="jc-multi" id="jc-kategori-multi">
                        <button type="button" class="jc-multi-btn" id="jc-kategori-btn">
                            <span id="jc-kategori-label" class="jc-multi-placeholder">Pilih kategori...</span>
                            <span class="jc-multi-caret">&#9662;</span>
                        </button>
                        <div class="jc-multi-list hidden" id="jc-kategori-list">
                            @forelse(collect($kategoriSelenggara ?? [])->filter(fn ($k) => strtoupper($k->STATUS_DATA ?? $k->status_data ?? 'ACTIVE') === 'ACTIVE') as $kat)
                                @php
                                    $katId = $kat->ID ?? $kat->id;
                                    $katName = $kat->KATEGORI_NAME ?? $kat->kategori_name;
                                @endphp
                                <label class="jc-multi-item">
                                    <input type="checkbox" name="jc_kategori_ids[]" value="{{ $katId }}" data-name="{{ $katName }}">
                                    <span>{{ $katName }}</span>
                                </label>
                            @empty
                                <div class="jc-multi-empty">Tiada kategori. Sila tambah di Tetapan.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="jc-field">
                    <label for="jc-kategori-remark">Catatan</label>
                    <textarea id="jc-kategori-remark" name="jc_kategori_remark" rows="2" maxlength="1000" placeholder="Catatan berkaitan kategori (jika ada)..."></textarea>
                </div>

                <div class="jc-field">
                    <label for="jc-tempoh">Tempoh pembaikan <em>*</em></label>
                    <div class="jc-tempoh">
                        <span>Tidak melebihi</span>
                        <input type="number" id="jc-tempoh" name="jc_tempoh_hari" min="1" max="9999" step="1" inputmode="numeric" placeholder="0">
                        <span>hari</span>
                    </div>
                </div>
                </div>

                <div class="jc-alat">
                    <button type="button" class="jc-alat-btn" id="jc-alat-toggle">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                            <path d="M12 17V11M12 7H12.01M21 12A9 9 0 1 1 3 12A9 9 0 0 1 21 12Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        Info Alat Ganti
                    </button>

                    <div class="jc-alat-panel hidden" id="jc-alat-panel">
                        <input type="text" id="jc-alat-search" placeholder="Cari alat ganti..." autocomplete="off">
                        <div class="jc-alat-results" id="jc-alat-results"></div>
                    </div>
                </div>

                <div id="jc-error" class="jc-error hidden"></div>

                <div class="jc-footer">
                    <button type="submit" class="jc-btn-submit">Hantar kepada Penolong Jurutera</button>
                </div>
            </form>
        </div>
    </div>
@endif

<style>
    .penyelenggaraan-tabs {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 4px;
        margin: 0 0 16px;
        background: #f8f9fb;
        border: 1px solid #eef1f4;
        border-radius: 12px;
        width: fit-content;
    }

    .penyelenggaraan-tabs .tab-btn {
        border: none;
        background: transparent;
        color: #667085;
        font-size: 13px;
        font-weight: 600;
        padding: 9px 18px;
        border-radius: 9px;
        cursor: pointer;
        transition: all .15s ease;
    }

    .penyelenggaraan-tabs .tab-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        margin-left: 6px;
        border-radius: 999px;
        background: #d92d20;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        line-height: 1;
        vertical-align: middle;
    }

    .penyelenggaraan-tabs .tab-btn:hover {
        color: #344054;
    }

    .penyelenggaraan-tabs .tab-btn.active {
        background: #ffffff;
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.12);
    }

    .penyelenggaraan-tabs .tab-btn[data-status-tab="PENDING"].active {
        background: #eff6ff;
        color: #1d4ed8;
    }

    .penyelenggaraan-tabs .tab-btn[data-status-tab="PENGESAHAN"].active {
        background: #f5f3ff;
        color: #6941c6;
    }

    .penyelenggaraan-tabs .tab-btn[data-status-tab="PROGRESS"].active {
        background: #fffaeb;
        color: #b54708;
    }

    .penyelenggaraan-tabs .tab-btn[data-status-tab="COMPLETED"].active {
        background: #ecfdf3;
        color: #027a48;
    }

    .penyelenggaraan-tabs .tab-btn[data-status-tab="CANCELLED"].active {
        background: #fef3f2;
        color: #b42318;
    }

    .penyelenggaraan-subtabs {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: -4px 0 16px;
    }

    .penyelenggaraan-subtabs[hidden] {
        display: none;
    }

    .penyelenggaraan-subtabs .subtab-btn {
        border: 1px solid #d0d5dd;
        background: #ffffff;
        color: #475467;
        font-size: 12.5px;
        font-weight: 600;
        padding: 7px 16px;
        border-radius: 999px;
        cursor: pointer;
        transition: all .15s ease;
    }

    .penyelenggaraan-subtabs .subtab-btn:hover {
        border-color: #98a2b3;
    }

    .penyelenggaraan-subtabs .subtab-btn.active {
        background: #101828;
        border-color: #101828;
        color: #ffffff;
    }

    .penyelenggaraan-subtabs .subtab-count {
        display: inline-block;
        min-width: 20px;
        margin-left: 6px;
        padding: 0 6px;
        border-radius: 999px;
        background: #f2f4f7;
        color: #475467;
        font-size: 11px;
        font-weight: 700;
        line-height: 20px;
        text-align: center;
    }

    .penyelenggaraan-subtabs .subtab-btn.active .subtab-count {
        background: rgba(255, 255, 255, .22);
        color: #ffffff;
    }

    .user-table {
        width: 100% !important;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 13px;
    }

    .penyelenggaraan-table {
        min-width: 2300px;
        table-layout: fixed;
    }

    .user-table thead th {
        background: #f8f9fb;
        color: #344054;
        font-weight: 700;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: .3px;
        padding: 14px 16px;
        border-bottom: 1px solid #e9ecef;
        white-space: nowrap;
        text-align: left;
        vertical-align: middle;
    }

    .user-table tbody td {
        padding: 14px 16px;
        border-bottom: 1px solid #eef1f4;
        vertical-align: middle;
        color: #101828;
    }

    .user-table tbody tr:hover td {
        background: #fafbfc;
    }

    .penyelenggaraan-table th:nth-child(1),
    .penyelenggaraan-table td:nth-child(1) {
        width: 60px !important;
        text-align: center;
    }

    .penyelenggaraan-table th:nth-child(2),
    .penyelenggaraan-table td:nth-child(2) {
        width: 130px !important;
    }

    .penyelenggaraan-table th:nth-child(3),
    .penyelenggaraan-table td:nth-child(3) {
        width: 140px !important;
    }

    .penyelenggaraan-table th:nth-child(4),
    .penyelenggaraan-table td:nth-child(4) {
        width: 220px !important;
    }

    .penyelenggaraan-table th:nth-child(5),
    .penyelenggaraan-table td:nth-child(5) {
        width: 200px !important;
    }

    .penyelenggaraan-table th:nth-child(6),
    .penyelenggaraan-table td:nth-child(6) {
        width: 130px !important;
    }

    .penyelenggaraan-table th:nth-child(7),
    .penyelenggaraan-table td:nth-child(7) {
        width: 180px !important;
    }

    .penyelenggaraan-table th:nth-child(8),
    .penyelenggaraan-table td:nth-child(8) {
        width: 300px !important;
        white-space: normal;
    }

    .penyelenggaraan-table th:nth-child(9),
    .penyelenggaraan-table td:nth-child(9) {
        width: 210px !important;
        white-space: normal;
    }

    .penyelenggaraan-table th:nth-child(10),
    .penyelenggaraan-table td:nth-child(10) {
        width: 150px !important;
        text-align: center;
    }

    .penyelenggaraan-table th:nth-child(11),
    .penyelenggaraan-table td:nth-child(11) {
        width: 170px !important;
        text-align: center;
    }

    .penyelenggaraan-table th:nth-child(12),
    .penyelenggaraan-table td:nth-child(12) {
        width: 260px !important;
        white-space: normal;
    }

    .penyelenggaraan-table th:nth-child(13),
    .penyelenggaraan-table td:nth-child(13) {
        width: 190px !important;
        text-align: center;
    }

    .alat-reject-reason { margin-top: 6px; padding: 6px 10px; border-radius: 8px; background: #fef3f2; border: 1px solid #fecdca; color: #b42318; font-size: 12px; line-height: 1.4; white-space: normal; }

    .alat-col-list { margin: 0 0 6px; padding-left: 16px; font-size: 12px; line-height: 1.5; }
    .alat-col-badge { display: inline-flex; padding: 3px 10px; border-radius: 999px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; }
    .alat-st-wait { background: #fffaeb; color: #b54708; border: 1px solid #fedf89; }
    .alat-st-recv { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .alat-st-ready { background: #f5f3ff; color: #6941c6; border: 1px solid #e9d7fe; }
    .alat-st-done { background: #ecfdf3; color: #027a48; border: 1px solid #abefc6; }

    .cell-text {
        line-height: 1.45;
        font-weight: 500;
        overflow-wrap: break-word;
        word-break: normal;
    }

    .status-badge,
    .category-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .3px;
        white-space: nowrap;
    }

    .category-badge {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }

    .status-pending {
        background: #fffaeb;
        color: #b54708;
        border: 1px solid #fedf89;
    }

    .status-pengesahan {
        background: #f5f3ff;
        color: #6941c6;
        border: 1px solid #e9d7fe;
    }

    .status-progress {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }

    .status-completed {
        background: #ecfdf3;
        color: #027a48;
        border: 1px solid #abefc6;
    }

    .status-cancelled {
        background: #fef3f2;
        color: #b42318;
        border: 1px solid #fecdca;
    }

    .status-default {
        background: #f2f4f7;
        color: #344054;
        border: 1px solid #d0d5dd;
    }

    .action-btn-group {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        align-items: center;
        gap: 6px;
    }

    .action-btn-group form {
        margin: 0;
        display: inline-flex;
    }

    .action-btn {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent;
        transition: all .2s ease;
        cursor: pointer;
        text-decoration: none;
        padding: 0;
    }

    .action-btn:hover {
        transform: translateY(-1px);
    }

    .info-btn {
        background: #f0f9ff;
        color: #026aa2;
        border-color: #b9e6fe;
    }

    .edit-btn {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }

    .terima-btn {
        background: #ecfdf3;
        color: #027a48;
        border-color: #abefc6;
    }

    .sahkan-btn {
        background: #ecfdf3;
        color: #027a48;
        border-color: #abefc6;
    }

    /* ---- Permintaan Alat Ganti modal ---- */
    .alat-swal { border-radius: 18px !important; padding: 24px 28px !important; overflow: visible !important; }
    .alat-swal-title { font-size: 22px !important; font-weight: 700 !important; color: #101828 !important; padding: 0 0 4px !important; text-align: left !important; justify-content: flex-start !important; }
    .alat-swal .swal2-actions { position: relative; z-index: 1; }
    .alat-swal-body { position: relative; z-index: 5; overflow: visible !important; margin: 8px 0 0 !important; padding: 0 !important; text-align: left !important; }
    .alat-sub { margin: 0 0 16px; font-size: 13px; color: #667085; }
    .alat-row { display: flex; gap: 10px; align-items: flex-start; padding: 12px; margin-bottom: 10px; background: #f8fafc; border: 1px solid #eef1f4; border-radius: 12px; }
    .alat-row.invalid { border-color: #fda29b; background: #fffbfa; }
    .ac-combo { position: relative; flex: 1; min-width: 0; }
    .ac-input, .alat-qty, .alat-textarea { width: 100%; box-sizing: border-box; border: 1px solid #d0d5dd; border-radius: 10px; background: #fff; padding: 10px 12px; font-size: 14px; color: #101828; outline: none; transition: border-color .15s, box-shadow .15s; }
    .ac-input { padding-right: 34px; }
    .ac-input:focus, .alat-qty:focus, .alat-textarea:focus { border-color: #1d4ed8; box-shadow: 0 0 0 3px rgba(29, 78, 216, .12); }
    .ac-caret { position: absolute; right: 11px; top: 12px; color: #98a2b3; pointer-events: none; }
    .ac-clear { display: none; position: absolute; right: 8px; top: 8px; width: 24px; height: 24px; border: none; border-radius: 999px; background: #f2f4f7; color: #475467; font-size: 17px; line-height: 1; cursor: pointer; z-index: 2; }
    .ac-clear:hover { background: #e4e7ec; color: #101828; }
    .alat-row.has-value .ac-clear { display: block; }
    .alat-row.has-value .ac-caret { display: none; }
    .ac-list { display: none; position: absolute; z-index: 20; left: 0; right: 0; top: calc(100% + 4px); max-height: 200px; overflow-y: auto; overscroll-behavior: contain; background: #fff; border: 1px solid #e4e7ec; border-radius: 10px; box-shadow: 0 12px 28px rgba(16, 24, 40, .16); padding: 4px; }
    .ac-list.open { display: block; }
    .ac-item { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 10px; border-radius: 8px; font-size: 13px; cursor: pointer; }
    .ac-item:hover { background: #eff6ff; }
    .ac-name { font-weight: 600; color: #101828; overflow: hidden; text-overflow: ellipsis; }
    .ac-stok { flex-shrink: 0; font-size: 11px; font-weight: 600; color: #027a48; background: #ecfdf3; border-radius: 999px; padding: 2px 8px; }
    .ac-empty { padding: 12px; text-align: center; font-size: 13px; color: #98a2b3; }
    .alat-qty { width: 110px; flex-shrink: 0; }
    .alat-del { flex-shrink: 0; width: 40px; height: 40px; border: none; border-radius: 10px; background: #fef3f2; color: #b42318; font-size: 22px; line-height: 1; cursor: pointer; }
    .alat-del:hover { background: #fee4e2; }
    .alat-add-btn { border: 1px dashed #93c5fd; background: #eff6ff; color: #1d4ed8; border-radius: 10px; padding: 9px 14px; font-size: 13px; font-weight: 600; cursor: pointer; margin: 2px 0 18px; }
    .alat-add-btn:hover { background: #dbeafe; }
    .alat-label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #344054; }
    .alat-label span { font-weight: 400; color: #98a2b3; }
    .alat-textarea { resize: vertical; font-family: inherit; }
    @media (max-width: 560px) { .alat-row { flex-wrap: wrap; } .alat-qty { width: calc(100% - 50px); } }

    .stor-sedia-btn {
        background: #f5f3ff;
        color: #6941c6;
        border-color: #e9d7fe;
    }

    .alat-btn {
        background: #fffaeb;
        color: #b54708;
        border-color: #fedf89;
    }

    .selesai-btn {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }

    .delete-btn {
        background: #fef3f2;
        color: #b42318;
        border-color: #fecdca;
    }

    .penyelenggaraan-modal {
        position: fixed;
        inset: 0;
        z-index: 999999;
    }

    .penyelenggaraan-modal.hidden {
        display: none;
    }

    .penyelenggaraan-modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
    }

    .penyelenggaraan-modal-card {
        position: relative;
        z-index: 1;
        width: min(1000px, calc(100% - 32px));
        max-height: calc(100vh - 48px);
        overflow-y: auto;
        margin: 24px auto;
        background: #fff;
        border-radius: 18px;
        padding: 24px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
    }

    .modal-close-btn {
        width: 38px;
        height: 38px;
        border-radius: 999px;
        background: #f2f4f7;
        color: #344054;
        font-size: 26px;
        line-height: 1;
        border: none;
        cursor: pointer;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .detail-grid > div {
        background: #f8fafc;
        border: 1px solid #eef1f4;
        border-radius: 12px;
        padding: 12px 14px;
    }

    .detail-grid > div > span {
        display: block;
        color: #667085;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 5px;
        text-transform: uppercase;
    }

    .detail-grid > div > strong {
        display: block;
        color: #101828;
        font-size: 14px;
        font-weight: 700;
        white-space: pre-wrap;
        word-break: break-word;
    }

    .detail-full {
        grid-column: span 2 / span 2;
    }

    .detail-section {
        grid-column: span 2 / span 2;
        margin: 8px 0 -4px;
        padding-bottom: 6px;
        border-bottom: 1px solid #e4e7ec;
        color: #344054;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .detail-section:first-child {
        margin-top: 0;
    }

    .mekanik-link {
        background: none;
        border: none;
        padding: 0;
        color: #1d4ed8;
        font-weight: 600;
        text-decoration: underline;
        cursor: pointer;
        font: inherit;
        text-align: left;
    }

    .mekanik-link:hover {
        color: #1e40af;
    }

    .mekanik-modal-card {
        width: min(500px, calc(100% - 32px));
    }

    .mekanik-member-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .mekanik-member-row {
        background: #f8fafc;
        border: 1px solid #eef1f4;
        border-radius: 12px;
        padding: 12px 14px;
    }

    .leader-badge {
        display: inline-flex;
        align-items: center;
        margin-left: 6px;
        padding: 2px 8px;
        border-radius: 999px;
        background: #fffaeb;
        color: #b54708;
        border: 1px solid #fedf89;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .3px;
    }

    .dataTables_scrollHeadInner,
    .dataTables_scrollHeadInner table,
    .dataTables_scrollBody table {
        width: 100% !important;
    }

    .dataTables_scrollHeadInner table.penyelenggaraan-table,
    .dataTables_scrollBody table.penyelenggaraan-table {
        min-width: 1820px !important;
    }

    .breakdown-modal-map {
        width: 100%;
        height: 360px;
        border-radius: 16px;
        border: 1px solid #d0d5dd;
        overflow: hidden;
        background: #f2f4f7;
        margin-top: 8px;
    }

    .detail-grid > div.breakdown-modal-map,
    .breakdown-modal-map {
        background: #f2f4f7 !important;
        padding: 0 !important;
    }

    .breakdown-modal-map .leaflet-pane,
    .breakdown-modal-map .leaflet-tile,
    .breakdown-modal-map .leaflet-marker-icon,
    .breakdown-modal-map .leaflet-marker-shadow,
    .breakdown-modal-map .leaflet-popup,
    .breakdown-modal-map .leaflet-control {
        padding: 0 !important;
        border: 0 !important;
        background: transparent;
    }

    .swal2-container {
        z-index: 9999999 !important;
        position: fixed !important;
        inset: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
    }

    .swal2-backdrop-show {
        background: rgba(15, 23, 42, 0.65) !important;
    }

    .swal2-popup {
        z-index: 10000000 !important;
    }

    /* Breakdown "Tandakan Selesai" dialog */
    .bd-swal-popup { border-radius: 16px; padding: 24px 24px 20px; }
    .bd-swal-popup .swal2-title { font-size: 20px; font-weight: 700; color: #101828; padding: 0; }
    .bd-modal { text-align: left; }
    .bd-subtitle { margin: 4px 0 16px; font-size: 13px; color: #667085; text-align: center; }
    .bd-options { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .bd-option { margin: 0; cursor: pointer; }
    .bd-option input, .bd-toggle input { position: absolute; opacity: 0; pointer-events: none; }
    .bd-option-card {
        display: flex; flex-direction: column; align-items: center; gap: 4px;
        padding: 14px 8px; height: 100%; text-align: center;
        border: 1.5px solid #e4e7ec; border-radius: 12px; background: #fff;
        transition: all .15s ease;
    }
    .bd-option:hover .bd-option-card { border-color: #98a2b3; }
    .bd-option input:checked + .bd-option-card {
        border-color: #1d4ed8; background: #eff6ff; box-shadow: 0 0 0 3px rgba(29, 78, 216, .12);
    }
    .bd-option-icon { font-size: 24px; line-height: 1; }
    .bd-option-title { font-size: 13px; font-weight: 700; color: #101828; }
    .bd-option-desc { font-size: 11px; color: #667085; line-height: 1.3; }
    .bd-section { margin-top: 16px; }
    .bd-label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #344054; }
    .bd-toggle { display: flex; gap: 10px; }
    .bd-toggle label { flex: 1; margin: 0; cursor: pointer; }
    .bd-toggle span {
        display: block; padding: 10px; text-align: center; font-size: 13px; font-weight: 600;
        color: #344054; border: 1.5px solid #e4e7ec; border-radius: 10px; transition: all .15s ease;
    }
    .bd-toggle label:hover span { border-color: #98a2b3; }
    .bd-toggle input:checked + span { border-color: #1d4ed8; background: #eff6ff; color: #1d4ed8; }
    #bd-remark {
        width: 100%; padding: 10px 12px; font-size: 13px; resize: vertical;
        border: 1.5px solid #e4e7ec; border-radius: 10px; outline: none; box-sizing: border-box;
    }
    #bd-remark:focus { border-color: #1d4ed8; box-shadow: 0 0 0 3px rgba(29, 78, 216, .12); }
    .bd-confirm-btn { background: #1d4ed8 !important; border-radius: 10px !important; padding: 10px 24px !important; font-weight: 600 !important; }
    @media (max-width: 480px) { .bd-options { grid-template-columns: 1fr; } }

    /* ---- Tandakan Selesai modal ---- */
    .done-swal { border-radius: 18px !important; padding: 26px 28px 22px !important; }
    .done-swal-body { margin: 0 !important; padding: 0 !important; text-align: left !important; overflow: visible !important; }
    .done-head { display: flex; align-items: center; gap: 14px; margin-bottom: 14px; }
    .done-icon { flex-shrink: 0; width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; background: #ecfdf3; color: #027a48; border: 1px solid #abefc6; }
    .done-title { font-size: 20px; font-weight: 700; color: #101828; line-height: 1.2; }
    .done-sub { margin-top: 3px; font-size: 13px; color: #667085; line-height: 1.4; }
    .done-chips { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 18px; padding-bottom: 16px; border-bottom: 1px solid #eef1f4; }
    .done-chip { display: inline-flex; flex-direction: column; gap: 1px; padding: 6px 12px; border-radius: 10px; background: #f8fafc; border: 1px solid #eef1f4; font-size: 13px; font-weight: 700; color: #101828; }
    .done-chip em { font-style: normal; font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: .4px; color: #98a2b3; }
    .done-textarea { width: 100%; box-sizing: border-box; padding: 11px 13px; font-size: 14px; font-family: inherit; resize: vertical; border: 1.5px solid #e4e7ec; border-radius: 12px; outline: none; color: #101828; transition: border-color .15s, box-shadow .15s; }
    .done-textarea:focus { border-color: #027a48; box-shadow: 0 0 0 3px rgba(2, 122, 72, .12); }
    .done-counter { margin-top: 4px; text-align: right; font-size: 11px; color: #98a2b3; }
    .done-confirm-btn { background: #027a48; color: #fff; border: none; border-radius: 10px; padding: 11px 24px; font-size: 14px; font-weight: 600; cursor: pointer; margin: 0 4px; }
    .done-confirm-btn:hover { background: #05603a; }
    .done-cancel-btn { background: #fff; color: #344054; border: 1px solid #d0d5dd; border-radius: 10px; padding: 11px 22px; font-size: 14px; font-weight: 600; cursor: pointer; margin: 0 4px; }
    .done-cancel-btn:hover { background: #f9fafb; }
    .done-swal .swal2-actions { margin-top: 20px; }
    .done-swal .bd-label b { color: #d92d20; }
    .done-swal .bd-option input:checked + .bd-option-card { border-color: #027a48; background: #ecfdf3; box-shadow: 0 0 0 3px rgba(2, 122, 72, .12); }
    .done-swal .bd-toggle input:checked + span { border-color: #027a48; background: #ecfdf3; color: #027a48; }
    .done-swal #bd-remark { font-size: 14px; font-family: inherit; border-radius: 12px; }
    .done-swal #bd-remark:focus { border-color: #027a48; box-shadow: 0 0 0 3px rgba(2, 122, 72, .12); }

    /* Approve / deny dialog: what the earlier approvers did */
    .ap-popup { border-radius: 16px; }

    .shq-popup { border-radius: 18px; padding-bottom: 1.2em; }
    .shq-popup .swal2-title { font-size: 20px; font-weight: 700; color: #101828; padding-top: 1.2em; }
    .shq-wrap { text-align: left; }
    .shq-head { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .shq-chip { flex: 1 1 150px; padding: 10px 14px; background: #f8f9fb; border: 1px solid #eef1f4; border-radius: 12px; }
    .shq-chip small { display: block; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #667085; }
    .shq-chip strong { display: block; margin-top: 2px; font-size: 14px; color: #101828; }
    .shq-chip.is-no { background: #f4f3ff; border-color: #d9d6fe; }
    .shq-chip.is-no strong { color: #5925dc; }
    .shq-chip.is-date { background: #eff8ff; border-color: #b2ddff; }
    .shq-chip.is-date strong { color: #175cd3; }
    .shq-table-wrap { max-height: 40vh; overflow: auto; border: 1px solid #eaecf0; border-radius: 12px; }
    .shq-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13px; }
    .shq-table thead th { position: sticky; top: 0; background: #f8f9fb; padding: 10px 12px; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #475467; border-bottom: 1px solid #eaecf0; white-space: nowrap; }
    .shq-table tbody td { padding: 10px 12px; border-bottom: 1px solid #f2f4f7; color: #101828; }
    .shq-table tbody tr:last-child td { border-bottom: 0; }
    .shq-table tbody tr:hover td { background: #fafbfc; }
    .shq-table .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .shq-table .ctr { text-align: center; white-space: nowrap; }
    .shq-table .no { width: 36px; text-align: center; color: #98a2b3; }
    .shq-total { display: flex; align-items: center; justify-content: space-between; margin-top: 14px; padding: 14px 18px; border-radius: 12px; background: linear-gradient(135deg, #ecfdf3, #d1fadf); border: 1px solid #abefc6; }
    .shq-total span { font-size: 13px; font-weight: 700; color: #027a48; text-transform: uppercase; letter-spacing: .04em; }
    .shq-total strong { font-size: 22px; font-weight: 800; color: #054f31; }
    .shq-note { margin: 12px 0 0; font-size: 12.5px; color: #667085; text-align: center; }
    .ap-info { text-align: left; max-height: 55vh; overflow-y: auto; padding: 2px; }
    .ap-title { margin: 12px 0 6px; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #667085; }
    .ap-title:first-child { margin-top: 0; }
    .ap-row { padding: 8px 12px; margin-bottom: 6px; background: #f8f9fb; border: 1px solid #eef1f4; border-radius: 10px; }
    .ap-row span { display: block; font-size: 11px; color: #667085; }
    .ap-row strong { display: block; margin-top: 2px; font-size: 13px; font-weight: 600; color: #101828; white-space: pre-wrap; }
    .ap-note { margin: 12px 0 0; font-size: 13px; color: #667085; text-align: center; }

    /* Approval stage indicator */
    .status-badge-wrap { white-space: normal; text-align: center; line-height: 1.3; border-radius: 12px; }
    .stage-tracker { display: flex; flex-wrap: wrap; justify-content: center; gap: 4px; margin-top: 6px; }
    .stage-step {
        padding: 2px 7px; font-size: 10px; font-weight: 700; white-space: nowrap;
        color: #667085; background: #f2f4f7; border: 1px solid #e4e7ec; border-radius: 999px;
    }
    .stage-step.done { color: #027a48; background: #ecfdf3; border-color: #abefc6; }
    .stage-step.current { color: #b54708; background: #fffaeb; border-color: #fedf89; }
    .stage-left { margin-top: 4px; font-size: 11px; font-weight: 600; color: #667085; }
    .sh-row-status { margin-top: 8px; }
    .sh-row-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; white-space: nowrap; }
    .sh-row-wait { background: #fffaeb; color: #b54708; border: 1px solid #fedf89; }
    .sh-row-ok { background: #ecfdf3; color: #027a48; border: 1px solid #abefc6; }
    .sh-row-no { background: #fef3f2; color: #b42318; border: 1px solid #fecdca; }
    .sh-row-ref { margin-top: 4px; font-size: 11px; font-weight: 600; color: #667085; }
    .sh-row-reason { margin-top: 4px; font-size: 11px; color: #b42318; white-space: normal; max-width: 220px; margin-left: auto; margin-right: auto; }

    /* Job Controller assessment modal */
    .action-btn.jc-btn { background: #fffaeb; color: #b54708; border-color: #fedf89; }
    .jc-modal { position: fixed; inset: 0; z-index: 999999; }
    .jc-modal.hidden, .jc-combo-list.hidden, .jc-alat-panel.hidden, .jc-error.hidden { display: none; }
    .jc-overlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); }
    .jc-card {
        position: relative; z-index: 1; width: min(860px, calc(100% - 32px)); min-height: min(720px, calc(100vh - 48px)); max-height: calc(100vh - 48px);
        overflow-y: auto; margin: 24px auto; background: #fff; border-radius: 18px; padding: 28px 30px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
    }
    .jc-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 16px; }
    .jc-header h3 { margin: 0; font-size: 20px; font-weight: 700; color: #101828; }
    .jc-header p { margin: 4px 0 0; font-size: 13px; color: #667085; }
    .jc-close {
        position: absolute; top: 10px; right: 10px; width: 34px; height: 34px; padding: 0;
        display: inline-flex; align-items: center; justify-content: center;
        border: none; border-radius: 8px; background: transparent; font-size: 24px; line-height: 1;
        color: #667085; cursor: pointer; transition: background .15s ease, color .15s ease;
    }
    .jc-close:hover { background: #e81123; color: #fff; }
    .jc-header { padding-right: 36px; }
    .jc-problem { padding: 12px 14px; margin-bottom: 16px; background: #f8f9fb; border: 1px solid #eef1f4; border-radius: 12px; }
    .jc-problem span { display: block; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #667085; }
    .jc-problem strong { display: block; margin-top: 4px; font-size: 13px; font-weight: 500; color: #101828; white-space: pre-wrap; }
    .jc-field { margin-bottom: 16px; }
    .jc-field > label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #344054; }
    .jc-field em { color: #d92d20; font-style: normal; }
    .jc-field textarea, .jc-combo input[type="text"], .jc-alat-panel input {
        width: 100%; padding: 10px 12px; font-size: 13px; border: 1.5px solid #e4e7ec; border-radius: 10px;
        outline: none; box-sizing: border-box; background: #fff; color: #101828;
    }
    .jc-field textarea:focus, .jc-combo input[type="text"]:focus, .jc-alat-panel input:focus {
        border-color: #1d4ed8; box-shadow: 0 0 0 3px rgba(29, 78, 216, .12);
    }
    .jc-panel-info { margin-top: 10px; padding: 10px 12px; background: #f9fafb; border: 1px solid #e4e7ec; border-radius: 10px; }
    .jc-panel-info-row { display: flex; gap: 12px; font-size: 13px; padding: 3px 0; }
    .jc-panel-info-row span { flex: 0 0 90px; color: #667085; }
    .jc-panel-info-row strong { color: #101828; font-weight: 600; word-break: break-word; }
    .jc-multi { position: relative; }
    .jc-multi-btn {
        width: 100%; display: flex; align-items: center; justify-content: space-between; gap: 8px; text-align: left;
        padding: 10px 12px; font-size: 13px; border: 1.5px solid #e4e7ec; border-radius: 10px; background: #fff; color: #101828; cursor: pointer;
    }
    .jc-multi-btn:focus, .jc-multi.open .jc-multi-btn { border-color: #1d4ed8; box-shadow: 0 0 0 3px rgba(29, 78, 216, .12); outline: none; }
    .jc-multi-placeholder { color: #98a2b3; }
    .jc-multi-caret { color: #667085; font-size: 12px; }
    .jc-multi-list {
        position: absolute; left: 0; right: 0; top: calc(100% + 4px); z-index: 20; max-height: 200px; overflow-y: auto;
        background: #fff; border: 1.5px solid #e4e7ec; border-radius: 10px; box-shadow: 0 12px 28px rgba(15, 23, 42, .14); padding: 4px;
    }
    .jc-multi-list.hidden { display: none; }
    .jc-multi-item { display: flex; align-items: center; gap: 10px; margin: 0; padding: 9px 10px; border-radius: 8px; font-size: 13px; color: #101828; cursor: pointer; }
    .jc-multi-item:hover { background: #f2f4f7; }
    .jc-multi-item input { width: 16px; height: 16px; margin: 0; }
    .jc-multi-empty { padding: 10px; font-size: 12px; color: #98a2b3; }
    .jc-tempoh { display: flex; align-items: center; gap: 10px; font-size: 13px; color: #344054; }
    .jc-tempoh input {
        width: 90px; padding: 10px 12px; font-size: 13px; border: 1.5px solid #e4e7ec; border-radius: 10px;
        outline: none; box-sizing: border-box; background: #fff; color: #101828; text-align: center;
    }
    .jc-tempoh input:focus { border-color: #1d4ed8; box-shadow: 0 0 0 3px rgba(29, 78, 216, .12); }
    .jc-options { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .jc-option { margin: 0; cursor: pointer; }
    .jc-option input { position: absolute; opacity: 0; pointer-events: none; }
    .jc-option-card {
        display: flex; flex-direction: column; gap: 2px; padding: 12px 14px; height: 100%;
        border: 1.5px solid #e4e7ec; border-radius: 12px; transition: all .15s ease;
    }
    .jc-option:hover .jc-option-card { border-color: #98a2b3; }
    .jc-option input:checked + .jc-option-card { border-color: #1d4ed8; background: #eff6ff; box-shadow: 0 0 0 3px rgba(29, 78, 216, .12); }
    .jc-option-title { font-size: 13px; font-weight: 700; color: #101828; }
    .jc-option-desc { font-size: 12px; color: #667085; }
    .jc-combo { position: relative; }
    .jc-combo-list {
        position: absolute; left: 0; right: 0; top: calc(100% + 4px); z-index: 5; max-height: 340px; overflow-y: auto;
        background: #fff; border: 1px solid #e4e7ec; border-radius: 10px; box-shadow: 0 8px 24px rgba(16, 24, 40, .12);
    }
    .jc-combo-item { padding: 9px 12px; font-size: 13px; cursor: pointer; border-bottom: 1px solid #f2f4f7; }
    .jc-combo-item:last-child { border-bottom: none; }
    .jc-combo-item:hover { background: #eff6ff; }
    .jc-combo-item small { display: block; color: #667085; font-size: 11px; }
    .jc-combo-empty { padding: 10px 12px; font-size: 13px; color: #98a2b3; }
    .jc-alat { margin-bottom: 16px; }
    .jc-alat-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; font-size: 13px; font-weight: 600;
        color: #1d4ed8; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; cursor: pointer;
    }
    .jc-alat-panel { margin-top: 10px; padding: 12px; border: 1px solid #eef1f4; border-radius: 12px; background: #f8f9fb; }
    .jc-alat-results { margin-top: 10px; max-height: 340px; overflow-y: auto; }
    .jc-alat-row { display: flex; justify-content: space-between; gap: 10px; padding: 7px 4px; font-size: 13px; border-bottom: 1px solid #eef1f4; }
    .jc-alat-row:last-child { border-bottom: none; }
    .jc-stock { flex-shrink: 0; padding: 1px 8px; font-size: 11px; font-weight: 700; border-radius: 999px; background: #ecfdf3; color: #027a48; }
    .jc-stock.out { background: #fef3f2; color: #b42318; }
    .jc-error { margin-bottom: 12px; padding: 10px 12px; font-size: 13px; color: #b42318; background: #fef3f2; border-radius: 10px; }
    .jc-footer { display: flex; justify-content: flex-end; gap: 10px; }
    .jc-btn-submit { padding: 10px 20px; font-size: 13px; font-weight: 600; border: none; border-radius: 10px; cursor: pointer; }
    .jc-btn-submit { background: #1d4ed8; color: #fff; }
    @media (max-width: 480px) { .jc-options { grid-template-columns: 1fr; } }
</style>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const breakdownModalMaps = {};

// ---- Alat ganti (Ketua Mekanik <-> Pegawai Stor) ----
let alatGantiOptions = [];
let alatGantiPromise = null;
// Fetched on demand (not embedded in the page HTML): the table has thousands of rows.
function loadAlatGantiOptions() {
    if (!alatGantiPromise) {
        alatGantiPromise = fetch(@json(route('penyelenggaraan-alat-ganti-options')), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (r) { return r.ok ? r.json() : []; })
          .then(function (d) { alatGantiOptions = d; return d; })
          .catch(function () { alatGantiPromise = null; return []; });
    }
    return alatGantiPromise;
}
if ('requestIdleCallback' in window) { requestIdleCallback(loadAlatGantiOptions); } else { setTimeout(loadAlatGantiOptions, 1500); }
const alatRequestUrl = @json(route('penyelenggaraan-alat-request-store', ['id' => '__ID__']));
const alatSatisfyUrl = @json(route('penyelenggaraan-alat-request-satisfy', ['id' => '__ID__']));

function escHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

function alatItemsHtml(items) {
    if (!items || !items.length) return '';
    return '<ul style="text-align:left;margin:8px 0 0;padding-left:18px">' + items.map(function (i) {
        return '<li>' + escHtml(i.name) + ' &times; ' + escHtml(i.qty) + '</li>';
    }).join('') + '</ul>';
}

function openAlatGanti(jobId, req) {
    const status = req ? req.status : null;

    if (status === 'DIMINTA' || status === 'DITERIMA') {
        Swal.fire({
            icon: 'info',
            title: status === 'DIMINTA' ? 'Menunggu Pegawai Stor' : 'Stor sedang menyediakan',
            html: '<div>Senarai permintaan:</div>' + alatItemsHtml(req.items) +
                (req.remark_satisfy ? '<p style="margin-top:10px;text-align:left"><strong>Catatan anda:</strong> ' + escHtml(req.remark_satisfy) + '</p>' : ''),
            showCancelButton: true,
            confirmButtonText: '+ Tambah Alat Ganti',
            cancelButtonText: 'Tutup',
            confirmButtonColor: '#1d4ed8',
            reverseButtons: true
        }).then(function (r) {
            if (r.isConfirmed) requestAlatGanti(jobId, true);
        });
        return;
    }

    if (status === 'SEDIA') {
        askAlatSatisfied(req, jobId);
        return;
    }

    Swal.fire({
        icon: 'question',
        title: 'Pesan Alat Ganti?',
        text: 'Adakah anda perlu memesan alat ganti untuk kerja ini?',
        showCancelButton: true,
        confirmButtonText: 'Ya',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#1d4ed8',
        reverseButtons: true
    }).then(function (r) {
        if (r.isConfirmed) {
            requestAlatGanti(jobId);
        }
    });
}

function requestAlatGanti(jobId, isAdd) {
    loadAlatGantiOptions();
    const rowHtml = function () {
        return '<div class="alat-row">' +
            '<div class="ac-combo">' +
                '<input type="text" class="ac-input" placeholder="Cari &amp; pilih alat ganti..." autocomplete="off">' +
                '<button type="button" class="ac-clear" title="Pilih semula">&times;</button>' +
                '<svg class="ac-caret" width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>' +
                '<div class="ac-list"></div>' +
            '</div>' +
            '<input type="number" min="1" class="alat-qty" placeholder="Kuantiti">' +
            '<button type="button" class="alat-del" title="Buang baris">&times;</button>' +
        '</div>';
    };

    Swal.fire({
        title: isAdd ? 'Tambah Alat Ganti' : 'Permintaan Alat Ganti',
        html:
            '<p class="alat-sub">' + (isAdd ? 'Alat ganti baharu akan digabungkan dengan permintaan sedia ada.' : 'Pilih alat ganti yang diperlukan dan masukkan kuantiti.') + '</p>' +
            '<div id="alat-rows">' + rowHtml() + '</div>' +
            '<button type="button" id="alat-add" class="alat-add-btn">+ Tambah alat ganti</button>' +
            '<label class="alat-label" for="alat-remark">Catatan <span>(pilihan)</span></label>' +
            '<textarea id="alat-remark" class="alat-textarea" rows="3" placeholder="Contoh: diperlukan segera untuk kerja ini..."></textarea>',
        width: 680,
        customClass: { popup: 'alat-swal', htmlContainer: 'alat-swal-body', title: 'alat-swal-title' },
        showCancelButton: true,
        confirmButtonText: 'Hantar kepada Stor',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#1d4ed8',
        reverseButtons: true,
        didOpen: function () {
            const popup = Swal.getPopup();
            const wrap = popup.querySelector('#alat-rows');

            function usedIds(exceptRow) {
                const ids = {};
                wrap.querySelectorAll('.alat-row').forEach(function (r) {
                    if (r !== exceptRow && r.dataset.id) ids[r.dataset.id] = true;
                });
                return ids;
            }

            function renderList(row) {
                const input = row.querySelector('.ac-input');
                const list = row.querySelector('.ac-list');
                const q = input.value.trim().toLowerCase();
                const used = usedIds(row);

                const matches = alatGantiOptions.filter(function (a) {
                    return !used[a.id] && (!q || a.name.toLowerCase().indexOf(q) !== -1);
                });

                list.innerHTML = matches.length ? matches.map(function (a) {
                    const stok = a.stok > 0 ? '<span class="ac-stok">Stok: ' + a.stok + '</span>' : '';
                    return '<div class="ac-item" data-id="' + a.id + '" data-name="' + escHtml(a.name) + '">' +
                        '<span class="ac-name">' + escHtml(a.name) + '</span>' + stok + '</div>';
                }).join('') : '<div class="ac-empty">Tiada alat ganti dijumpai</div>';

                list.classList.add('open');
            }

            function closeLists(except) {
                wrap.querySelectorAll('.ac-list.open').forEach(function (l) {
                    if (l !== except) l.classList.remove('open');
                });
            }

            popup.querySelector('#alat-add').addEventListener('click', function () {
                wrap.insertAdjacentHTML('beforeend', rowHtml());
                wrap.lastElementChild.querySelector('.ac-input').focus();
            });

            wrap.addEventListener('focusin', function (e) {
                if (e.target.classList.contains('ac-input')) {
                    const row = e.target.closest('.alat-row');
                    closeLists(row.querySelector('.ac-list'));
                    renderList(row);
                }
            });

            wrap.addEventListener('input', function (e) {
                if (e.target.classList.contains('ac-input')) {
                    const row = e.target.closest('.alat-row');
                    // Typing again invalidates the previous selection until one is picked.
                    row.dataset.id = '';
                    row.classList.remove('invalid', 'has-value');
                    renderList(row);
                }
            });

            wrap.addEventListener('mousedown', function (e) {
                const item = e.target.closest('.ac-item');
                if (item) {
                    e.preventDefault();
                    const row = item.closest('.alat-row');
                    row.dataset.id = item.dataset.id;
                    row.classList.add('has-value');
                    row.querySelector('.ac-input').value = item.dataset.name;
                    row.classList.remove('invalid');
                    row.querySelector('.ac-list').classList.remove('open');
                    row.querySelector('.alat-qty').focus();
                }
            });

            wrap.addEventListener('click', function (e) {
                if (e.target.classList.contains('ac-clear')) {
                    const row = e.target.closest('.alat-row');
                    const input = row.querySelector('.ac-input');
                    row.dataset.id = '';
                    row.classList.remove('has-value');
                    input.value = '';
                    input.focus();
                    renderList(row);
                    return;
                }
                if (e.target.classList.contains('alat-del') && wrap.querySelectorAll('.alat-row').length > 1) {
                    e.target.closest('.alat-row').remove();
                }
            });

            popup.addEventListener('mousedown', function (e) {
                if (!e.target.closest('.ac-combo')) closeLists(null);
            });

            wrap.querySelector('.ac-input').focus();
        },
        preConfirm: function () {
            const popup = Swal.getPopup();
            const items = [];
            let invalid = false;

            popup.querySelectorAll('.alat-row').forEach(function (row) {
                const id = row.dataset.id;
                const qty = parseInt(row.querySelector('.alat-qty').value, 10);
                const ok = id && qty > 0;
                row.classList.toggle('invalid', !ok);
                if (!ok) { invalid = true; return; }
                items.push({ id: id, qty: qty });
            });

            if (invalid || !items.length) {
                Swal.showValidationMessage('Sila pilih alat ganti daripada senarai dan masukkan kuantiti bagi setiap baris.');
                return false;
            }

            return { items: items, remark: popup.querySelector('#alat-remark').value.trim() };
        }
    }).then(function (r) {
        if (!r.isConfirmed) return;
        const form = document.getElementById('alat-request-form');
        form.action = alatRequestUrl.replace('__ID__', jobId);
        document.getElementById('alat-request-items').value = JSON.stringify(r.value.items);
        document.getElementById('alat-request-remark').value = r.value.remark;
        form.submit();
    });
}

function askAlatSatisfied(req, jobId) {
    Swal.fire({
        icon: 'question',
        title: 'Alat ganti memuaskan?',
        html: '<div>Alat ganti yang disediakan Stor:</div>' + alatItemsHtml(req.items),
        showCancelButton: true,
        showDenyButton: true,
        confirmButtonText: 'Ya',
        denyButtonText: 'Tidak',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#027a48',
        reverseButtons: true,
        footer: '<a href="#" id="alat-add-more" style="color:#1d4ed8;font-weight:600">+ Tambah alat ganti lain</a>',
        didOpen: function () {
            document.getElementById('alat-add-more').addEventListener('click', function (e) {
                e.preventDefault();
                Swal.close();
                requestAlatGanti(jobId, true);
            });
        }
    }).then(function (r) {
        if (r.isConfirmed) {
            submitAlatSatisfy(req.id, 'Y', '');
        } else if (r.isDenied) {
            Swal.fire({
                title: 'Kenapa tidak memuaskan?',
                input: 'textarea',
                inputPlaceholder: 'Nyatakan sebab alat ganti tidak memuaskan...',
                showCancelButton: true,
                confirmButtonText: 'Hantar kepada Stor',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#d92d20',
                reverseButtons: true,
                inputValidator: function (v) { return v && v.trim() ? null : 'Catatan wajib diisi.'; }
            }).then(function (r2) {
                if (r2.isConfirmed) submitAlatSatisfy(req.id, 'N', r2.value.trim());
            });
        }
    });
}

function submitAlatSatisfy(requestId, value, remark) {
    const form = document.getElementById('alat-satisfy-form');
    form.action = alatSatisfyUrl.replace('__ID__', requestId);
    document.getElementById('alat-satisfy-value').value = value;
    document.getElementById('alat-satisfy-remark').value = remark;
    form.submit();
}

// Replaces the native browser confirm() with the app's SweetAlert modal.
function confirmFormSubmit(button, title, text, confirmText, isDanger) {
    const form = button.closest('form');

    Swal.fire({
        title: title,
        text: text,
        icon: isDanger ? 'warning' : 'question',
        showCancelButton: true,
        confirmButtonText: confirmText || 'Ya',
        cancelButtonText: 'Batal',
        confirmButtonColor: isDanger ? '#d92d20' : '#1d4ed8',
        reverseButtons: true
    }).then(function (result) {
        if (result.isConfirmed && form) {
            form.submit();
        }
    });

    return false;
}

function openPenyelenggaraanModal(id) {
    const modal = document.getElementById(id);

    if (!modal) {
        console.error('Modal not found:', id);
        return;
    }

    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    setTimeout(function () {
        initBreakdownModalMap(modal);
    }, 250);
}

function initBreakdownModalMap(modal) {
    const mapEl = modal.querySelector('.breakdown-modal-map');

    if (!mapEl) {
        return;
    }

    const mapId = mapEl.id;
    const lat = parseFloat(mapEl.dataset.lat);
    const lng = parseFloat(mapEl.dataset.lng);
    const title = mapEl.dataset.title || 'Lokasi Breakdown';

    if (Number.isNaN(lat) || Number.isNaN(lng)) {
        console.error('Invalid breakdown coordinate:', mapEl.dataset.lat, mapEl.dataset.lng);
        return;
    }

    if (breakdownModalMaps[mapId]) {
        breakdownModalMaps[mapId].invalidateSize();
        breakdownModalMaps[mapId].setView([lat, lng], 16);
        return;
    }

    const map = L.map(mapId).setView([lat, lng], 16);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const directionsUrl = 'https://www.google.com/maps/dir/?api=1&destination=' + lat + ',' + lng;

    const popupContent = document.createElement('div');
    const titleEl = document.createElement('strong');
    titleEl.textContent = title;
    const linkEl = document.createElement('a');
    linkEl.href = directionsUrl;
    linkEl.target = '_blank';
    linkEl.rel = 'noopener';
    linkEl.textContent = 'Buka arah di Google Maps';
    popupContent.appendChild(titleEl);
    popupContent.appendChild(document.createElement('br'));
    popupContent.appendChild(linkEl);

    const marker = L.marker([lat, lng], { title: 'Klik untuk buka arah di Google Maps' })
        .addTo(map)
        .bindPopup(popupContent)
        .openPopup();

    marker.on('click', function () {
        window.open(directionsUrl, '_blank', 'noopener');
    });

    breakdownModalMaps[mapId] = map;

    setTimeout(function () {
        map.invalidateSize();
    }, 300);
}

function closePenyelenggaraanModal(id) {
    const modal = document.getElementById(id);

    if (!modal) {
        console.error('Modal not found:', id);
        return;
    }

    modal.classList.add('hidden');

    const openedModal = document.querySelector('.penyelenggaraan-modal:not(.hidden)');

    if (!openedModal) {
        document.body.style.overflow = '';
    }
}

function doneHeaderHtml(info, subtitle) {
    info = info || {};

    const chips = [
        info.noPlat ? ['Kenderaan', info.noPlat] : null,
        info.arahan ? ['Arahan Kerja', info.arahan] : null,
        info.kategori ? ['Kategori', String(info.kategori).replace(/_/g, ' ')] : null
    ].filter(Boolean).map(function (c) {
        return '<span class="done-chip"><em>' + escHtml(c[0]) + '</em>' + escHtml(c[1]) + '</span>';
    }).join('');

    return '<div class="done-head">' +
        '<div class="done-icon"><svg width="26" height="26" viewBox="0 0 24 24" fill="none"><path d="M5 12.5L10 17.5L19 7.5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></div>' +
        '<div class="done-head-text"><div class="done-title">Tandakan Selesai</div><div class="done-sub">' + escHtml(subtitle) + '</div></div>' +
        '</div>' +
        (chips ? '<div class="done-chips">' + chips + '</div>' : '');
}

const doneSwalBase = {
    width: 560,
    showCancelButton: true,
    confirmButtonText: 'Tandakan Selesai',
    cancelButtonText: 'Batal',
    reverseButtons: true,
    focusConfirm: false,
    customClass: {
        popup: 'done-swal',
        htmlContainer: 'done-swal-body',
        confirmButton: 'done-confirm-btn',
        cancelButton: 'done-cancel-btn'
    },
    buttonsStyling: false
};

function markBreakdownDone(id, info) {
    const options = [
        { value: 'PEMBAIKAN_TERUS', title: 'Pembaikan Terus', desc: 'Dibaiki di lokasi', icon: '🔧' },
        { value: 'PUSKEB', title: 'PUSKEB', desc: 'Dihantar ke PUSKEB', icon: '🏢' },
        { value: 'BENGKEL_PANEL', title: 'Bengkel Panel', desc: 'Dihantar ke bengkel panel', icon: '🛠️' }
    ];

    const optionHtml = options.map(function (o) {
        return '<label class="bd-option">' +
            '<input type="radio" name="bd-result" value="' + o.value + '">' +
            '<span class="bd-option-card">' +
            '<span class="bd-option-icon">' + o.icon + '</span>' +
            '<span class="bd-option-title">' + o.title + '</span>' +
            '<span class="bd-option-desc">' + o.desc + '</span>' +
            '</span></label>';
    }).join('');

    Swal.fire(Object.assign({}, doneSwalBase, {
        html:
            doneHeaderHtml(info, 'Pilih keputusan untuk kerosakan (breakdown) ini') +
            '<div class="bd-modal">' +
            '<div class="bd-label">Keputusan breakdown <b>*</b></div>' +
            '<div class="bd-options">' + optionHtml + '</div>' +
            '<div id="bd-towing-wrap" class="bd-section" style="display:none">' +
            '<div class="bd-label">Towing diperlukan? <b>*</b></div>' +
            '<div class="bd-toggle">' +
            '<label><input type="radio" name="bd-towing" value="Y"><span>Ya</span></label>' +
            '<label><input type="radio" name="bd-towing" value="N"><span>Tidak</span></label>' +
            '</div></div>' +
            '<div id="bd-remark-wrap" class="bd-section" style="display:none">' +
            '<label class="bd-label" for="bd-remark" id="bd-remark-label">Catatan</label>' +
            '<textarea id="bd-remark" rows="3" maxlength="1000" placeholder="Masukkan catatan..."></textarea>' +
            '</div></div>',
        didOpen: function (popup) {
            const labels = {
                PEMBAIKAN_TERUS: 'Catatan pembaikan yang telah dilakukan',
                PUSKEB: 'Catatan (cth: sebab dihantar ke PUSKEB)',
                BENGKEL_PANEL: 'Catatan (cth: sebab dihantar ke bengkel panel)'
            };

            popup.querySelectorAll('input[name="bd-result"]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    popup.querySelector('#bd-towing-wrap').style.display =
                        this.value === 'PEMBAIKAN_TERUS' ? 'none' : 'block';
                    popup.querySelector('#bd-remark-wrap').style.display = 'block';
                    popup.querySelector('#bd-remark-label').innerHTML = escHtml(labels[this.value]) + ' <b>*</b>';
                    Swal.resetValidationMessage();
                });
            });
        },
        preConfirm: function () {
            const popup = Swal.getPopup();
            const result = popup.querySelector('input[name="bd-result"]:checked');
            const towing = popup.querySelector('input[name="bd-towing"]:checked');
            const remark = popup.querySelector('#bd-remark').value.trim();

            if (!result) {
                Swal.showValidationMessage('Sila pilih keputusan breakdown.');
                return false;
            }

            if (result.value !== 'PEMBAIKAN_TERUS' && !towing) {
                Swal.showValidationMessage('Sila pilih sama ada towing diperlukan atau tidak.');
                return false;
            }

            if (!remark) {
                Swal.showValidationMessage('Sila masukkan catatan.');
                return false;
            }

            return {
                result: result.value,
                remark: remark,
                towing: result.value === 'PEMBAIKAN_TERUS' ? '' : towing.value
            };
        }
    })).then(function (res) {
        if (res.isConfirmed) {
            document.getElementById('mark-done-result-' + id).value = res.value.result;
            document.getElementById('mark-done-remark-' + id).value = res.value.remark;
            document.getElementById('mark-done-towing-' + id).value = res.value.towing;
            document.getElementById('mark-done-form-' + id).submit();
        }
    });
}

function markPenyelenggaraanDone(id, isBreakdown, noPlat, arahan, kategori) {
    const info = { noPlat: noPlat, arahan: arahan, kategori: kategori };

    if (isBreakdown) {
        markBreakdownDone(id, info);
        return;
    }

    Swal.fire(Object.assign({}, doneSwalBase, {
        html:
            doneHeaderHtml(info, 'Sahkan kerja telah siap dan nyatakan apa yang telah dilakukan.') +
            '<div class="bd-modal">' +
            '<label class="bd-label" for="done-remark">Catatan kerja yang telah dilakukan <b>*</b></label>' +
            '<textarea id="done-remark" class="done-textarea" rows="4" maxlength="1000" placeholder="Contoh: Tukar brek pad, laras brek, uji pandu..."></textarea>' +
            '<div class="done-counter"><span id="done-count">0</span> / 1000</div>' +
            '</div>',
        didOpen: function (popup) {
            const ta = popup.querySelector('#done-remark');
            ta.addEventListener('input', function () {
                popup.querySelector('#done-count').textContent = ta.value.length;
                Swal.resetValidationMessage();
            });
            ta.focus();
        },
        preConfirm: function () {
            const value = Swal.getPopup().querySelector('#done-remark').value.trim();

            if (!value) {
                Swal.showValidationMessage('Sila masukkan catatan.');
                return false;
            }

            return value;
        }
    })).then(function (result) {
        if (result.isConfirmed) {
            document.getElementById('mark-done-remark-' + id).value = result.value;
            document.getElementById('mark-done-form-' + id).submit();
        }
    });
}

const jcRoutes = {
    assess: @json(route('penyelenggaraan-jc-assess', '__ID__')),
    pj: @json(route('penyelenggaraan-pj-decision', '__ID__')),
    jurutera: @json(route('penyelenggaraan-jurutera-decision', '__ID__')),
    shShow: @json(route('penyelenggaraan-sebut-harga-show', '__ID__')),
    shDecision: @json(route('penyelenggaraan-sebut-harga-decision', '__ID__')),
    alatGanti: @json(route('penyelenggaraan-alat-ganti-search'))
};

const jcPanels = @json($bengkelPanels ?? []);

function openJcModal(id, noPlat, noArahanKerja, kategori, problem) {
    const modal = document.getElementById('jc-modal');
    if (!modal) return;

    document.getElementById('jc-form').action = jcRoutes.assess.replace('__ID__', id);
    document.getElementById('jc-job-info').textContent = noPlat + ' • ' + noArahanKerja + ' • ' + kategori.replace(/_/g, ' ');
    document.getElementById('jc-problem').textContent = problem || '-';
    document.getElementById('jc-remark').value = '';
    document.getElementById('jc-tempoh').value = '';
    document.getElementById('jc-kategori-remark').value = '';
    document.querySelectorAll('#jc-kategori-list input[type="checkbox"]').forEach(function (c) { c.checked = false; });
    document.getElementById('jc-kategori-list').classList.add('hidden');
    updateJcKategoriLabel();
    document.getElementById('jc-panel-search').value = '';
    document.getElementById('jc-panel-id').value = '';
    document.getElementById('jc-panel-clear').style.display = 'none';
    document.getElementById('jc-panel-field').style.display = 'none';
    document.getElementById('jc-panel-info').style.display = 'none';
    document.getElementById('jc-panel-extra').style.display = 'none';
    document.getElementById('jc-alat-panel').classList.add('hidden');
    document.getElementById('jc-error').classList.add('hidden');
    document.querySelectorAll('#jc-form input[name="repair_mode"]').forEach(function (r) { r.checked = false; });

    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function updateJcKategoriLabel() {
    const label = document.getElementById('jc-kategori-label');
    if (!label) return;

    const names = Array.from(document.querySelectorAll('#jc-kategori-list input:checked'))
        .map(function (c) { return c.getAttribute('data-name'); });

    label.textContent = names.length ? names.join(' / ') : 'Pilih kategori...';
    label.classList.toggle('jc-multi-placeholder', !names.length);
}

(function () {
    const btn = document.getElementById('jc-kategori-btn');
    const list = document.getElementById('jc-kategori-list');
    if (!btn || !list) return;

    btn.addEventListener('click', function () {
        list.classList.toggle('hidden');
        document.getElementById('jc-kategori-multi').classList.toggle('open', !list.classList.contains('hidden'));
    });

    list.addEventListener('change', updateJcKategoriLabel);

    document.addEventListener('click', function (event) {
        if (!document.getElementById('jc-kategori-multi').contains(event.target)) {
            list.classList.add('hidden');
            document.getElementById('jc-kategori-multi').classList.remove('open');
        }
    });
})();

function closeJcModal() {
    const modal = document.getElementById('jc-modal');
    if (!modal) return;

    modal.classList.add('hidden');
    document.body.style.overflow = '';
}

function escapeApprovalHtml(text) {
    const div = document.createElement('div');
    div.textContent = text == null ? '' : String(text);
    return div.innerHTML;
}

function approvalInfoHtml(noPlat, arahanKerja, info, isPj) {
    const row = function (label, value) {
        return value
            ? '<div class="ap-row"><span>' + label + '</span><strong>' + escapeApprovalHtml(value) + '</strong></div>'
            : '';
    };

    const mode = info.mode + (info.panel ? ' - ' + info.panel : '');
    const jcBy = (info.jcBy || '-') + (info.jcAt ? ' • ' + info.jcAt : '');
    const pjBy = (info.pjBy || '-') + (info.pjAt ? ' • ' + info.pjAt : '');

    return '<div class="ap-info">' +
        '<div class="ap-title">Tindakan Job Controller</div>' +
        row('Kenderaan', noPlat + (info.kategori ? ' (' + info.kategori + ')' : '')) +
        row('Masalah dilaporkan', info.masalah) +
        row('Penilaian JC', info.jcRemark) +
        row('Kategori', info.jcKategori) +
        row('Catatan kategori', info.jcKategoriRemark) +
        row('Tempoh pembaikan', info.jcTempoh) +
        row('Jenis pembaikan', mode) +
        row('Dinilai oleh', jcBy) +
        (isPj ? '' :
            '<div class="ap-title">Kelulusan Penolong Jurutera</div>' +
            row('No Arahan Kerja', arahanKerja) +
            row('Diluluskan oleh', pjBy)) +
        '</div>' +
        '<p class="ap-note">' + (isPj
            ? 'Jika diluluskan, permohonan akan dihantar kepada Pegawai Jurutera.'
            : 'Jika diluluskan, no arahan kerja akan dijana dan kerja akan bermula (Dalam Proses).') + '</p>';
}

function decidePenyelenggaraan(id, stage, noPlat, arahanKerja, info) {
    const isPj = stage === 'pj';

    Swal.fire({
        title: isPj ? 'Keputusan Penolong Jurutera' : 'Kelulusan Arahan Kerja',
        html: approvalInfoHtml(noPlat, arahanKerja, info || {}, isPj),
        width: 560,
        customClass: { popup: 'ap-popup' },
        showDenyButton: true,
        showCloseButton: true,
        confirmButtonText: 'Lulus',
        denyButtonText: 'Tolak',
        confirmButtonColor: '#12b76a',
        denyButtonColor: '#d92d20'
    }).then(function (res) {
        const form = document.getElementById('decision-form');
        form.action = jcRoutes[stage].replace('__ID__', id);

        if (res.isConfirmed) {
            document.getElementById('decision-value').value = 'approve';
            document.getElementById('decision-remark').value = '';
            form.submit();
            return;
        }

        if (res.isDenied) {
            Swal.fire({
                title: 'Sebab Penolakan',
                input: 'textarea',
                inputPlaceholder: 'Masukkan sebab penolakan...',
                showCloseButton: true,
                confirmButtonText: 'Tolak Permohonan',
                confirmButtonColor: '#d92d20',
                inputValidator: function (value) {
                    if (!value || !value.trim()) {
                        return 'Sila masukkan sebab penolakan.';
                    }
                }
            }).then(function (r2) {
                if (r2.isConfirmed) {
                    document.getElementById('decision-value').value = 'deny';
                    document.getElementById('decision-remark').value = r2.value;
                    form.submit();
                }
            });
        }
    });
}

// Penolong Jurutera reviews the sebutharga from the bengkel panel luar, then approves or rejects it.
function decideSebutHarga(id, noPlat, arahanKerja) {
    const esc = function (t) { const d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; };
    const money = function (n) { return Number(n).toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

    fetch(jcRoutes.shShow.replace('__ID__', id), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
            if (!res.ok) { Swal.fire('Ralat', res.j.message || 'Gagal memuatkan sebutharga.', 'error'); return; }

            const d = res.j;
            const rows = d.items.map(function (i, n) {
                return '<tr><td class="no">' + (n + 1) + '</td><td>' + esc(i.alat_ganti) + '</td>' +
                    '<td class="ctr">' + esc(i.tempoh_jaminan) + ' bulan</td><td class="ctr">' + esc(i.unit) + '</td>' +
                    '<td class="num">' + money(i.harga_seunit) + '</td>' +
                    '<td class="num"><strong>' + money(i.harga) + '</strong></td></tr>';
            }).join('');

            Swal.fire({
                title: 'Kelulusan Sebutharga',
                html: '<div class="shq-wrap">' +
                    '<div class="shq-head">' +
                        '<div class="shq-chip is-no"><small>No Sebutharga</small><strong>' + esc(d.no || '-') + '</strong></div>' +
                        '<div class="shq-chip"><small>Tarikh Sebutharga</small><strong>' + esc(d.tarikh || '-') + '</strong></div>' +
                        '<div class="shq-chip"><small>No Plat</small><strong>' + esc(noPlat || '-') + '</strong></div>' +
                        '<div class="shq-chip"><small>No Arahan Kerja</small><strong>' + esc(arahanKerja || '-') + '</strong></div>' +
                        '<div class="shq-chip is-date"><small>Jangka Kenderaan Siap</small><strong>' + esc(d.jangka_siap || '-') + '</strong></div>' +
                    '</div>' +
                    '<div class="shq-table-wrap"><table class="shq-table">' +
                        '<thead><tr><th>#</th><th style="text-align:left">Alat Ganti</th><th>Jaminan</th><th>Unit</th><th style="text-align:right">Harga Seunit (RM)</th><th style="text-align:right">Harga (RM)</th></tr></thead>' +
                        '<tbody>' + rows + '</tbody>' +
                    '</table></div>' +
                    '<div class="shq-total"><span>Jumlah Harga</span><strong>RM ' + money(d.jumlah) + '</strong></div>' +
                    '<p class="shq-note">Hanya Penolong Jurutera boleh meluluskan sebutharga ini.</p>' +
                    '</div>',
                width: 780,
                customClass: { popup: 'shq-popup' },
                showDenyButton: true,
                showCloseButton: true,
                confirmButtonText: 'Lulus',
                denyButtonText: 'Tolak',
                confirmButtonColor: '#12b76a',
                denyButtonColor: '#d92d20'
            }).then(function (r1) {
                const form = document.getElementById('decision-form');
                form.action = jcRoutes.shDecision.replace('__ID__', id);

                if (r1.isConfirmed) {
                    document.getElementById('decision-value').value = 'approve';
                    document.getElementById('decision-remark').value = '';
                    form.submit();
                    return;
                }

                if (r1.isDenied) {
                    Swal.fire({
                        title: 'Sebab Penolakan',
                        input: 'textarea',
                        inputPlaceholder: 'Masukkan sebab penolakan sebutharga...',
                        showCloseButton: true,
                        confirmButtonText: 'Tolak Sebutharga',
                        confirmButtonColor: '#d92d20',
                        inputValidator: function (v) { if (!v || !v.trim()) return 'Sila masukkan sebab penolakan.'; }
                    }).then(function (r2) {
                        if (r2.isConfirmed) {
                            document.getElementById('decision-value').value = 'deny';
                            document.getElementById('decision-remark').value = r2.value;
                            form.submit();
                        }
                    });
                }
            });
        })
        .catch(function () { Swal.fire('Ralat', 'Ralat rangkaian.', 'error'); });
}

(function initJcModal() {
    const form = document.getElementById('jc-form');
    if (!form) return;

    const panelField = document.getElementById('jc-panel-field');
    const panelSearch = document.getElementById('jc-panel-search');
    const panelId = document.getElementById('jc-panel-id');
    const panelList = document.getElementById('jc-panel-list');
    const errorBox = document.getElementById('jc-error');

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function renderPanels(term) {
        const q = (term || '').trim().toLowerCase();
        const matches = jcPanels.filter(function (p) {
            return !q || (p.nama || '').toLowerCase().includes(q) || (p.kod || '').toLowerCase().includes(q);
        }).slice(0, 50);

        panelList.innerHTML = matches.length
            ? matches.map(function (p) {
                return '<div class="jc-combo-item" data-id="' + p.id + '" data-label="' + escapeHtml((p.kod ? p.kod + ' - ' : '') + p.nama) + '">' +
                    escapeHtml(p.nama) + '<small>' + escapeHtml((p.kod || '') + (p.servis ? ' • ' + p.servis : '')) + '</small></div>';
            }).join('')
            : '<div class="jc-combo-empty">Tiada bengkel panel dijumpai.</div>';

        panelList.classList.remove('hidden');
    }

    const panelInfo = document.getElementById('jc-panel-info');

    function showPanelInfo(id) {
        const p = jcPanels.find(function (x) { return String(x.id) === String(id); });

        if (!p) {
            panelInfo.style.display = 'none';
            return;
        }

        document.getElementById('jc-panel-alamat').textContent = p.alamat || '-';
        document.getElementById('jc-panel-tel').textContent = p.noTel || '-';
        panelInfo.style.display = 'block';
    }

    document.querySelectorAll('#jc-form input[name="repair_mode"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            panelField.style.display = this.value === 'BENGKEL_PANEL' ? 'block' : 'none';
            document.getElementById('jc-panel-extra').style.display = this.value === 'BENGKEL_PANEL' ? 'block' : 'none';

            if (this.value !== 'BENGKEL_PANEL') {
                panelId.value = '';
                panelSearch.value = '';
                panelInfo.style.display = 'none';
                syncPanelClear();
            }
        });
    });

    const panelClear = document.getElementById('jc-panel-clear');
    function syncPanelClear() {
        panelClear.style.display = panelSearch.value ? 'block' : 'none';
    }
    panelClear.addEventListener('click', function () {
        panelId.value = '';
        panelSearch.value = '';
        panelInfo.style.display = 'none';
        syncPanelClear();
        panelSearch.focus();
    });

    panelSearch.addEventListener('focus', function () { renderPanels(this.value); });
    panelSearch.addEventListener('input', function () {
        panelId.value = '';
        panelInfo.style.display = 'none';
        syncPanelClear();
        renderPanels(this.value);
    });

    panelList.addEventListener('mousedown', function (event) {
        const item = event.target.closest('.jc-combo-item');
        if (!item) return;
        event.preventDefault();

        panelId.value = item.dataset.id;
        panelSearch.value = item.dataset.label;
        showPanelInfo(item.dataset.id);
        panelList.innerHTML = '';
        panelList.classList.add('hidden');
        panelSearch.blur();
        syncPanelClear();
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.jc-combo')) {
            panelList.classList.add('hidden');
        }
    });

    // Alat ganti info panel (search as you type)
    const alatPanel = document.getElementById('jc-alat-panel');
    const alatSearch = document.getElementById('jc-alat-search');
    const alatResults = document.getElementById('jc-alat-results');
    let alatTimer = null;

    function loadAlat() {
        alatResults.innerHTML = '<div class="jc-combo-empty">Memuatkan...</div>';

        fetch(jcRoutes.alatGanti + '?q=' + encodeURIComponent(alatSearch.value.trim()), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (r) { return r.json(); })
            .then(function (items) {
                alatResults.innerHTML = items.length
                    ? items.map(function (a) {
                        return '<div class="jc-alat-row"><span>' + escapeHtml(a.name) + '</span>' +
                            '<span class="jc-stock' + (a.quantity > 0 ? '' : ' out') + '">Stok: ' + a.quantity + '</span></div>';
                    }).join('')
                    : '<div class="jc-combo-empty">Tiada alat ganti dijumpai.</div>';
            })
            .catch(function () {
                alatResults.innerHTML = '<div class="jc-combo-empty">Gagal memuatkan senarai alat ganti.</div>';
            });
    }

    document.getElementById('jc-alat-toggle').addEventListener('click', function () {
        alatPanel.classList.toggle('hidden');

        if (!alatPanel.classList.contains('hidden')) {
            alatSearch.focus();
            loadAlat();
        }
    });

    alatSearch.addEventListener('input', function () {
        clearTimeout(alatTimer);
        alatTimer = setTimeout(loadAlat, 300);
    });

    form.addEventListener('submit', function (event) {
        const mode = form.querySelector('input[name="repair_mode"]:checked');
        let message = '';

        if (!document.getElementById('jc-remark').value.trim()) {
            message = 'Sila masukkan penilaian masalah.';
        } else if (!mode) {
            message = 'Sila pilih jenis pembaikan.';
        } else if (mode.value === 'BENGKEL_PANEL' && !form.querySelector('#jc-kategori-list input:checked')) {
            message = 'Sila pilih sekurang-kurangnya satu kategori.';
        } else if (mode.value === 'BENGKEL_PANEL' && !(parseInt(document.getElementById('jc-tempoh').value, 10) > 0)) {
            message = 'Sila masukkan tempoh pembaikan (bilangan hari).';
        } else if (mode.value === 'BENGKEL_PANEL' && !panelId.value) {
            message = 'Sila pilih bengkel panel daripada senarai.';
        }

        if (message) {
            event.preventDefault();
            errorBox.textContent = message;
            errorBox.classList.remove('hidden');
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeJcModal();
    });
})();

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        document.querySelectorAll('.penyelenggaraan-modal').forEach(function (modal) {
            modal.classList.add('hidden');
        });

        document.body.style.overflow = '';
    }
});

$(document).ready(function () {
    if (!document.querySelector('#penyelenggaraanTable')) return;

    const penyelenggaraanTable = $('#penyelenggaraanTable').DataTable({
        responsive: false,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        ordering: true,
        searching: true,
        autoWidth: false,
        scrollX: true,
        scrollCollapse: true,

        columns: [
            { width: '60px', orderable: false, searchable: false },
            { width: '130px' },
            { width: '240px' },
            { width: '140px' },
            { width: '220px' },
            { width: '200px' },
            { width: '130px' },
            { width: '180px' },
            { width: '210px' },
            { width: '300px' },
            { width: '150px' },
            { width: '260px' },
            { width: '190px', orderable: false }
        ],

        language: {
            search: "Carian:",
            lengthMenu: "Papar _MENU_ rekod",
            zeroRecords: "Tiada data dijumpai",
            emptyTable: "Tiada data penyelenggaraan.",
            info: "Paparan _START_ hingga _END_ daripada _TOTAL_ rekod",
            infoEmpty: "Tiada rekod",
            infoFiltered: "(ditapis daripada _MAX_ jumlah rekod)",
            paginate: {
                first: "Pertama",
                last: "Akhir",
                next: "Seterusnya",
                previous: "Sebelumnya"
            }
        },

        initComplete: function () {
            this.api().columns.adjust();
        },

        drawCallback: function () {
            this.api()
                .column(0, { search: 'applied', order: 'applied' })
                .nodes()
                .each(function (cell, i) {
                    cell.innerHTML = i + 1;
                });
        }
    });

    const statusTabPatterns = {
        PENDING: '\\b(PENDING|MENUNGGU)\\b',
        PENGESAHAN: '\\bPENGESAHAN\\b',
        PROGRESS: '\\b(IN PROGRESS|IN_PROGRESS|DALAM PROSES)\\b',
        COMPLETED: '\\b(COMPLETED|COMPLETE|SELESAI)\\b',
        CANCELLED: '\\b(CANCELLED|CANCELED|BATAL)\\b'
    };

    // Dalam Proses / Selesai / Batal are further split: pembaikan dalaman vs bengkel panel luar.
    const SPLIT_TABS = ['PROGRESS', 'COMPLETED', 'CANCELLED'];
    const modeCounts = @json($modeCounts);
    const subtabBar = document.getElementById('penyelenggaraanSubtabs');
    let activeTab = null;
    let activeMode = 'DALAM';

    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'penyelenggaraanTable' || SPLIT_TABS.indexOf(activeTab) === -1) {
            return true;
        }

        const node = penyelenggaraanTable.row(dataIndex).node();

        return !node || node.dataset.mode === activeMode;
    });

    function refreshSubtabs() {
        const split = SPLIT_TABS.indexOf(activeTab) !== -1;
        subtabBar.hidden = !split;

        if (!split) return;

        subtabBar.querySelectorAll('.subtab-btn').forEach(function (b) {
            b.classList.toggle('active', b.dataset.modeTab === activeMode);
        });

        subtabBar.querySelectorAll('[data-mode-count]').forEach(function (el) {
            el.textContent = (modeCounts[activeTab] || {})[el.dataset.modeCount] || 0;
        });
    }

    function applyStatusTab(tab) {
        activeTab = tab;
        refreshSubtabs();

        penyelenggaraanTable
            .column(10)
            .search(statusTabPatterns[tab] || '', true, false)
            .draw();
    }

    subtabBar.querySelectorAll('.subtab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeMode = this.dataset.modeTab;
            refreshSubtabs();
            penyelenggaraanTable.draw();
        });
    });

    document.querySelectorAll('.penyelenggaraan-tabs .tab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.penyelenggaraan-tabs .tab-btn').forEach(function (b) {
                b.classList.remove('active');
            });

            this.classList.add('active');
            applyStatusTab(this.dataset.statusTab);
        });
    });

    // Deep link from "Tindakan Diperlukan": ?tab=PENGESAHAN&mode=LUAR&cari=<no plat>
    const linkParams = new URLSearchParams(window.location.search);
    let startTab = @json(($storOnly ?? false) ? 'PROGRESS' : 'PENDING');

    if (statusTabPatterns[linkParams.get('tab')] && document.querySelector('.penyelenggaraan-tabs [data-status-tab="' + linkParams.get('tab') + '"]')) {
        startTab = linkParams.get('tab');

        document.querySelectorAll('.penyelenggaraan-tabs .tab-btn').forEach(function (b) {
            b.classList.toggle('active', b.dataset.statusTab === startTab);
        });
    }

    if (['DALAM', 'LUAR'].indexOf(linkParams.get('mode')) !== -1) {
        activeMode = linkParams.get('mode');
    }

    if (linkParams.get('cari')) {
        penyelenggaraanTable.search(linkParams.get('cari'));
    }

    applyStatusTab(startTab);

    setTimeout(function () {
        penyelenggaraanTable.columns.adjust().draw(false);
    }, 300);

    $(window).on('resize', function () {
        penyelenggaraanTable.columns.adjust();
    });
});
</script>
@endpush

@if(session('success'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    Swal.fire({
        icon: 'success',
        title: 'Berjaya',
        text: @json(session('success')),
        confirmButtonText: 'OK'
    });
});
</script>
@endif

@if(session('error'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    Swal.fire({
        icon: 'error',
        title: 'Ralat',
        text: @json(session('error')),
        confirmButtonText: 'OK'
    });
});
</script>
@endif

@endsection
