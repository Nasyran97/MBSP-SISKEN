<?php

namespace App\Http\Controllers;

use App\Helpers\UserProfileHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenyelenggaraanController extends Controller
{
    public function list()
    {
        $currentUser = $this->getCurrentUser();

        $isSuperAdmin = $this->isSuperAdminUser($currentUser);

        $canApplyPenyelenggaraan = $isSuperAdmin
            || $this->hasUserModuleRole($currentUser, 'PENYELENGGARAAN', 48);

        $canAcceptPenyelenggaraan = $isSuperAdmin
            || $this->hasUserModuleRole($currentUser, 'PENYELENGGARAAN', 49);

        $canConfirmPenyelenggaraan = $isSuperAdmin
            || $this->hasUserModuleRole($currentUser, 'PENYELENGGARAAN', 81);

        $penyelenggaraanQuery = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE as pv')
            ->leftJoin('VEHICLE as v', 'v.ID', '=', 'pv.VEHICLE_ID')
            ->leftJoin('USERS as driver', 'driver.ID', '=', 'pv.DRIVER_ID')
            ->leftJoin('USERS as jkjg', 'jkjg.ID', '=', 'pv.JKJG_ID')
            ->leftJoin('PENGAWAS_VEHICLE as p', function ($join) {
                $join->on('p.VEHICLE_ID', '=', 'v.ID')
                    ->whereRaw("UPPER(p.STATUS_DATA) = 'ACTIVE'");
            })
            ->leftJoin('USERS as pic', 'pic.ID', '=', 'p.USER_ID')
            ->leftJoin('KATEGORI_PENYELENGGARAAN as kp', 'kp.ID', '=', 'pv.KATEGORI_PENYELENGGARAAN_ID')
            ->leftJoin('PENYELENGGARAAN_ASSIGNMENT as pa', function ($join) {
                $join->on('pa.PENYELENGGARAAN_ID', '=', 'pv.ID')
                    ->whereRaw("UPPER(pa.STATUS_DATA) = 'ACTIVE'");
            })
            ->leftJoin('MEKANIK_GROUP as mg', 'mg.ID', '=', 'pa.GROUP_ID')
            ->leftJoin('USERS as mekanik', 'mekanik.ID', '=', 'pa.USER_ID')
            ->leftJoin('BENGKEL_PANEL as bp', 'bp.ID', '=', 'pv.BENGKEL_PANEL_ID')
            ->leftJoin('USERS as jcu', 'jcu.NOSTAFF', '=', 'pv.JC_BY')
            ->leftJoin('USERS as pju', 'pju.NOSTAFF', '=', 'pv.PJ_BY')
            // Jawatan/jabatan as they were when the record happened, not today's.
            ->tap(fn ($q) => UserProfileHistory::joinAsOf($q, 'driver_h', 'pv.DRIVER_ID', 'pv.CREATED_AT'))
            ->tap(fn ($q) => UserProfileHistory::joinAsOf($q, 'jkjg_h', 'pv.JKJG_ID', 'pv.CREATED_AT'))
            ->tap(fn ($q) => UserProfileHistory::joinAsOf($q, 'pic_h', 'p.USER_ID', 'pv.CREATED_AT'))
            ->tap(fn ($q) => UserProfileHistory::joinAsOf($q, 'mekanik_h', 'pa.USER_ID', 'pa.ASSIGNED_AT'))
            ->select(
                DB::raw('driver_h.JAWATAN as "DRIVER_JAWATAN"'),
                DB::raw('driver_h.KOD_JAWATAN as "DRIVER_KOD_JAWATAN"'),
                DB::raw('driver_h.JABATAN as "DRIVER_JABATAN"'),
                DB::raw('driver_h.KOD_JABATAN as "DRIVER_KOD_JABATAN"'),
                DB::raw('jkjg_h.JAWATAN as "JKJG_JAWATAN"'),
                DB::raw('jkjg_h.KOD_JAWATAN as "JKJG_KOD_JAWATAN"'),
                DB::raw('jkjg_h.JABATAN as "JKJG_JABATAN"'),
                DB::raw('jkjg_h.KOD_JABATAN as "JKJG_KOD_JABATAN"'),
                DB::raw('pic_h.JAWATAN as "PIC_JAWATAN"'),
                DB::raw('pic_h.KOD_JAWATAN as "PIC_KOD_JAWATAN"'),
                DB::raw('pic_h.JABATAN as "PIC_JABATAN"'),
                DB::raw('pic_h.KOD_JABATAN as "PIC_KOD_JABATAN"'),
                DB::raw('mekanik_h.JAWATAN as "ASSIGNED_MEKANIK_JAWATAN"'),
                DB::raw('mekanik_h.KOD_JAWATAN as "ASSIGNED_MEKANIK_KOD_JAWATAN"'),
                DB::raw('mekanik_h.KOD_JABATAN as "ASSIGNED_MEKANIK_KOD_JABATAN"'),
                DB::raw('jcu.NAMA as "JC_NAMA"'),
                DB::raw('pv.JC_AT as "JC_AT"'),
                DB::raw('pju.NAMA as "PJ_NAMA"'),
                DB::raw('pv.PJ_AT as "PJ_AT"'),
                DB::raw('pv.REPAIR_MODE as "REPAIR_MODE"'),
                DB::raw('pv.BENGKEL_PANEL_ID as "BENGKEL_PANEL_ID"'),
                DB::raw('bp.NAMA_PANEL as "BENGKEL_PANEL_NAMA"'),
                DB::raw('pv.SH_STATUS as "SH_STATUS"'),
                DB::raw('pv.SH_NO as "SH_NO"'),
                DB::raw('pv.SH_REMARK as "SH_REMARK"'),
                DB::raw('pv.SH_JUMLAH as "SH_JUMLAH"'),
                DB::raw('pv.SH_SUBMITTED_AT as "SH_SUBMITTED_AT"'),
                DB::raw('pv.JC_REMARK as "JC_REMARK"'),
                DB::raw('pv.JC_KATEGORI_IDS as "JC_KATEGORI_IDS"'),
                DB::raw('pv.JC_TEMPOH_HARI as "JC_TEMPOH_HARI"'),
                DB::raw('pv.JC_KATEGORI_REMARK as "JC_KATEGORI_REMARK"'),
                DB::raw('pv.NO_ARAHAN_KERJA as "NO_ARAHAN_KERJA"'),
                DB::raw('pv.REMARK_REJECT as "REMARK_REJECT"'),
                DB::raw('pv.REJECTED_STAGE as "REJECTED_STAGE"'),
                DB::raw('pv.ID as "ID"'),
                DB::raw('pv.NO_KERJA as "NO_KERJA"'),
                DB::raw('pv.VEHICLE_ID as "VEHICLE_ID"'),
                DB::raw('pv.DRIVER_ID as "DRIVER_ID"'),
                DB::raw('pv.JKJG_ID as "JKJG_ID"'),
                DB::raw('pv.DRIVER_PHONE_NUM as "DRIVER_PHONE_NUM"'),
                DB::raw('pv.ODOMETER as "ODOMETER"'),
                DB::raw('pv.KATEGORI_PENYELENGGARAAN_ID as "KATEGORI_PENYELENGGARAAN_ID"'),
                DB::raw('kp.NAMA_KATEGORI as "KATEGORI_PENYELENGGARAAN_NAMA"'),
                DB::raw('pv.REPAIR_REMARK as "REPAIR_REMARK"'),
                DB::raw('pv.REMARK_DONE as "REMARK_DONE"'),
                DB::raw('pv.BREAKDOWN_RESULT as "BREAKDOWN_RESULT"'),
                DB::raw('pv.TOWING as "TOWING"'),
                DB::raw('pv.LOCATION_LATITUDE as "LOCATION_LATITUDE"'),
                DB::raw('pv.LOCATION_LONGITUDE as "LOCATION_LONGITUDE"'),
                DB::raw('pv.LOCATION_NAME as "LOCATION_NAME"'),
                DB::raw('pv.STATUS as "STATUS"'),
                DB::raw('pv.STATUS_DATA as "STATUS_DATA"'),
                DB::raw('pv.CREATED_BY as "CREATED_BY"'),
                DB::raw('pv.CREATED_AT as "CREATED_AT"'),
                DB::raw('pv.PENGESAHAN_AT as "PENGESAHAN_AT"'),
                DB::raw('pv.COMPLETED_AT as "COMPLETED_AT"'),

                DB::raw('v.NO_PLAT as "NO_PLAT"'),
                DB::raw('v.BUATAN as "BUATAN"'),
                DB::raw('v.MODEL as "MODEL"'),
                DB::raw('v.JENIS_KENDERAAN as "JENIS_KENDERAAN"'),

                DB::raw('driver.NAMA as "DRIVER_NAME"'),
                DB::raw('driver.NOSTAFF as "DRIVER_NOSTAFF"'),

                DB::raw('jkjg.NAMA as "JKJG_NAME"'),
                DB::raw('jkjg.NOSTAFF as "JKJG_NOSTAFF"'),

                DB::raw('pic.NAMA as "PIC"'),
                DB::raw('pic.NOSTAFF as "PIC_NOSTAFF"'),

                DB::raw('pa.ASSIGNMENT_TYPE as "ASSIGNMENT_TYPE"'),
                DB::raw('mg.ID as "ASSIGNED_GROUP_ID"'),
                DB::raw('mg.GROUP_NAME as "ASSIGNED_GROUP_NAME"'),
                DB::raw('pa.USER_ID as "ASSIGNED_USER_ID"'),
                DB::raw('mekanik.NAMA as "ASSIGNED_MEKANIK_NAME"'),
                DB::raw('mekanik.NOSTAFF as "ASSIGNED_MEKANIK_NOSTAFF"'),
                DB::raw('COALESCE(mekanik_h.JABATAN, mekanik.JABATAN) as "ASSIGNED_MEKANIK_JABATAN"')
            )
            ->whereRaw("UPPER(pv.STATUS_DATA) IN ('ACTIVE', 'DELETE')");

        $currentUserId = $currentUser->ID ?? $currentUser->id ?? null;

        // Groups the current user is an active member of, so mekanik can see the
        // work orders assigned to their own group (or to them individually).
        $mekanikGroupIds = DB::connection('oracle')
            ->table('MEKANIK_GROUP_MEMBER')
            ->select(DB::raw('GROUP_ID as "GROUP_ID"'))
            ->where('USER_ID', $currentUserId)
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->get()
            ->map(fn ($m) => $m->GROUP_ID ?? $m->group_id ?? null)
            ->filter()
            ->values();

        $leaderGroupIds = DB::connection('oracle')
            ->table('MEKANIK_GROUP_MEMBER')
            ->select(DB::raw('GROUP_ID as "GROUP_ID"'))
            ->where('USER_ID', $currentUserId)
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->whereRaw("UPPER(IS_LEADER) = 'Y'")
            ->get()
            ->map(fn ($m) => $m->GROUP_ID ?? $m->group_id ?? null)
            ->filter()
            ->values();

        // Job Controllers (and Pegawai Jurutera) also see the jobs of the categories they handle.
        $jcKategori = $this->jcKategoriFor($currentUser);
        $isPegawaiJurutera = $isSuperAdmin || $this->hasUserModuleRole($currentUser, 'PENYELENGGARAAN', self::ROLE_PEGAWAI_JURUTERA);
        $visibleFlowKategori = $isPegawaiJurutera ? self::FLOW_KATEGORI : $jcKategori;

        // Pegawai Stor only sees the cases that requested alat ganti (Dalam Proses, Selesai, Batal).
        $storRoleId = $this->pegawaiStorRoleId();
        $isStor = !$isSuperAdmin && $storRoleId && $this->hasUserModuleRole($currentUser, 'PENYELENGGARAAN', $storRoleId);

        if (!$isSuperAdmin && !$canAcceptPenyelenggaraan && !$canConfirmPenyelenggaraan) {
            $penyelenggaraanQuery->where(function ($query) use ($currentUserId, $mekanikGroupIds, $visibleFlowKategori, $isStor) {
                $query->where('pv.CREATED_BY', session('nostaff'));

                if ($isStor) {
                    $query->orWhere(function ($q) {
                        $q->whereRaw("EXISTS (SELECT 1 FROM PNY_ALAT_REQUEST r WHERE r.PENYELENGGARAAN_ID = pv.ID AND UPPER(r.STATUS_DATA) = 'ACTIVE')")
                            ->where(function ($s) {
                                $s->whereRaw("UPPER(pv.STATUS) IN ('IN PROGRESS', 'IN_PROGRESS', 'DALAM PROSES', 'COMPLETED', 'COMPLETE', 'SELESAI', 'CANCELLED', 'CANCELED', 'BATAL')")
                                    ->orWhereRaw("UPPER(pv.STATUS_DATA) = 'DELETE'");
                            });
                    });
                }

                if (!empty($visibleFlowKategori)) {
                    $placeholders = implode(',', array_fill(0, count($visibleFlowKategori), '?'));
                    $query->orWhereRaw("UPPER(REPLACE(kp.NAMA_KATEGORI, '_', ' ')) IN ({$placeholders})", array_values($visibleFlowKategori));
                }

                if ($mekanikGroupIds->isNotEmpty()) {
                    $query->orWhereIn('pa.GROUP_ID', $mekanikGroupIds->toArray());
                }

                if ($currentUserId) {
                    $query->orWhere('pa.USER_ID', $currentUserId);
                }
            });
        }

        $penyelenggaraan = $penyelenggaraanQuery
            ->orderBy('pv.ID', 'DESC')
            ->get();

        $groupIds = $penyelenggaraan
            ->map(fn ($row) => $row->ASSIGNED_GROUP_ID ?? $row->assigned_group_id ?? null)
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $groupMembersMap = collect();

        if (!empty($groupIds)) {
            $groupMembersMap = DB::connection('oracle')
                ->table('MEKANIK_GROUP_MEMBER as m')
                ->leftJoin('USERS as u', 'u.ID', '=', 'm.USER_ID')
                ->select(
                    DB::raw('m.GROUP_ID as "GROUP_ID"'),
                    DB::raw('m.IS_LEADER as "IS_LEADER"'),
                    DB::raw('u.NAMA as "NAMA"'),
                    DB::raw('u.NOSTAFF as "NOSTAFF"'),
                    DB::raw('u.JABATAN as "JABATAN"')
                )
                ->whereIn('m.GROUP_ID', $groupIds)
                ->whereRaw("UPPER(m.STATUS_DATA) = 'ACTIVE'")
                ->orderByDesc(DB::raw("UPPER(m.IS_LEADER)"))
                ->orderBy('u.NAMA')
                ->get()
                ->groupBy(fn ($row) => $row->GROUP_ID ?? $row->group_id ?? null);
        }

        $bengkelPanels = collect();

        if ($isSuperAdmin || !empty($jcKategori)) {
            $bengkelPanels = DB::connection('oracle')
                ->table('BENGKEL_PANEL')
                ->select(
                    DB::raw('ID as "ID"'),
                    DB::raw('NAMA_PANEL as "NAMA_PANEL"'),
                    DB::raw('KOD_PANEL as "KOD_PANEL"'),
                    DB::raw('SERVIS as "SERVIS"'),
                    DB::raw('ALAMAT as "ALAMAT"'),
                    DB::raw('NO_TEL as "NO_TEL"')
                )
                ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
                ->orderBy('NAMA_PANEL')
                ->get()
                ->map(fn ($p) => [
                    'alamat' => $p->ALAMAT ?? $p->alamat ?? '',
                    'noTel' => $p->NO_TEL ?? $p->no_tel ?? '',
                    'id' => $p->ID ?? $p->id,
                    'nama' => $p->NAMA_PANEL ?? $p->nama_panel,
                    'kod' => $p->KOD_PANEL ?? $p->kod_panel,
                    'servis' => $p->SERVIS ?? $p->servis,
                ])
                ->values();
        }

        $alatRequestMap = $this->alatRequestMapFor(
            $penyelenggaraan->map(fn ($r) => $r->ID ?? $r->id)->filter()->values()->all()
        );

        // All kategori (incl. deleted) so saved assessments still show their names; the modal only lists active ones.
        $kategoriSelenggara = DB::connection('oracle')
            ->table('KATEGORI_SELENGGARA')
            ->select(
                DB::raw('ID as "ID"'),
                DB::raw('KATEGORI_NAME as "KATEGORI_NAME"'),
                DB::raw('STATUS_DATA as "STATUS_DATA"')
            )
            ->orderBy('KATEGORI_NAME')
            ->get();

        return view('pages.penyelenggaraan.penyelenggaraan-list', [
            'kategoriSelenggara' => $kategoriSelenggara,
            'alatRequestMap' => $alatRequestMap,
            'jcKategori' => $jcKategori,
            'canApprovePj' => $isSuperAdmin || $this->hasUserModuleRole($currentUser, 'PENYELENGGARAAN', self::ROLE_PJ),
            'canApproveJurutera' => $isPegawaiJurutera,
            'bengkelPanels' => $bengkelPanels,
            'flowKategori' => self::FLOW_KATEGORI,
            'title' => 'Senarai Penyelenggaraan',
            'penyelenggaraan' => $penyelenggaraan,
            'groupMembersMap' => $groupMembersMap,
            'currentUserId' => $currentUserId,
            'leaderGroupIds' => $leaderGroupIds->toArray(),
            'isStorUser' => $this->isPegawaiStorUser($currentUser),
            'storOnly' => $isStor
                && !$canApplyPenyelenggaraan
                && !$canAcceptPenyelenggaraan
                && !$canConfirmPenyelenggaraan
                && empty($jcKategori)
                && !$isPegawaiJurutera
                && !($isSuperAdmin || $this->hasUserModuleRole($currentUser, 'PENYELENGGARAAN', self::ROLE_PJ))
                && $mekanikGroupIds->isEmpty(),
            'canApplyPenyelenggaraan' => $canApplyPenyelenggaraan,
            'canAcceptPenyelenggaraan' => $canAcceptPenyelenggaraan,
            'canConfirmPenyelenggaraan' => $canConfirmPenyelenggaraan,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }

    // Jobs waiting for an action from the current user (terima, penilaian, pengesahan, kelulusan, sebutharga).
    public function tindakan()
    {
        return view('pages.penyelenggaraan.penyelenggaraan-tindakan', [
            'title' => 'Tindakan Diperlukan',
            'tasks' => \App\Helpers\PenyelenggaraanTindakan::forUser($this->getCurrentUser()),
        ]);
    }

    public function create()
    {
        $currentUser = $this->getCurrentUser();

        if (!$this->canCreatePenyelenggaraan($currentUser)) {
            abort(403, 'Anda tidak mempunyai akses untuk membuat permohonan penyelenggaraan.');
        }

        $isSuperAdmin = $this->isSuperAdminUser($currentUser);

        [$vehicles, $drivers, $jkjgUsers, $kategoriList] = $this->getPenyelenggaraanFormOptions($currentUser, $isSuperAdmin);

        return view('pages.penyelenggaraan.penyelenggaraan-add', [
            'title' => 'Permohonan Penyelenggaraan',
            'vehicles' => $vehicles,
            'drivers' => $drivers,
            'jkjgUsers' => $jkjgUsers,
            'kategoriList' => $kategoriList,
        ]);
    }

    public function edit($id)
    {
        $currentUser = $this->getCurrentUser();
        $isSuperAdmin = $this->isSuperAdminUser($currentUser);

        $penyelenggaraan = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->first();

        if (!$penyelenggaraan) {
            return redirect()
                ->route('penyelenggaraan-list')
                ->with('error', 'Rekod penyelenggaraan tidak dijumpai.');
        }

        $createdBy = $penyelenggaraan->CREATED_BY ?? $penyelenggaraan->created_by ?? null;

        if (!$isSuperAdmin && $createdBy !== session('nostaff')) {
            abort(403, 'Anda tidak mempunyai akses untuk mengemaskini permohonan ini.');
        }

        $status = strtoupper(trim($penyelenggaraan->STATUS ?? $penyelenggaraan->status ?? ''));

        if ($status !== 'PENDING') {
            return redirect()
                ->route('penyelenggaraan-list')
                ->with('error', 'Permohonan ini tidak lagi berstatus pending dan tidak boleh dikemaskini.');
        }

        [$vehicles, $drivers, $jkjgUsers, $kategoriList] = $this->getPenyelenggaraanFormOptions($currentUser, $isSuperAdmin);

        return view('pages.penyelenggaraan.penyelenggaraan-edit', [
            'title' => 'Kemaskini Permohonan Penyelenggaraan',
            'penyelenggaraan' => $penyelenggaraan,
            'vehicles' => $vehicles,
            'drivers' => $drivers,
            'jkjgUsers' => $jkjgUsers,
            'kategoriList' => $kategoriList,
        ]);
    }

    public function update(Request $request, $id)
    {
        $currentUser = $this->getCurrentUser();
        $isSuperAdmin = $this->isSuperAdminUser($currentUser);

        $penyelenggaraan = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->first();

        if (!$penyelenggaraan) {
            return redirect()
                ->route('penyelenggaraan-list')
                ->with('error', 'Rekod penyelenggaraan tidak dijumpai.');
        }

        $createdBy = $penyelenggaraan->CREATED_BY ?? $penyelenggaraan->created_by ?? null;

        if (!$isSuperAdmin && $createdBy !== session('nostaff')) {
            abort(403, 'Anda tidak mempunyai akses untuk mengemaskini permohonan ini.');
        }

        $status = strtoupper(trim($penyelenggaraan->STATUS ?? $penyelenggaraan->status ?? ''));

        if ($status !== 'PENDING') {
            return redirect()
                ->route('penyelenggaraan-list')
                ->with('error', 'Permohonan ini tidak lagi berstatus pending dan tidak boleh dikemaskini.');
        }

        $request->validate([
            'vehicle_id' => 'required',
            'driver_id' => 'required',
            'driver_phone_num' => 'nullable|string|max:30',
            'jkjg_id' => 'required',
            'odometer' => 'required|numeric|min:0',
            'kategori_penyelenggaraan_id' => 'required|exists:oracle.KATEGORI_PENYELENGGARAAN,ID',
            'repair_remark' => 'required|string',
        ], [
            'vehicle_id.required' => 'Sila pilih no plat kenderaan.',
            'driver_id.required' => 'Sila pilih pemandu.',
            'odometer.required' => 'Sila masukkan odometer.',
            'odometer.numeric' => 'Odometer mesti dalam format nombor.',
            'jkjg_id.required' => 'Sila pilih JKJG.',
            'kategori_penyelenggaraan_id.required' => 'Sila pilih jenis permohonan.',
            'kategori_penyelenggaraan_id.exists' => 'Jenis permohonan tidak sah.',
            'repair_remark.required' => 'Sila masukkan keterangan kerosakan.',
        ]);

        $kategoriPenyelenggaraanId = $request->kategori_penyelenggaraan_id;
        $kategoriNama = $this->getKategoriPenyelenggaraanNama($kategoriPenyelenggaraanId);

        if ($kategoriNama === 'BREAKDOWN') {
            $request->validate([
                'location_latitude' => 'required|numeric',
                'location_longitude' => 'required|numeric',
                'location_name' => 'required|string|max:500',
            ], [
                'location_latitude.required' => 'Sila pilih lokasi breakdown pada peta.',
                'location_longitude.required' => 'Sila pilih lokasi breakdown pada peta.',
                'location_name.required' => 'Sila masukkan catatan lokasi breakdown.',
            ]);
        }

        $locationLatitude = $kategoriNama === 'BREAKDOWN'
            ? $request->location_latitude
            : null;

        $locationLongitude = $kategoriNama === 'BREAKDOWN'
            ? $request->location_longitude
            : null;

        $locationName = $kategoriNama === 'BREAKDOWN'
            ? $request->location_name
            : null;

        DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->update([
                'VEHICLE_ID' => $request->vehicle_id,
                'DRIVER_ID' => $request->driver_id,
                'DRIVER_PHONE_NUM' => $request->driver_phone_num,
                'ODOMETER' => $request->odometer,
                'JKJG_ID' => $request->jkjg_id,
                'KATEGORI_PENYELENGGARAAN_ID' => $kategoriPenyelenggaraanId,
                'REPAIR_REMARK' => $request->repair_remark,
                'LOCATION_LATITUDE' => $locationLatitude,
                'LOCATION_LONGITUDE' => $locationLongitude,
                'LOCATION_NAME' => $locationName,
                'UPDATED_BY' => session('nostaff') ?? 'SYSTEM',
                'UPDATED_AT' => now('Asia/Kuala_Lumpur'),
            ]);

        return redirect()
            ->route('penyelenggaraan-list')
            ->with('success', 'Permohonan penyelenggaraan berjaya dikemaskini.');
    }

    public function expirePendingRequests()
    {
        $now = now('Asia/Kuala_Lumpur');
        $cutoff = $now->copy()->setTime(17, 0, 0);

        if ($now->lt($cutoff)) {
            return response()->json([
                'success' => false,
                'message' => 'Proses ini hanya boleh dijalankan selepas pukul 5:00 PM.',
            ]);
        }

        $expired = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->whereRaw("UPPER(STATUS) = 'PENDING'")
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->update([
                'STATUS_DATA' => 'DELETE',
                'UPDATED_BY' => 'SYSTEM',
                'UPDATED_AT' => $now,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Permohonan penyelenggaraan yang masih pending selepas 5:00 PM berjaya dipadam.',
            'expired' => $expired,
        ]);
    }

    public function completePancitRequests()
    {
        $now = now('Asia/Kuala_Lumpur');

        $completed = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->whereRaw("UPPER(STATUS) = 'IN PROGRESS'")
            ->whereIn('KATEGORI_PENYELENGGARAAN_ID', function ($query) {
                $query->select('ID')
                    ->from('KATEGORI_PENYELENGGARAAN')
                    ->whereRaw("UPPER(NAMA_KATEGORI) = 'PANCIT'");
            })
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->update([
                'STATUS' => 'COMPLETED',
                'UPDATED_BY' => 'SYSTEM',
                'UPDATED_AT' => $now,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Permohonan penyelenggaraan PANCIT dalam proses berjaya ditukar ke status selesai.',
            'completed' => $completed,
        ]);
    }

    public function delete($id)
    {
        $currentUser = $this->getCurrentUser();
        $isSuperAdmin = $this->isSuperAdminUser($currentUser);

        $penyelenggaraan = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->first();

        if (!$penyelenggaraan) {
            return back()->with('error', 'Rekod penyelenggaraan tidak dijumpai.');
        }

        $createdBy = $penyelenggaraan->CREATED_BY ?? $penyelenggaraan->created_by ?? null;

        if (!$isSuperAdmin && $createdBy !== session('nostaff')) {
            abort(403, 'Anda tidak mempunyai akses untuk memadam permohonan ini.');
        }

        $affected = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->update([
                'STATUS_DATA' => 'DELETE',
                'UPDATED_BY' => session('nostaff') ?? 'SYSTEM',
                'UPDATED_AT' => now('Asia/Kuala_Lumpur'),
            ]);

        if ($affected === 0) {
            return back()->with('error', 'Tiada rekod aktif dijumpai untuk dipadam.');
        }

        return back()->with('success', 'Permohonan penyelenggaraan berjaya dipadam.');
    }

    public function accept($id)
    {
        $currentUser = $this->getCurrentUser();
        $isSuperAdmin = $this->isSuperAdminUser($currentUser);

        $canAccept = $isSuperAdmin
            || $this->hasUserModuleRole($currentUser, 'PENYELENGGARAAN', 49);

        if (!$canAccept) {
            abort(403, 'Anda tidak mempunyai akses untuk menerima permohonan ini.');
        }

        $penyelenggaraan = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->first();

        if (!$penyelenggaraan) {
            return back()->with('error', 'Rekod penyelenggaraan tidak dijumpai.');
        }

        $status = strtoupper(trim($penyelenggaraan->STATUS ?? $penyelenggaraan->status ?? ''));

        if ($status !== 'PENDING') {
            return back()->with('error', 'Permohonan ini bukan dalam status pending.');
        }

        $kategoriId = $penyelenggaraan->KATEGORI_PENYELENGGARAAN_ID ?? $penyelenggaraan->kategori_penyelenggaraan_id ?? null;
        $kategoriNama = $this->getKategoriPenyelenggaraanNama($kategoriId);

        // Every request is accepted by Pegawai PUSKEB (kaunter) first. Flow kategori then go to Pengesahan
        // for Job Controller assessment; the mechanic is assigned once the Pegawai Jurutera approves.
        $isFlow = $this->isFlowKategori($kategoriNama);

        $requiresPengesahan = $isFlow || in_array($kategoriNama, [
            'BREAKDOWN',
            'SERVIS',
            'PEMBAIKAN_RINGAN',
            'PEMBAIKAN_BERAT',
            'KIMPALAN',
        ]);

        $nextStatus = $requiresPengesahan ? 'PENGESAHAN' : 'IN PROGRESS';

        $affected = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->update([
                'STATUS' => $nextStatus,
                'PENDING_AT' => now('Asia/Kuala_Lumpur'),
                'UPDATED_BY' => session('nostaff') ?? 'SYSTEM',
                'UPDATED_AT' => now('Asia/Kuala_Lumpur'),
            ]);

        if ($affected === 0) {
            return back()->with('error', 'Tiada rekod aktif dijumpai untuk dikemaskini.');
        }

        if (!$isFlow) {
            $this->assignMekanik($id, $kategoriId);
        }

        return back()->with('success', 'Permohonan penyelenggaraan berjaya diterima.');
    }

    public function confirmPengesahan($id)
    {
        $currentUser = $this->getCurrentUser();

        $isSuperAdmin = $this->isSuperAdminUser($currentUser);
        $canConfirmPenyelenggaraan = $isSuperAdmin
            || $this->hasUserModuleRole($currentUser, 'PENYELENGGARAAN', 81);

        if (!$canConfirmPenyelenggaraan) {
            abort(403, 'Hanya Penolong Jurutera boleh mengesahkan permohonan ini.');
        }

        $penyelenggaraan = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->first();

        if (!$penyelenggaraan) {
            return back()->with('error', 'Rekod penyelenggaraan tidak dijumpai.');
        }

        $status = strtoupper(trim($penyelenggaraan->STATUS ?? $penyelenggaraan->status ?? ''));

        if ($status !== 'PENGESAHAN') {
            return back()->with('error', 'Permohonan ini bukan dalam status menunggu pengesahan.');
        }

        $kategoriNama = $this->getKategoriPenyelenggaraanNama(
            $penyelenggaraan->KATEGORI_PENYELENGGARAAN_ID ?? $penyelenggaraan->kategori_penyelenggaraan_id ?? null
        );

        if ($this->isFlowKategori($kategoriNama)) {
            return back()->with('error', 'Sila gunakan butang lulus / tolak untuk kategori ini.');
        }

        $now = now('Asia/Kuala_Lumpur');

        $affected = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->update([
                'STATUS' => 'IN PROGRESS',
                'PENGESAHAN_AT' => $now,
                'UPDATED_BY' => session('nostaff'),
                'UPDATED_AT' => $now,
            ]);

        if ($affected === 0) {
            return back()->with('error', 'Tiada rekod aktif dijumpai untuk disahkan.');
        }

        return back()->with('success', 'Permohonan penyelenggaraan berjaya disahkan.');
    }

    public function markDone(Request $request, $id)
    {
        $currentUser = $this->getCurrentUser();
        $currentUserId = $currentUser->ID ?? $currentUser->id ?? null;
        $isSuperAdmin = $this->isSuperAdminUser($currentUser);

        $penyelenggaraan = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->first();

        if (!$penyelenggaraan) {
            return back()->with('error', 'Rekod penyelenggaraan tidak dijumpai.');
        }

        $status = strtoupper(trim($penyelenggaraan->STATUS ?? $penyelenggaraan->status ?? ''));

        if ($status !== 'IN PROGRESS') {
            return back()->with('error', 'Permohonan ini bukan dalam status dalam proses.');
        }

        $assignment = DB::connection('oracle')
            ->table('PENYELENGGARAAN_ASSIGNMENT')
            ->where('PENYELENGGARAAN_ID', $id)
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->first();

        // Jobs with no internal mechanic (bengkel panel / no mechanic flow) are closed by the Job Controller.
        $kategoriNamaDone = $this->getKategoriPenyelenggaraanNama(
            $penyelenggaraan->KATEGORI_PENYELENGGARAAN_ID ?? $penyelenggaraan->kategori_penyelenggaraan_id ?? null
        );
        $repairMode = strtoupper(trim($penyelenggaraan->REPAIR_MODE ?? $penyelenggaraan->repair_mode ?? ''));
        $isJcOfJob = $this->isFlowKategori($kategoriNamaDone)
            && in_array($this->normKategori($kategoriNamaDone), $this->jcKategoriFor($currentUser), true)
            && ($repairMode === 'BENGKEL_PANEL' || !$assignment);

        if (!$isSuperAdmin && !$isJcOfJob && (!$assignment || !$this->isAssignmentLeader($assignment, $currentUserId))) {
            abort(403, 'Hanya ketua kumpulan atau mekanik yang ditugaskan boleh menandakan selesai.');
        }

        if ($this->hasOpenAlatRequest($id)) {
            return back()->with('error', 'Permintaan alat ganti masih dalam proses. Sahkan alat ganti memuaskan sebelum menandakan selesai.');
        }

        $kategoriNama = $this->getKategoriPenyelenggaraanNama(
            $penyelenggaraan->KATEGORI_PENYELENGGARAAN_ID ?? $penyelenggaraan->kategori_penyelenggaraan_id ?? null
        );

        $breakdownResult = null;
        $towing = null;
        $remarkDone = $request->remark_done;

        if ($kategoriNama === 'BREAKDOWN') {
            // Breakdown: repaired on the spot (remark), or sent to PUSKEB / bengkel panel (towing yes/no).
            $request->validate([
                'breakdown_result' => 'required|in:PEMBAIKAN_TERUS,PUSKEB,BENGKEL_PANEL',
                'remark_done' => 'required|string',
                'towing' => 'required_if:breakdown_result,PUSKEB,BENGKEL_PANEL|nullable|in:Y,N',
            ], [
                'breakdown_result.required' => 'Sila pilih keputusan breakdown.',
                'breakdown_result.in' => 'Keputusan breakdown tidak sah.',
                'remark_done.required' => 'Sila masukkan catatan.',
                'towing.required_if' => 'Sila pilih sama ada towing diperlukan atau tidak.',
                'towing.in' => 'Pilihan towing tidak sah.',
            ]);

            $breakdownResult = $request->breakdown_result;

            $towing = $breakdownResult === 'PEMBAIKAN_TERUS' ? null : $request->towing;
        } else {
            $request->validate([
                'remark_done' => 'required|string',
            ], [
                'remark_done.required' => 'Sila masukkan catatan kerja yang telah dilakukan.',
            ]);
        }

        $now = now('Asia/Kuala_Lumpur');
        $updatedBy = session('nostaff') ?? 'SYSTEM';

        $affected = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->update([
                'STATUS' => 'COMPLETED',
                'REMARK_DONE' => $remarkDone,
                'BREAKDOWN_RESULT' => $breakdownResult,
                'TOWING' => $towing,
                'COMPLETED_AT' => $now,
                'UPDATED_BY' => $updatedBy,
                'UPDATED_AT' => $now,
            ]);

        if ($affected === 0) {
            return back()->with('error', 'Tiada rekod aktif dijumpai untuk dikemaskini.');
        }

        if ($assignment) {
            DB::connection('oracle')
                ->table('PENYELENGGARAAN_ASSIGNMENT')
                ->where('ID', $assignment->ID ?? $assignment->id)
                ->update([
                    'STATUS' => 'COMPLETED',
                    'COMPLETED_AT' => $now,
                    'UPDATED_BY' => $updatedBy,
                    'UPDATED_AT' => $now,
                ]);
        }

        return back()->with('success', 'Permohonan penyelenggaraan berjaya ditandakan selesai.');
    }

    // ---- Job Controller -> Penolong Jurutera -> Pegawai Jurutera flow ----
    // Kimpalan, Aircond, Pembaikan Berat/Ringan and Servis. Breakdown and Pancit keep the old flow.

    private const ROLE_PJ = 81;
    private const ROLE_PEGAWAI_JURUTERA = 101;
    private const ROLE_JC_MEKANIK = 121;
    private const ROLE_JC_WELDING = 122;

    private const FLOW_KATEGORI = ['PEMBAIKAN BERAT', 'PEMBAIKAN RINGAN', 'SERVIS', 'KIMPALAN', 'AIRCOND'];
    private const JC_WELDING_KATEGORI = ['KIMPALAN'];
    private const JC_MEKANIK_KATEGORI = ['PEMBAIKAN BERAT', 'PEMBAIKAN RINGAN', 'SERVIS', 'AIRCOND'];

    private const STATUS_PENGESAHAN_JURUTERA = 'PENGESAHAN JURUTERA';

    private function normKategori($nama)
    {
        return strtoupper(trim(str_replace('_', ' ', (string) $nama)));
    }

    private function isFlowKategori($nama)
    {
        return in_array($this->normKategori($nama), self::FLOW_KATEGORI, true);
    }

    // Kategori names the user may assess as Job Controller (users with both roles get both sets).
    private function jcKategoriFor($user)
    {
        if ($this->isSuperAdminUser($user)) {
            return self::FLOW_KATEGORI;
        }

        $allowed = [];

        if ($this->hasUserModuleRole($user, 'PENYELENGGARAAN', self::ROLE_JC_WELDING)) {
            $allowed = array_merge($allowed, self::JC_WELDING_KATEGORI);
        }

        if ($this->hasUserModuleRole($user, 'PENYELENGGARAAN', self::ROLE_JC_MEKANIK)) {
            $allowed = array_merge($allowed, self::JC_MEKANIK_KATEGORI);
        }

        return array_values(array_unique($allowed));
    }

    // Loads the job and checks it is a flow kategori in the expected status; returns [row, kategoriNama] or a redirect.
    private function loadFlowJob($id, $expectedStatus)
    {
        $row = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->first();

        if (!$row) {
            return [null, null, back()->with('error', 'Rekod penyelenggaraan tidak dijumpai.')];
        }

        $kategoriNama = $this->getKategoriPenyelenggaraanNama(
            $row->KATEGORI_PENYELENGGARAAN_ID ?? $row->kategori_penyelenggaraan_id ?? null
        );

        if (!$this->isFlowKategori($kategoriNama)) {
            return [null, null, back()->with('error', 'Kategori ini tidak menggunakan aliran kelulusan Job Controller.')];
        }

        $status = strtoupper(trim($row->STATUS ?? $row->status ?? ''));

        if ($expectedStatus !== null && $status !== $expectedStatus) {
            return [null, null, back()->with('error', 'Status permohonan telah berubah. Sila muat semula halaman.')];
        }

        return [$row, $kategoriNama, null];
    }

    public function jcAssess(Request $request, $id)
    {
        $currentUser = $this->getCurrentUser();

        [$row, $kategoriNama, $redirect] = $this->loadFlowJob($id, null);

        if ($redirect) {
            return $redirect;
        }

        // Job Controller assesses after Pegawai PUSKEB has accepted (Pengesahan, not yet assessed).
        $rowStatus = strtoupper(trim($row->STATUS ?? $row->status ?? ''));
        $assessed = trim((string) ($row->REPAIR_MODE ?? $row->repair_mode ?? '')) !== '';

        if (!($rowStatus === 'PENGESAHAN' && !$assessed)) {
            return back()->with('error', 'Status permohonan telah berubah. Sila muat semula halaman.');
        }

        if (!in_array($this->normKategori($kategoriNama), $this->jcKategoriFor($currentUser), true)) {
            abort(403, 'Anda tidak mempunyai akses untuk menilai permohonan kategori ini.');
        }

        $request->validate([
            'repair_mode' => 'required|in:INTERNAL,BENGKEL_PANEL',
            'bengkel_panel_id' => 'required_if:repair_mode,BENGKEL_PANEL|nullable|exists:oracle.BENGKEL_PANEL,ID',
            'jc_remark' => 'required|string',
            'jc_kategori_ids' => 'required_if:repair_mode,BENGKEL_PANEL|nullable|array|min:1',
            'jc_kategori_ids.*' => 'integer|exists:oracle.KATEGORI_SELENGGARA,ID',
            'jc_kategori_remark' => 'nullable|string|max:1000',
            'jc_tempoh_hari' => 'required_if:repair_mode,BENGKEL_PANEL|nullable|integer|min:1|max:9999',
        ], [
            'jc_kategori_ids.required_if' => 'Sila pilih sekurang-kurangnya satu kategori.',
            'jc_tempoh_hari.required_if' => 'Sila masukkan tempoh pembaikan.',
            'jc_kategori_ids.required' =>'Sila pilih sekurang-kurangnya satu kategori.',
            'jc_kategori_ids.min' => 'Sila pilih sekurang-kurangnya satu kategori.',
            'jc_kategori_ids.*.exists' => 'Kategori tidak sah.',
            'jc_tempoh_hari.required' => 'Sila masukkan tempoh pembaikan.',
            'jc_tempoh_hari.integer' => 'Tempoh pembaikan mestilah nombor bulat.',
            'jc_tempoh_hari.min' => 'Tempoh pembaikan mestilah sekurang-kurangnya 1 hari.',
            'repair_mode.required' => 'Sila pilih jenis pembaikan.',
            'repair_mode.in' => 'Jenis pembaikan tidak sah.',
            'bengkel_panel_id.required_if' => 'Sila pilih bengkel panel.',
            'bengkel_panel_id.exists' => 'Bengkel panel tidak sah.',
            'jc_remark.required' => 'Sila masukkan penilaian masalah.',
        ]);

        $now = now('Asia/Kuala_Lumpur');
        $by = session('nostaff') ?? 'SYSTEM';

        DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->update([
                'STATUS' => 'PENGESAHAN',
                'REPAIR_MODE' => $request->repair_mode,
                'BENGKEL_PANEL_ID' => $request->repair_mode === 'BENGKEL_PANEL' ? $request->bengkel_panel_id : null,
                'JC_REMARK' => $request->jc_remark,
                'JC_KATEGORI_IDS' => $request->repair_mode === 'BENGKEL_PANEL'
                    ? implode(',', array_map('intval', (array) $request->jc_kategori_ids))
                    : null,
                'JC_KATEGORI_REMARK' => $request->repair_mode === 'BENGKEL_PANEL' ? (trim((string) $request->jc_kategori_remark) ?: null) : null,
                'JC_TEMPOH_HARI' => $request->repair_mode === 'BENGKEL_PANEL' ? (int) $request->jc_tempoh_hari : null,
                'JC_BY' => $by,
                'JC_AT' => $now,
                'PENDING_AT' => $now,
                'UPDATED_BY' => $by,
                'UPDATED_AT' => $now,
            ]);

        return back()->with('success', 'Penilaian dihantar kepada Penolong Jurutera untuk pengesahan.');
    }

    public function pjDecision(Request $request, $id)
    {
        $currentUser = $this->getCurrentUser();

        if (!$this->isSuperAdminUser($currentUser)
            && !$this->hasUserModuleRole($currentUser, 'PENYELENGGARAAN', self::ROLE_PJ)) {
            abort(403, 'Hanya Penolong Jurutera boleh membuat keputusan ini.');
        }

        [$row, , $redirect] = $this->loadFlowJob($id, 'PENGESAHAN');

        if ($redirect) {
            return $redirect;
        }

        if (trim((string) ($row->REPAIR_MODE ?? $row->repair_mode ?? '')) === '') {
            return back()->with('error', 'Permohonan ini belum dinilai oleh Job Controller.');
        }

        return $this->decide($request, $id, $row, 'PJ', self::STATUS_PENGESAHAN_JURUTERA);
    }

    public function masterDecision(Request $request, $id)
    {
        $currentUser = $this->getCurrentUser();

        if (!$this->isSuperAdminUser($currentUser)
            && !$this->hasUserModuleRole($currentUser, 'PENYELENGGARAAN', self::ROLE_PEGAWAI_JURUTERA)) {
            abort(403, 'Hanya Pegawai Jurutera boleh meluluskan arahan kerja.');
        }

        [$row, , $redirect] = $this->loadFlowJob($id, self::STATUS_PENGESAHAN_JURUTERA);

        if ($redirect) {
            return $redirect;
        }

        return $this->decide($request, $id, $row, 'JURUTERA', 'IN PROGRESS');
    }

    // ---- Sebutharga from the bengkel panel luar: only the Penolong Jurutera may approve ----

    private function assertCanDecideSebutHarga(): void
    {
        $currentUser = $this->getCurrentUser();

        if (!$this->isSuperAdminUser($currentUser)
            && !$this->hasUserModuleRole($currentUser, 'PENYELENGGARAAN', self::ROLE_PJ)) {
            abort(403, 'Hanya Penolong Jurutera boleh meluluskan sebutharga.');
        }
    }

    // Sebutharga (items, total, jangka siap) shown in the approval dialog.
    public function sebutHargaShow($id)
    {
        $this->assertCanDecideSebutHarga();

        $row = DB::connection('oracle')->table('PENYELENGGARAAN_VEHICLE')->where('ID', $id)->first();
        $row = $row ? array_change_key_case((array) $row, CASE_LOWER) : null;

        if (!$row || empty($row['sh_submitted_at'])) {
            return response()->json(['message' => 'Sebutharga tidak dijumpai.'], 404);
        }

        $items = DB::connection('oracle')->table('PENYELENGGARAAN_SEBUT_HARGA')
            ->where('PENYELENGGARAAN_VEHICLE_ID', $id)->orderBy('ID')->get()
            ->map(function ($i) {
                $i = array_change_key_case((array) $i, CASE_LOWER);

                return [
                    'alat_ganti' => $i['alat_ganti'],
                    'tempoh_jaminan' => $i['tempoh_jaminan'],
                    'unit' => (int) $i['unit'],
                    'harga_seunit' => (float) $i['harga_seunit'],
                    'harga' => (float) $i['harga'],
                ];
            })->values();

        return response()->json([
            'items' => $items,
            'jumlah' => (float) $row['sh_jumlah'],
            'jangka_siap' => $row['sh_jangka_siap'] ? \Carbon\Carbon::parse($row['sh_jangka_siap'])->format('d/m/Y') : null,
            'status' => strtoupper((string) ($row['sh_status'] ?? 'MENUNGGU')),
            'no' => $row['sh_no'] ?? null,
            'tarikh' => $row['sh_submitted_at'] ? \Carbon\Carbon::parse($row['sh_submitted_at'])->format('d/m/Y H:i') : null,
        ]);
    }

    public function sebutHargaDecision(Request $request, $id)
    {
        $this->assertCanDecideSebutHarga();

        $request->validate([
            'decision' => 'required|in:approve,deny',
            'remark_reject' => 'required_if:decision,deny|nullable|string|max:1000',
        ], [
            'decision.required' => 'Sila pilih keputusan.',
            'remark_reject.required_if' => 'Sila masukkan sebab penolakan.',
        ]);

        $row = DB::connection('oracle')->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->whereRaw("UPPER(STATUS) IN ('IN PROGRESS', 'IN_PROGRESS', 'DALAM PROSES')")
            ->first();
        $row = $row ? array_change_key_case((array) $row, CASE_LOWER) : null;

        if (!$row || empty($row['sh_submitted_at'])) {
            return back()->with('error', 'Sebutharga tidak dijumpai.');
        }

        if (strtoupper((string) ($row['sh_status'] ?? 'MENUNGGU')) !== 'MENUNGGU') {
            return back()->with('error', 'Sebutharga ini sudah diputuskan.');
        }

        $approve = $request->decision === 'approve';

        DB::connection('oracle')->table('PENYELENGGARAAN_VEHICLE')->where('ID', $id)->update([
            'SH_STATUS' => $approve ? 'LULUS' : 'DITOLAK',
            'SH_DECIDED_BY' => session('nostaff') ?? 'SYSTEM',
            'SH_DECIDED_AT' => now('Asia/Kuala_Lumpur'),
            'SH_REMARK' => $approve ? null : $request->remark_reject,
        ]);

        return back()->with('success', $approve
            ? 'Sebutharga diluluskan.'
            : 'Sebutharga ditolak. Bengkel boleh menghantar semula.');
    }

    // Shared approve / deny step. Approve by PJ also generates the arahan kerja number.
    private function decide(Request $request, $id, $row, $stage, $nextStatus)
    {
        $request->validate([
            'decision' => 'required|in:approve,deny',
            'remark_reject' => 'required_if:decision,deny|nullable|string',
        ], [
            'decision.required' => 'Sila pilih keputusan.',
            'remark_reject.required_if' => 'Sila masukkan sebab penolakan.',
        ]);

        $now = now('Asia/Kuala_Lumpur');
        $by = session('nostaff') ?? 'SYSTEM';

        if ($request->decision === 'deny') {
            DB::connection('oracle')
                ->table('PENYELENGGARAAN_VEHICLE')
                ->where('ID', $id)
                ->update([
                    'STATUS' => 'CANCELLED',
                    'REMARK_REJECT' => $request->remark_reject,
                    'REJECTED_BY' => $by,
                    'REJECTED_AT' => $now,
                    'REJECTED_STAGE' => $stage,
                    'UPDATED_BY' => $by,
                    'UPDATED_AT' => $now,
                ]);

            return back()->with('success', 'Permohonan ditolak dan dipindahkan ke tab Batal.');
        }

        $update = [
            'STATUS' => $nextStatus,
            'UPDATED_BY' => $by,
            'UPDATED_AT' => $now,
        ];

        if ($stage === 'PJ') {
            $update['PJ_BY'] = $by;
            $update['PJ_AT'] = $now;
            $update['PENGESAHAN_AT'] = $now;
        } else {
            // Arahan kerja is issued once, when the request moves from pending to dalam proses.
            $existing = $row->NO_ARAHAN_KERJA ?? $row->no_arahan_kerja ?? null;
            $update['NO_ARAHAN_KERJA'] = $existing ?: \App\Helpers\NoKerjaHelper::next();
            $update['JURUTERA_BY'] = $by;
            $update['JURUTERA_AT'] = $now;
        }

        DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->update($update);

        if ($stage === 'JURUTERA') {
            $this->assignMekanik(
                $id,
                $row->KATEGORI_PENYELENGGARAAN_ID ?? $row->kategori_penyelenggaraan_id ?? null
            );

            return back()->with('success', 'Arahan kerja diluluskan. Permohonan kini dalam proses.');
        }

        return back()->with('success', 'Permohonan diluluskan dan dihantar kepada Pegawai Jurutera.');
    }

    // Searchable alat ganti list for the Job Controller's info panel.
    // Arahan Kerja PDF for an approved bengkel-panel job (details as saved after the Pegawai Jurutera's kelulusan).
    public function arahanKerjaPdf($id)
    {
        $this->getCurrentUser();

        $job = \App\Helpers\ArahanKerjaPdf::load($id);
        abort_unless($job, 404, 'Arahan kerja tidak dijumpai.');

        return \App\Helpers\ArahanKerjaPdf::download($job);
    }

    // Full active alat ganti list (with stock) for the mekanik request modal. Loaded on demand,
    // not embedded in the list page (thousands of rows slowed every page load).
    public function alatGantiOptions()
    {
        $this->getCurrentUser();

        $items = DB::connection('oracle')
            ->table('ALAT_GANTI')
            ->select(DB::raw('ID as "ID"'), DB::raw('NAME as "NAME"'), DB::raw('QUANTITY as "QUANTITY"'))
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->orderBy('NAME')
            ->get()
            ->map(fn ($a) => ['id' => $a->ID ?? $a->id, 'name' => $a->NAME ?? $a->name, 'stok' => (int) ($a->QUANTITY ?? $a->quantity ?? 0)])
            ->values();

        return response()->json($items);
    }

    public function alatGantiSearch(Request $request)
    {
        $currentUser = $this->getCurrentUser();

        if (empty($this->jcKategoriFor($currentUser))) {
            abort(403, 'Anda tidak mempunyai akses.');
        }

        $q = strtoupper(trim((string) $request->query('q', '')));

        $query = DB::connection('oracle')
            ->table('ALAT_GANTI')
            ->select(
                DB::raw('ID as "ID"'),
                DB::raw('NAME as "NAME"'),
                DB::raw('QUANTITY as "QUANTITY"')
            )
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'");

        if ($q !== '') {
            $query->whereRaw('UPPER(NAME) LIKE ?', ['%' . $q . '%']);
        }

        $items = $query
            ->orderBy('NAME')
            ->limit(50)
            ->get()
            ->map(fn ($r) => [
                'id' => $r->ID ?? $r->id,
                'name' => $r->NAME ?? $r->name,
                'quantity' => (int) ($r->QUANTITY ?? $r->quantity ?? 0),
            ]);

        return response()->json($items);
    }

    // ---- Alat ganti request: Mekanik leader -> Pegawai Stor -> leader confirms -> Selesai ----

    private const ALAT_OPEN_STATUSES = ['DIMINTA', 'DITERIMA', 'SEDIA'];

    // The Oracle driver returns lower-case column names; normalise a row to upper-case properties.
    private function upperRow($row)
    {
        return $row ? (object) array_change_key_case((array) $row, CASE_UPPER) : null;
    }

    private function isPegawaiStorUser($user)
    {
        if ($this->isSuperAdminUser($user)) {
            return true;
        }

        $roleId = $this->pegawaiStorRoleId();

        return $roleId && $this->hasUserModuleRole($user, 'PENYELENGGARAAN', $roleId);
    }

    // The role is created from the user-management screen as "PEGAWAI STOR", so look it up by name.
    private function pegawaiStorRoleId()
    {
        static $roleId = false;

        if ($roleId === false) {
            $roleId = DB::connection('oracle')
                ->table('ROLES')
                ->whereRaw("UPPER(TRIM(NAME)) = 'PEGAWAI STOR'")
                ->value('ID');
        }

        return $roleId ? (int) $roleId : null;
    }

    private function pegawaiStorUserIds()
    {
        $roleId = $this->pegawaiStorRoleId();

        if (!$roleId) {
            return [];
        }

        return DB::connection('oracle')
            ->table('USERS')
            ->whereNotNull('MODULE_ROLE')
            ->get()
            ->filter(fn ($u) => $this->hasUserModuleRole($u, 'PENYELENGGARAAN', $roleId))
            ->map(fn ($u) => $u->ID ?? $u->id)
            ->values()
            ->all();
    }

    private function notifyUsers(array $userIds, $title, $message, $url)
    {
        foreach (array_unique(array_filter($userIds)) as $userId) {
            DB::connection('oracle')->table('NOTIFIKASI')->insert([
                'USER_ID' => $userId,
                'TITLE' => $title,
                'MESSAGE' => $message,
                'URL' => $url,
                'IS_READ' => 'N',
                'CREATED_AT' => now('Asia/Kuala_Lumpur'),
            ]);
        }
    }

    private function logAlatEvent($requestId, $event, $remark = null)
    {
        DB::connection('oracle')->table('PNY_ALAT_REQUEST_LOG')->insert([
            'REQUEST_ID' => $requestId,
            'EVENT' => $event,
            'REMARK' => $remark,
            'EVENT_BY' => session('nostaff') ?? 'SYSTEM',
            'EVENT_AT' => now('Asia/Kuala_Lumpur'),
        ]);
    }

    private function canActAsJobLeader($penyelenggaraanId, $user)
    {
        if ($this->isSuperAdminUser($user)) {
            return true;
        }

        $assignment = DB::connection('oracle')
            ->table('PENYELENGGARAAN_ASSIGNMENT')
            ->where('PENYELENGGARAAN_ID', $penyelenggaraanId)
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->first();

        return $assignment && $this->isAssignmentLeader($assignment, $user->ID ?? $user->id ?? null);
    }

    private function hasOpenAlatRequest($penyelenggaraanId)
    {
        return DB::connection('oracle')
            ->table('PNY_ALAT_REQUEST')
            ->where('PENYELENGGARAAN_ID', $penyelenggaraanId)
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->whereIn('STATUS', self::ALAT_OPEN_STATUSES)
            ->exists();
    }

    // Latest alat ganti request (with items) per job, keyed by penyelenggaraan id.
    private function alatRequestMapFor($penyelenggaraanIds)
    {
        if (empty($penyelenggaraanIds)) {
            return collect();
        }

        try {
            $requests = DB::connection('oracle')
                ->table('PNY_ALAT_REQUEST')
                ->select(
                    DB::raw('ID as "ID"'),
                    DB::raw('PENYELENGGARAAN_ID as "PENYELENGGARAAN_ID"'),
                    DB::raw('STATUS as "STATUS"'),
                    DB::raw('ROUND_NO as "ROUND_NO"'),
                    DB::raw('REMARK_REQUEST as "REMARK_REQUEST"'),
                    DB::raw('REMARK_SATISFY as "REMARK_SATISFY"')
                )
                ->whereIn('PENYELENGGARAAN_ID', $penyelenggaraanIds)
                ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
                ->orderBy('ID')
                ->get();

            $requests = $requests->map(fn ($r) => $this->upperRow($r));

            if ($requests->isEmpty()) {
                return collect();
            }

            $items = DB::connection('oracle')
                ->table('PNY_ALAT_REQUEST_ITEM as i')
                ->leftJoin('ALAT_GANTI as a', 'a.ID', '=', 'i.ALAT_GANTI_ID')
                ->select(
                    DB::raw('i.REQUEST_ID as "REQUEST_ID"'),
                    DB::raw('a.NAME as "NAME"'),
                    DB::raw('i.QUANTITY as "QUANTITY"')
                )
                ->whereIn('i.REQUEST_ID', $requests->pluck('ID')->all())
                ->get()
                ->map(fn ($i) => $this->upperRow($i))
                ->groupBy('REQUEST_ID');

            // Every item requested for the job, across all its requests (quantities combined).
            $allItems = [];

            foreach ($requests as $r) {
                foreach ($items[$r->ID] ?? collect() as $i) {
                    $name = $i->NAME ?? '-';
                    $allItems[$r->PENYELENGGARAAN_ID][$name] = ($allItems[$r->PENYELENGGARAAN_ID][$name] ?? 0) + (int) $i->QUANTITY;
                }
            }

            // Later requests of the same job overwrite earlier ones, so the latest wins.
            return $requests->mapWithKeys(function ($r) use ($items, $allItems) {
                return [$r->PENYELENGGARAAN_ID => [
                    'all_items' => collect($allItems[$r->PENYELENGGARAAN_ID] ?? [])
                        ->map(fn ($qty, $name) => ['name' => $name, 'qty' => $qty])
                        ->values()
                        ->all(),
                    'id' => $r->ID,
                    'status' => strtoupper(trim($r->STATUS)),
                    'round' => (int) $r->ROUND_NO,
                    'remark' => $r->REMARK_REQUEST,
                    'remark_satisfy' => $r->REMARK_SATISFY,
                    'items' => ($items[$r->ID] ?? collect())
                        ->map(fn ($i) => ['name' => $i->NAME, 'qty' => (int) $i->QUANTITY])
                        ->values()
                        ->all(),
                ]];
            });
        } catch (\Throwable $e) {
            report($e);

            return collect();
        }
    }

    public function alatRequestStore(Request $request, $id)
    {
        $currentUser = $this->getCurrentUser();

        $job = DB::connection('oracle')->table('PENYELENGGARAAN_VEHICLE')->where('ID', $id)->first();

        if (!$job || strtoupper(trim($job->STATUS ?? $job->status ?? '')) !== 'IN PROGRESS') {
            return back()->with('error', 'Permohonan ini bukan dalam status dalam proses.');
        }

        if (!$this->canActAsJobLeader($id, $currentUser)) {
            abort(403, 'Hanya ketua kumpulan atau mekanik yang ditugaskan boleh memohon alat ganti.');
        }

        $request->validate([
            'items' => 'required|string',
            'remark_request' => 'nullable|string|max:2000',
        ], ['items.required' => 'Sila pilih sekurang-kurangnya satu alat ganti.']);

        $rows = json_decode($request->items, true);
        $items = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $alatId = (int) ($row['id'] ?? 0);
            $qty = (int) ($row['qty'] ?? 0);

            if ($alatId > 0 && $qty > 0) {
                $items[$alatId] = ($items[$alatId] ?? 0) + $qty;
            }
        }

        if (empty($items)) {
            return back()->with('error', 'Sila pilih alat ganti dan masukkan kuantiti yang sah.');
        }

        $validIds = DB::connection('oracle')
            ->table('ALAT_GANTI')
            ->whereIn('ID', array_keys($items))
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->count();

        if ($validIds !== count($items)) {
            return back()->with('error', 'Alat ganti yang dipilih tidak sah.');
        }

        $now = now('Asia/Kuala_Lumpur');
        $nostaff = session('nostaff') ?? 'SYSTEM';

        // An open request for this job gets the new items combined into it instead of a second request.
        $open = DB::connection('oracle')
            ->table('PNY_ALAT_REQUEST')
            ->where('PENYELENGGARAAN_ID', $id)
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->whereIn('STATUS', self::ALAT_OPEN_STATUSES)
            ->orderByDesc('ID')
            ->first();

        $open = $this->upperRow($open);

        if ($open) {
            DB::connection('oracle')->transaction(function () use ($open, $items, $request, $now, $nostaff) {
                $requestId = $open->ID ?? $open->id;

                foreach ($items as $alatId => $qty) {
                    $existing = DB::connection('oracle')
                        ->table('PNY_ALAT_REQUEST_ITEM')
                        ->where('REQUEST_ID', $requestId)
                        ->where('ALAT_GANTI_ID', $alatId)
                        ->first();

                    $existing = $this->upperRow($existing);

                    if ($existing) {
                        DB::connection('oracle')
                            ->table('PNY_ALAT_REQUEST_ITEM')
                            ->where('ID', $existing->ID ?? $existing->id)
                            ->update(['QUANTITY' => ((int) ($existing->QUANTITY ?? $existing->quantity)) + $qty]);
                    } else {
                        DB::connection('oracle')->table('PNY_ALAT_REQUEST_ITEM')->insert([
                            'REQUEST_ID' => $requestId,
                            'ALAT_GANTI_ID' => $alatId,
                            'QUANTITY' => $qty,
                            'CREATED_AT' => $now,
                        ]);
                    }
                }

                $oldRemark = trim((string) ($open->REMARK_REQUEST ?? ''));
                $newRemark = trim((string) $request->remark_request);
                $remark = $oldRemark !== '' && $newRemark !== '' ? $oldRemark . "\n" . $newRemark : ($oldRemark . $newRemark);

                // New items need Pegawai Stor's attention again.
                DB::connection('oracle')->table('PNY_ALAT_REQUEST')->where('ID', $requestId)->update([
                    'STATUS' => 'DIMINTA',
                    'REMARK_REQUEST' => $remark !== '' ? $remark : null,
                    'UPDATED_BY' => $nostaff,
                    'UPDATED_AT' => $now,
                ]);

                $this->logAlatEvent($requestId, 'DITAMBAH', $newRemark !== '' ? $newRemark : null);
            });

            $noPlatAdd = DB::connection('oracle')->table('VEHICLE')->where('ID', $job->VEHICLE_ID ?? $job->vehicle_id)->value('NO_PLAT');

            $this->notifyUsers(
                $this->pegawaiStorUserIds(),
                'Tambahan permintaan alat ganti',
                'Alat ganti tambahan diminta untuk kenderaan ' . ($noPlatAdd ?: '-') . '. Permintaan digabungkan dengan yang sedia ada.',
                route('penyelenggaraan-alat-request-list')
            );

            return back()->with('success', 'Alat ganti tambahan telah digabungkan dengan permintaan sedia ada.');
        }

        DB::connection('oracle')->transaction(function () use ($id, $items, $request, $currentUser, $now, $nostaff) {
            $requestId = DB::connection('oracle')->table('PNY_ALAT_REQUEST')->insertGetId([
                'PENYELENGGARAAN_ID' => $id,
                'STATUS' => 'DIMINTA',
                'ROUND_NO' => 1,
                'REMARK_REQUEST' => $request->remark_request,
                'REQUESTED_USER_ID' => $currentUser->ID ?? $currentUser->id ?? null,
                'REQUESTED_BY' => $nostaff,
                'REQUESTED_AT' => $now,
                'STATUS_DATA' => 'ACTIVE',
                'CREATED_AT' => $now,
                'CREATED_BY' => $nostaff,
            ], 'ID');

            foreach ($items as $alatId => $qty) {
                DB::connection('oracle')->table('PNY_ALAT_REQUEST_ITEM')->insert([
                    'REQUEST_ID' => $requestId,
                    'ALAT_GANTI_ID' => $alatId,
                    'QUANTITY' => $qty,
                    'CREATED_AT' => $now,
                ]);
            }

            $this->logAlatEvent($requestId, 'DIMINTA', $request->remark_request);
        });

        $noPlat = DB::connection('oracle')->table('VEHICLE')->where('ID', $job->VEHICLE_ID ?? $job->vehicle_id)->value('NO_PLAT');

        $this->notifyUsers(
            $this->pegawaiStorUserIds(),
            'Permintaan alat ganti baharu',
            'Permintaan alat ganti untuk kenderaan ' . ($noPlat ?: '-') . ' menunggu tindakan anda.',
            route('penyelenggaraan-alat-request-list')
        );

        return back()->with('success', 'Permintaan alat ganti berjaya dihantar kepada Pegawai Stor.');
    }

    public function alatRequestSatisfy(Request $request, $requestId)
    {
        $currentUser = $this->getCurrentUser();

        $alat = $this->upperRow(DB::connection('oracle')->table('PNY_ALAT_REQUEST')->where('ID', $requestId)->first());

        if (!$alat || strtoupper(trim($alat->STATUS ?? '')) !== 'SEDIA') {
            return back()->with('error', 'Alat ganti belum sedia untuk disahkan.');
        }

        $jobId = $alat->PENYELENGGARAAN_ID;

        if (!$this->canActAsJobLeader($jobId, $currentUser)) {
            abort(403, 'Hanya ketua kumpulan atau mekanik yang ditugaskan boleh mengesahkan alat ganti.');
        }

        $request->validate([
            'satisfied' => 'required|in:Y,N',
            'remark_satisfy' => 'required_if:satisfied,N|nullable|string|max:2000',
        ], [
            'satisfied.required' => 'Sila pilih sama ada alat ganti memuaskan.',
            'remark_satisfy.required_if' => 'Sila masukkan catatan kenapa alat ganti tidak memuaskan.',
        ]);

        $now = now('Asia/Kuala_Lumpur');
        $nostaff = session('nostaff') ?? 'SYSTEM';
        $satisfied = $request->satisfied === 'Y';

        $update = [
            'SATISFIED' => $request->satisfied,
            'REMARK_SATISFY' => $satisfied ? null : $request->remark_satisfy,
            'SATISFIED_BY' => $nostaff,
            'SATISFIED_AT' => $now,
            'UPDATED_BY' => $nostaff,
            'UPDATED_AT' => $now,
        ];

        if ($satisfied) {
            $update['STATUS'] = 'SELESAI';
        } else {
            // Unsatisfactory: goes back to Pegawai Stor and the flow repeats.
            $update['STATUS'] = 'DIMINTA';
            $update['ROUND_NO'] = ((int) ($alat->ROUND_NO ?? 1)) + 1;
        }

        DB::connection('oracle')->table('PNY_ALAT_REQUEST')->where('ID', $requestId)->update($update);

        $this->logAlatEvent($requestId, $satisfied ? 'MEMUASKAN' : 'TIDAK_MEMUASKAN', $satisfied ? null : $request->remark_satisfy);

        if (!$satisfied) {
            $this->notifyUsers(
                $this->pegawaiStorUserIds(),
                'Alat ganti tidak memuaskan',
                'Alat ganti dikembalikan: ' . $request->remark_satisfy,
                route('penyelenggaraan-alat-request-list')
            );

            return back()->with('success', 'Catatan dihantar. Pegawai Stor akan menyediakan semula alat ganti.');
        }

        return back()->with('success', 'Alat ganti disahkan memuaskan. Anda boleh tandakan kerja selesai.');
    }

    public function alatRequestList()
    {
        $currentUser = $this->getCurrentUser();

        if (!$this->isPegawaiStorUser($currentUser)) {
            abort(403, 'Anda tidak mempunyai akses.');
        }

        $requests = DB::connection('oracle')
            ->table('PNY_ALAT_REQUEST as r')
            ->join('PENYELENGGARAAN_VEHICLE as pv', 'pv.ID', '=', 'r.PENYELENGGARAAN_ID')
            ->leftJoin('VEHICLE as v', 'v.ID', '=', 'pv.VEHICLE_ID')
            ->leftJoin('USERS as u', 'u.NOSTAFF', '=', 'r.REQUESTED_BY')
            ->select(
                DB::raw('r.ID as "ID"'),
                DB::raw('r.STATUS as "STATUS"'),
                DB::raw('r.ROUND_NO as "ROUND_NO"'),
                DB::raw('r.REMARK_REQUEST as "REMARK_REQUEST"'),
                DB::raw('r.REMARK_SATISFY as "REMARK_SATISFY"'),
                DB::raw('r.REQUESTED_AT as "REQUESTED_AT"'),
                DB::raw('v.NO_PLAT as "NO_PLAT"'),
                DB::raw('pv.NO_ARAHAN_KERJA as "NO_ARAHAN_KERJA"'),
                DB::raw('u.NAMA as "REQUESTED_NAMA"')
            )
            ->whereRaw("UPPER(r.STATUS_DATA) = 'ACTIVE'")
            ->orderByDesc('r.ID')
            ->limit(300)
            ->get()
            ->map(fn ($r) => $this->upperRow($r));

        $items = DB::connection('oracle')
            ->table('PNY_ALAT_REQUEST_ITEM as i')
            ->leftJoin('ALAT_GANTI as a', 'a.ID', '=', 'i.ALAT_GANTI_ID')
            ->select(
                DB::raw('i.REQUEST_ID as "REQUEST_ID"'),
                DB::raw('a.NAME as "NAME"'),
                DB::raw('a.QUANTITY as "STOK"'),
                DB::raw('i.QUANTITY as "QUANTITY"')
            )
            ->whereIn('i.REQUEST_ID', $requests->pluck('ID')->all() ?: [0])
            ->get()
            ->map(fn ($i) => $this->upperRow($i))
            ->groupBy('REQUEST_ID');

        return view('pages.penyelenggaraan.penyelenggaraan-alat-request-list', [
            'title' => 'Permintaan Alat Ganti',
            'requests' => $requests,
            'items' => $items,
        ]);
    }

    // Pegawai Stor marks the request ready straight away (no separate "terima" step).
    public function alatRequestReady($requestId)
    {
        return $this->storStep($requestId, ['DIMINTA', 'DITERIMA'], 'SEDIA', 'Alat ganti ditanda sedia. Ketua mekanik telah dimaklumkan.');
    }

    private function storStep($requestId, $from, $to, $successMessage)
    {
        $currentUser = $this->getCurrentUser();

        if (!$this->isPegawaiStorUser($currentUser)) {
            abort(403, 'Hanya Pegawai Stor boleh melakukan tindakan ini.');
        }

        $alat = $this->upperRow(DB::connection('oracle')->table('PNY_ALAT_REQUEST')->where('ID', $requestId)->first());

        if (!$alat || !in_array(strtoupper(trim($alat->STATUS ?? '')), (array) $from, true)) {
            return back()->with('error', 'Status permintaan telah berubah. Sila muat semula halaman.');
        }

        $now = now('Asia/Kuala_Lumpur');
        $nostaff = session('nostaff') ?? 'SYSTEM';

        $update = ['STATUS' => $to, 'UPDATED_BY' => $nostaff, 'UPDATED_AT' => $now];

        if ($to === 'DITERIMA') {
            $update['RECEIVED_BY'] = $nostaff;
            $update['RECEIVED_AT'] = $now;
        } else {
            $update['READY_BY'] = $nostaff;
            $update['READY_AT'] = $now;
        }

        DB::connection('oracle')->table('PNY_ALAT_REQUEST')->where('ID', $requestId)->update($update);

        $this->logAlatEvent($requestId, $to);

        if ($to === 'SEDIA') {
            $noPlat = DB::connection('oracle')
                ->table('PENYELENGGARAAN_VEHICLE as pv')
                ->leftJoin('VEHICLE as v', 'v.ID', '=', 'pv.VEHICLE_ID')
                ->where('pv.ID', $alat->PENYELENGGARAAN_ID)
                ->value('v.NO_PLAT');

            $this->notifyUsers(
                [$alat->REQUESTED_USER_ID],
                'Alat ganti sedia',
                'Alat ganti untuk kenderaan ' . ($noPlat ?: '-') . ' sudah sedia. Sila sahkan sama ada memuaskan.',
                route('penyelenggaraan-list')
            );
        }

        return back()->with('success', $successMessage);
    }

    public function notifikasiOpen($id)
    {
        $currentUser = $this->getCurrentUser();

        $row = DB::connection('oracle')
            ->table('NOTIFIKASI')
            ->where('ID', $id)
            ->where('USER_ID', $currentUser->ID ?? $currentUser->id)
            ->first();

        $row = $this->upperRow($row);

        if (!$row) {
            return redirect()->route('penyelenggaraan-list');
        }

        DB::connection('oracle')->table('NOTIFIKASI')->where('ID', $id)->update([
            'IS_READ' => 'Y',
            'READ_AT' => now('Asia/Kuala_Lumpur'),
        ]);

        return redirect($row->URL ?? $row->url ?: route('penyelenggaraan-list'));
    }

    public function notifikasiReadAll()
    {
        $currentUser = $this->getCurrentUser();

        DB::connection('oracle')
            ->table('NOTIFIKASI')
            ->where('USER_ID', $currentUser->ID ?? $currentUser->id)
            ->where('IS_READ', 'N')
            ->update(['IS_READ' => 'Y', 'READ_AT' => now('Asia/Kuala_Lumpur')]);

        return back();
    }

    private function isAssignmentLeader($assignment, $currentUserId)
    {
        if (!$currentUserId) {
            return false;
        }

        $assignmentType = strtoupper(trim($assignment->ASSIGNMENT_TYPE ?? $assignment->assignment_type ?? ''));

        if ($assignmentType === 'INDIVIDUAL') {
            $assignedUserId = $assignment->USER_ID ?? $assignment->user_id ?? null;

            return $assignedUserId && (string) $assignedUserId === (string) $currentUserId;
        }

        if ($assignmentType === 'GROUP') {
            $groupId = $assignment->GROUP_ID ?? $assignment->group_id ?? null;

            if (!$groupId) {
                return false;
            }

            return DB::connection('oracle')
                ->table('MEKANIK_GROUP_MEMBER')
                ->where('GROUP_ID', $groupId)
                ->where('USER_ID', $currentUserId)
                ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
                ->whereRaw("UPPER(IS_LEADER) = 'Y'")
                ->exists();
        }

        return false;
    }

    public function store(Request $request)
    {
        $currentUser = $this->getCurrentUser();

        if (!$this->canCreatePenyelenggaraan($currentUser)) {
            abort(403, 'Anda tidak mempunyai akses untuk membuat permohonan penyelenggaraan.');
        }

        $currentUserId = $currentUser->ID ?? $currentUser->id ?? null;
        $isSuperAdmin = $this->isSuperAdminUser($currentUser);

        $request->validate([
            'vehicle_id' => 'required',
            'driver_id' => 'required',
            'driver_phone_num' => 'nullable|string|max:30',
            'jkjg_id' => 'required',
            'odometer' => 'required|numeric|min:0',
            'kategori_penyelenggaraan_id' => 'required|exists:oracle.KATEGORI_PENYELENGGARAAN,ID',
            'repair_remark' => 'required|string',
        ], [
            'vehicle_id.required' => 'Sila pilih no plat kenderaan.',
            'driver_id.required' => 'Sila pilih pemandu.',
            'odometer.required' => 'Sila masukkan odometer.',
            'odometer.numeric' => 'Odometer mesti dalam format nombor.',
            'jkjg_id.required' => 'Sila pilih JKJG.',
            'kategori_penyelenggaraan_id.required' => 'Sila pilih jenis permohonan.',
            'kategori_penyelenggaraan_id.exists' => 'Jenis permohonan tidak sah.',
            'repair_remark.required' => 'Sila masukkan keterangan kerosakan.',
        ]);

        $kategoriPenyelenggaraanId = $request->kategori_penyelenggaraan_id;
        $kategoriNama = $this->getKategoriPenyelenggaraanNama($kategoriPenyelenggaraanId);

        if ($kategoriNama === 'BREAKDOWN') {
            $request->validate([
                'location_latitude' => 'required|numeric',
                'location_longitude' => 'required|numeric',
                'location_name' => 'required|string|max:500',
            ], [
                'location_latitude.required' => 'Sila pilih lokasi breakdown pada peta.',
                'location_longitude.required' => 'Sila pilih lokasi breakdown pada peta.',
                'location_name.required' => 'Sila masukkan catatan lokasi breakdown.',
            ]);
        }

        $locationLatitude = $kategoriNama === 'BREAKDOWN'
            ? $request->location_latitude
            : null;

        $locationLongitude = $kategoriNama === 'BREAKDOWN'
            ? $request->location_longitude
            : null;

        $locationName = $kategoriNama === 'BREAKDOWN'
            ? $request->location_name
            : null;

        DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->insert([
                'VEHICLE_ID' => $request->vehicle_id,
                'DRIVER_ID' => $request->driver_id,
                'DRIVER_PHONE_NUM' => $request->driver_phone_num,
                'ODOMETER' => $request->odometer,
                'JKJG_ID' => $request->jkjg_id,
                'KATEGORI_PENYELENGGARAAN_ID' => $kategoriPenyelenggaraanId,
                'REPAIR_REMARK' => $request->repair_remark,
                'LOCATION_LATITUDE' => $locationLatitude,
                'LOCATION_LONGITUDE' => $locationLongitude,
                'LOCATION_NAME' => $locationName,
                'STATUS' => 'PENDING',
                'STATUS_DATA' => 'ACTIVE',
                'CREATED_BY' => session('nostaff') ?? 'SYSTEM',
                'CREATED_AT' => now('Asia/Kuala_Lumpur'),
            ]);
    
        return redirect()
            ->route('penyelenggaraan-list')
            ->with('success', 'Permohonan penyelenggaraan berjaya dihantar.');
    }

    private function getPenyelenggaraanFormOptions($currentUser, $isSuperAdmin)
    {
        $currentUserId = $currentUser->ID ?? $currentUser->id ?? null;

        $vehicleQuery = DB::connection('oracle')
            ->table('VEHICLE as v')
            ->select(
                DB::raw('v.ID as "ID"'),
                DB::raw('v.NO_PLAT as "NO_PLAT"'),
                DB::raw('v.JENIS_KENDERAAN as "JENIS_KENDERAAN"'),
                DB::raw('v.BUATAN as "BUATAN"'),
                DB::raw('v.MODEL as "MODEL"'),
                DB::raw('v.LOKASI_PENEMPATAN as "LOKASI_PENEMPATAN"')
            )
            ->whereRaw("UPPER(v.STATUS_DATA) = 'ACTIVE'")
            ->whereNotNull('v.NO_PLAT');

        if (!$isSuperAdmin) {
            $vehicleQuery->join('PENGAWAS_VEHICLE as p', function ($join) use ($currentUserId) {
                $join->on('p.VEHICLE_ID', '=', 'v.ID')
                    ->where('p.USER_ID', '=', $currentUserId)
                    ->whereRaw("UPPER(p.STATUS_DATA) = 'ACTIVE'");
            });
        }

        $vehicles = $vehicleQuery
            ->orderBy('v.NO_PLAT')
            ->get();

        $drivers = DB::connection('oracle')
            ->table('USERS as u')
            ->select(
                DB::raw('u.ID as "ID"'),
                DB::raw('u.NOSTAFF as "NOSTAFF"'),
                DB::raw('u.NAMA as "NAMA"'),
                DB::raw('u.JABATAN as "JABATAN"'),
                DB::raw('u.MODULE_ROLE as "MODULE_ROLE"')
            )
            ->whereNotNull('u.MODULE_ROLE')
            ->whereRaw("
                (
                    JSON_EXISTS(u.MODULE_ROLE, '$[*]?(@.module == \"PENYELENGGARAAN\" && @.role == 65)')
                    OR
                    JSON_EXISTS(u.MODULE_ROLE, '$[*]?(@.module == \"PENYELENGGARAAN\" && @.role == \"65\")')
                )
            ")
            ->orderBy('u.NAMA')
            ->get();

        $jkjgUsers = DB::connection('oracle')
            ->table('USERS as u')
            ->select(
                DB::raw('u.ID as "ID"'),
                DB::raw('u.NOSTAFF as "NOSTAFF"'),
                DB::raw('u.NAMA as "NAMA"'),
                DB::raw('u.JABATAN as "JABATAN"'),
                DB::raw('u.MODULE_ROLE as "MODULE_ROLE"')
            )
            ->whereNotNull('u.MODULE_ROLE')
            ->whereRaw("
                (
                    JSON_EXISTS(u.MODULE_ROLE, '$[*]?(@.module == \"PENYELENGGARAAN\" && @.role == 66)')
                    OR
                    JSON_EXISTS(u.MODULE_ROLE, '$[*]?(@.module == \"PENYELENGGARAAN\" && @.role == \"66\")')
                )
            ")
            ->orderBy('u.NAMA')
            ->get();

        $kategoriList = DB::connection('oracle')
            ->table('KATEGORI_PENYELENGGARAAN')
            ->select(
                DB::raw('ID as "ID"'),
                DB::raw('NAMA_KATEGORI as "NAMA_KATEGORI"')
            )
            ->orderBy('NAMA_KATEGORI')
            ->get();

        return [$vehicles, $drivers, $jkjgUsers, $kategoriList];
    }

    private function getKategoriPenyelenggaraanNama($kategoriId)
    {
        if (!$kategoriId) {
            return '';
        }

        $nama = DB::connection('oracle')
            ->table('KATEGORI_PENYELENGGARAAN')
            ->where('ID', $kategoriId)
            ->value('NAMA_KATEGORI');

        return strtoupper(trim($nama ?? ''));
    }

    private function getCurrentUser()
{
    $nostaff = session('nostaff');

    if (!$nostaff) {
        abort(403, 'Sila log masuk semula.');
    }

    $user = DB::connection('oracle')
        ->table('USERS')
        ->where('NOSTAFF', $nostaff)
        ->first();

    if (!$user) {
        abort(403, 'Akaun tidak dijumpai.');
    }

    return $user;
}

private function hasUserModuleRole($user, $moduleName, $roleId)
{
    $moduleRole = json_decode($user->MODULE_ROLE ?? $user->module_role ?? '[]', true);

    if (!is_array($moduleRole)) {
        return false;
    }

    $moduleName = strtoupper(trim($moduleName));
    $roleId = (int) $roleId;

    foreach ($moduleRole as $item) {
        $module = strtoupper(trim($item['module'] ?? ''));
        $role = (int) ($item['role'] ?? 0);

        if ($module === $moduleName && $role === $roleId) {
            return true;
        }
    }

    return false;
}

private function canCreatePenyelenggaraan($user)
{
    return $this->hasUserModuleRole($user, 'SUPERADMIN', 1)
        || $this->hasUserModuleRole($user, 'PENYELENGGARAAN', 48);
}

private function isSuperAdminUser($user)
{
    return $this->hasUserModuleRole($user, 'SUPERADMIN', 1);
}

// SERVICE/BREAKDOWN/WELDING are worked on by a MEKANIK_GROUP; MAINTENANCE goes to one mekanik.
private const MEKANIK_GROUP_CATEGORIES = ['SERVICE', 'BREAKDOWN', 'WELDING'];
private const MEKANIK_INDIVIDUAL_CATEGORIES = ['MAINTENANCE'];

private function assignMekanik($penyelenggaraanId, $kategoriId)
{
    if (!$kategoriId) {
        return;
    }

    $kategori = DB::connection('oracle')
        ->table('KATEGORI_PENYELENGGARAAN')
        ->where('ID', $kategoriId)
        ->first();

    if (!$kategori) {
        return;
    }

    $mekanikCategory = strtoupper(trim($kategori->MEKANIK_CATEGORY ?? $kategori->mekanik_category ?? ''));
    $isMekanikFlow = strtoupper(trim($kategori->IS_MEKANIK_FLOW ?? $kategori->is_mekanik_flow ?? '')) === 'Y';

    if (!$mekanikCategory || !$isMekanikFlow) {
        return;
    }

    $alreadyAssigned = DB::connection('oracle')
        ->table('PENYELENGGARAAN_ASSIGNMENT')
        ->where('PENYELENGGARAAN_ID', $penyelenggaraanId)
        ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
        ->exists();

    if ($alreadyAssigned) {
        return;
    }

    if (in_array($mekanikCategory, self::MEKANIK_GROUP_CATEGORIES)) {
        $groupIds = DB::connection('oracle')
            ->table('MEKANIK_GROUP')
            ->select(DB::raw('ID as "ID"'))
            ->where('CATEGORY_CODE', $mekanikCategory)
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->get()
            ->map(fn ($g) => $g->ID ?? $g->id ?? null)
            ->filter()
            ->values();

        $groupId = $this->pickLeastBusyGroup($groupIds);

        if ($groupId) {
            $this->createMekanikAssignment($penyelenggaraanId, $mekanikCategory, 'GROUP', $groupId, null);
        }

        return;
    }

    if (in_array($mekanikCategory, self::MEKANIK_INDIVIDUAL_CATEGORIES)) {
        $userIds = DB::connection('oracle')
            ->table('MEKANIK_INDIVIDUAL_POOL as pool')
            ->select(DB::raw('pool.USER_ID as "USER_ID"'))
            ->where('pool.CATEGORY_CODE', $mekanikCategory)
            ->whereRaw("UPPER(pool.STATUS_DATA) = 'ACTIVE'")
            ->whereRaw("UPPER(pool.AUTO_ASSIGN_ENABLED) = 'Y'")
            ->get()
            ->map(fn ($u) => $u->USER_ID ?? $u->user_id ?? null)
            ->filter()
            ->values();

        $userId = $this->pickLeastBusyMekanik($userIds);

        if ($userId) {
            $this->createMekanikAssignment($penyelenggaraanId, $mekanikCategory, 'INDIVIDUAL', null, $userId);
        }
    }
}

private function pickLeastBusyGroup($groupIds)
{
    $groupIds = collect($groupIds)->filter()->values();

    if ($groupIds->isEmpty()) {
        return null;
    }

    $workload = DB::connection('oracle')
        ->table('PENYELENGGARAAN_ASSIGNMENT')
        ->select(
            DB::raw('GROUP_ID as "GROUP_ID"'),
            DB::raw('COUNT(*) as "OPEN_COUNT"')
        )
        ->whereIn('GROUP_ID', $groupIds->toArray())
        ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
        ->whereRaw("UPPER(STATUS) NOT IN ('COMPLETED', 'CANCELLED')")
        ->groupBy('GROUP_ID')
        ->get()
        ->mapWithKeys(fn ($row) => [
            ($row->GROUP_ID ?? $row->group_id) => (int) ($row->OPEN_COUNT ?? $row->open_count ?? 0),
        ]);

    return $groupIds->sortBy(fn ($id) => $workload[$id] ?? 0)->first();
}

private function pickLeastBusyMekanik($userIds)
{
    $userIds = collect($userIds)->filter()->values();

    if ($userIds->isEmpty()) {
        return null;
    }

    $workload = DB::connection('oracle')
        ->table('PENYELENGGARAAN_ASSIGNMENT')
        ->select(
            DB::raw('USER_ID as "USER_ID"'),
            DB::raw('COUNT(*) as "OPEN_COUNT"')
        )
        ->whereIn('USER_ID', $userIds->toArray())
        ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
        ->whereRaw("UPPER(STATUS) NOT IN ('COMPLETED', 'CANCELLED')")
        ->groupBy('USER_ID')
        ->get()
        ->mapWithKeys(fn ($row) => [
            ($row->USER_ID ?? $row->user_id) => (int) ($row->OPEN_COUNT ?? $row->open_count ?? 0),
        ]);

    return $userIds->sortBy(fn ($id) => $workload[$id] ?? 0)->first();
}

private function createMekanikAssignment($penyelenggaraanId, $mekanikCategory, $assignmentType, $groupId, $userId)
{
    $now = now('Asia/Kuala_Lumpur');
    $assignedBy = session('nostaff') ?? 'SYSTEM';

    DB::connection('oracle')
        ->table('PENYELENGGARAAN_ASSIGNMENT')
        ->insert([
            'PENYELENGGARAAN_ID' => $penyelenggaraanId,
            'CATEGORY_CODE' => $mekanikCategory,
            'ASSIGNMENT_TYPE' => $assignmentType,
            'GROUP_ID' => $groupId,
            'USER_ID' => $userId,
            'STATUS' => 'ASSIGNED',
            'ASSIGNED_AT' => $now,
            'ASSIGNED_BY' => $assignedBy,
            'STATUS_DATA' => 'ACTIVE',
            'CREATED_BY' => $assignedBy,
            'CREATED_AT' => $now,
        ]);
}
}