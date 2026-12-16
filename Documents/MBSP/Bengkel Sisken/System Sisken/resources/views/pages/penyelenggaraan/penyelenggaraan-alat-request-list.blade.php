@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h3 class="text-3xl font-bold text-gray-900">{{ $title }}</h3>
        <p class="mt-1 text-sm text-gray-500">Permintaan alat ganti daripada ketua mekanik.</p>
    </div>

    @php
        $statusLabel = ['DIMINTA' => 'Menunggu', 'DITERIMA' => 'Diterima', 'SEDIA' => 'Sedia', 'SELESAI' => 'Selesai'];
        $statusClass = ['DIMINTA' => 'st-wait', 'DITERIMA' => 'st-recv', 'SEDIA' => 'st-ready', 'SELESAI' => 'st-done'];
        $fmt = function ($d) {
            try { return $d ? \Carbon\Carbon::parse($d)->format('d/m/Y H:i') : '-'; } catch (\Throwable $e) { return '-'; }
        };
    @endphp

    <x-common.component-card title="Senarai Permintaan">
        <div class="p-1 overflow-x-auto">
            <table class="alat-table">
                <thead>
                    <tr>
                        <th>Bil</th>
                        <th>No Plat</th>
                        <th>No Arahan Kerja</th>
                        <th>Diminta Oleh</th>
                        <th>Tarikh</th>
                        <th>Alat Ganti</th>
                        <th>Catatan</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $i => $r)
                        @php $st = strtoupper(trim($r->STATUS)); @endphp
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="font-semibold">{{ $r->NO_PLAT ?? '-' }}</td>
                            <td>{{ $r->NO_ARAHAN_KERJA ?? '-' }}</td>
                            <td>{{ $r->REQUESTED_NAMA ?? '-' }}</td>
                            <td>{{ $fmt($r->REQUESTED_AT) }}</td>
                            <td>
                                <ul class="alat-items">
                                    @foreach(($items[$r->ID] ?? collect()) as $it)
                                        <li>{{ $it->NAME }} &times; {{ $it->QUANTITY }}
                                            <span class="stok">(stok {{ $it->STOK ?? 0 }})</span></li>
                                    @endforeach
                                </ul>
                            </td>
                            <td>
                                @if($r->REMARK_REQUEST)<div>{{ $r->REMARK_REQUEST }}</div>@endif
                                @if($r->REMARK_SATISFY && $st !== 'SELESAI')
                                    <div class="returned">Sebab ditolak (pusingan {{ max(1, $r->ROUND_NO - 1) }}): {{ $r->REMARK_SATISFY }}</div>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="st {{ $statusClass[$st] ?? '' }}">{{ $statusLabel[$st] ?? $st }}</span>
                            </td>
                            <td class="text-center">
                                @if(in_array($st, ['DIMINTA', 'DITERIMA'], true))
                                    <form method="POST" action="{{ route('penyelenggaraan-alat-request-ready', $r->ID) }}">
                                        @csrf
                                        <button type="button" class="btn-act btn-ready"
                                                onclick="confirmStep(this, 'Alat Ganti Sedia', 'Tandakan alat ganti sedia? Ketua mekanik akan dimaklumkan.', 'Ya, Sedia')">Tandakan Sedia</button>
                                    </form>
                                @elseif($st === 'SEDIA')
                                    <span class="text-xs text-gray-500">Menunggu pengesahan ketua mekanik</span>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-gray-500" style="padding:24px">Tiada permintaan alat ganti.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-common.component-card>
</div>

<style>
    .alat-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13px; min-width: 1100px; }
    .alat-table thead th { background: #f8f9fb; color: #344054; font-weight: 700; font-size: 12px; text-transform: uppercase; padding: 14px 16px; border-bottom: 1px solid #e9ecef; text-align: left; white-space: nowrap; }
    .alat-table tbody td { padding: 14px 16px; border-bottom: 1px solid #eef1f4; vertical-align: middle; color: #101828; }
    .alat-items { margin: 0; padding-left: 16px; }
    .alat-items .stok { color: #667085; font-size: 11px; }
    .returned { margin-top: 4px; color: #b42318; font-size: 12px; }
    .st { display: inline-flex; padding: 6px 12px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
    .st-wait { background: #fffaeb; color: #b54708; border: 1px solid #fedf89; }
    .st-recv { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .st-ready { background: #f5f3ff; color: #6941c6; border: 1px solid #e9d7fe; }
    .st-done { background: #ecfdf3; color: #027a48; border: 1px solid #abefc6; }
    .btn-act { border: none; border-radius: 9px; padding: 8px 14px; font-size: 12px; font-weight: 600; cursor: pointer; color: #fff; }
    .btn-recv { background: #1d4ed8; }
    .btn-ready { background: #027a48; }
</style>

@push('scripts')
<script>
function confirmStep(button, title, text, confirmText) {
    const form = button.closest('form');

    Swal.fire({
        title: title,
        text: text,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: 'Batal',
        confirmButtonColor: '#1d4ed8',
        reverseButtons: true
    }).then(function (r) {
        if (r.isConfirmed) form.submit();
    });
}
</script>
@endpush

@if(session('success'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    Swal.fire({ icon: 'success', title: 'Berjaya', text: @json(session('success')), confirmButtonText: 'OK' });
});
</script>
@endif

@if(session('error'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    Swal.fire({ icon: 'error', title: 'Ralat', text: @json(session('error')), confirmButtonText: 'OK' });
});
</script>
@endif
@endsection
