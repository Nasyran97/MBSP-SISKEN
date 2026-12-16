@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h3 class="text-3xl font-bold text-gray-900">{{ $title ?? 'Senarai Pengguna Bengkel Luar' }}</h3>
        <p class="mt-1 text-sm text-gray-500">
            Akaun log masuk bengkel panel untuk memuat naik dokumen. Kata laluan awal dipaparkan sehingga bengkel menukarnya.
        </p>
    </div>

    <x-common.component-card title="Senarai Pengguna Bengkel Luar">
        <div class="p-1 overflow-x-auto">
            <table id="bengkelAccountTable" class="user-table">
                <thead>
                    <tr>
                        <th class="col-bil">Bil</th>
                        <th>Kod</th>
                        <th>Nama Bengkel</th>
                        <th>Nama Pengguna</th>
                        <th>Kata Laluan</th>
                        <th class="col-center">Jana Semula Kata Laluan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($accounts as $index => $acc)
                        <tr>
                            <td class="col-bil">{{ $index + 1 }}</td>
                            <td>{{ $acc->kod_panel ?? '-' }}</td>
                            <td class="cell-text">{{ $acc->nama_panel }}</td>
                            <td><code>{{ $acc->username }}</code></td>
                            <td>
                                @if($acc->password_plain)
                                    <code class="pw-text" data-pw="{{ $acc->password_plain }}">••••••••••</code>
                                    <button type="button" class="pw-toggle" title="Papar/Sembunyi">👁</button>
                                    <button type="button" class="pw-copy" title="Salin">📋</button>
                                @else
                                    <span class="text-gray-400">Telah ditukar</span>
                                @endif
                            </td>
                            <td class="col-center">
                                <form action="{{ route('bengkel-panel-account-reset', $acc->id) }}" method="POST" style="display:inline-block;">
                                    @csrf
                                    <button type="submit" class="action-btn" title="Jana Semula Kata Laluan"
                                            onclick="return confirm('Jana semula kata laluan untuk akaun ini?')">🔑</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-common.component-card>
</div>

<style>
    .user-table { width:100% !important; min-width:900px; border-collapse:separate; border-spacing:0; font-size:13px; }
    .user-table thead th, .user-table tbody td { text-align:left; }
    .user-table thead th.col-center, .user-table tbody td.col-center { text-align:center; }
    .user-table .col-bil { width:60px; }
    .user-table tbody td { white-space:nowrap; }
    .user-table tbody td.cell-text { white-space:normal; min-width:240px; }
    .pw-text { display:inline-block; min-width:110px; }
    .user-table thead th { background:#f8f9fb; color:#344054; font-weight:700; font-size:12px; text-transform:uppercase; letter-spacing:.3px; padding:14px 16px; border-bottom:1px solid #e9ecef; white-space:nowrap; text-align:left; }
    .user-table tbody td { padding:14px 16px; border-bottom:1px solid #eef1f4; vertical-align:middle; color:#101828; }
    .user-table tbody tr:hover td { background:#fafbfc; }
    .cell-text { line-height:1.45; font-weight:500; }
    .action-btn { width:38px; height:38px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; border:1px solid #e4e7ec; background:#fff; cursor:pointer; }
    .pw-toggle, .pw-copy { border:0; background:none; cursor:pointer; margin-left:4px; }
</style>

@push('scripts')
<script>
$(document).ready(function () {
    const accountTable = $('#bengkelAccountTable').DataTable({
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        autoWidth: false,
        scrollX: true,
        scrollCollapse: true,
        columnDefs: [{ targets: -1, orderable: false }],
        language: {
            search: "Carian:", lengthMenu: "Papar _MENU_ rekod", zeroRecords: "Tiada data dijumpai",
            info: "Paparan _START_ hingga _END_ daripada _TOTAL_ rekod", infoEmpty: "Tiada rekod",
            infoFiltered: "(ditapis daripada _MAX_ jumlah rekod)",
            paginate: { first: "Pertama", last: "Akhir", next: "Seterusnya", previous: "Sebelumnya" }
        }
    });

    // Keep header and body columns aligned (scrollX splits them into two tables).
    setTimeout(function () { accountTable.columns.adjust().draw(false); }, 300);
    $(window).on('resize', function () { accountTable.columns.adjust(); });

    const tableWrapper = document.querySelector('#bengkelAccountTable').closest('.p-1');
    if (tableWrapper && window.ResizeObserver) {
        let rafId = null;
        new ResizeObserver(function () {
            cancelAnimationFrame(rafId);
            rafId = requestAnimationFrame(function () { accountTable.columns.adjust(); });
        }).observe(tableWrapper);
    }

    $(document).on('click', '.pw-toggle', function () {
        const el = $(this).siblings('.pw-text');
        const shown = el.data('shown');
        el.text(shown ? '••••••••••' : el.data('pw')).data('shown', !shown);
    });

    $(document).on('click', '.pw-copy', function () {
        const pw = $(this).siblings('.pw-text').data('pw');
        navigator.clipboard.writeText(pw).then(() => Swal.fire({ icon: 'success', title: 'Disalin', timer: 900, showConfirmButton: false }));
    });
});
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
