<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class BengkelPortalController extends Controller
{
    public function showLogin()
    {
        if (session()->has('bengkel_account_id') && !session()->has('user_id')) {
            return redirect()->route('bengkel-portal');
        }

        return view('pages.auth.bengkel-signin', ['title' => 'Log Masuk Bengkel Panel Luar']);
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:100',
            'password' => 'required|string|max:255',
        ], [
            'username.required' => 'Sila masukkan nama pengguna.',
            'password.required' => 'Sila masukkan kata laluan.',
        ]);

        $account = DB::connection('oracle')
            ->table('BENGKEL_PANEL_ACCOUNT as a')
            ->join('BENGKEL_PANEL as p', 'p.ID', '=', 'a.BENGKEL_PANEL_ID')
            ->whereRaw('UPPER(a.USERNAME) = ?', [strtoupper(trim($request->username))])
            ->select('a.id', 'a.bengkel_panel_id', 'a.username', 'a.password', 'a.status_data',
                'a.must_change_password', 'p.nama_panel', 'p.status_data as panel_status')
            ->first();

        // Same message for unknown user / wrong password / inactive, so nothing is leaked.
        $valid = $account
            && Hash::check($request->password, $account->password)
            && strtoupper((string) $account->status_data) === 'ACTIVE'
            && strtoupper((string) $account->panel_status) !== 'DELETED'
            && strtoupper((string) $account->panel_status) !== 'INACTIVE';

        if (!$valid) {
            return back()->withErrors(['login' => 'Nama pengguna atau kata laluan salah.'])->withInput($request->only('username'));
        }

        // Start from a clean session so a staff login (or a Mod Ujian impersonation) in the same browser
        // can never leak into the bengkel session.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        session([
            'bengkel_account_id' => $account->id,
            'bengkel_panel_id'   => $account->bengkel_panel_id,
            'bengkel_username'   => $account->username,
            'bengkel_nama'       => $account->nama_panel,
        ]);

        DB::connection('oracle')->table('BENGKEL_PANEL_ACCOUNT')
            ->where('ID', $account->id)
            ->update(['LAST_LOGIN_AT' => now('Asia/Kuala_Lumpur')]);

        return redirect()->route('bengkel-portal');
    }

    public function portal()
    {
        return redirect()->route('bengkel-penyelenggaraan');
    }

    /**
     * Read-only list of the jobs (Dalam Proses and Selesai) assigned to the logged-in bengkel.
     */
    public function penyelenggaraanList()
    {
        $panelId = session('bengkel_panel_id');

        $rows = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE as pv')
            ->leftJoin('VEHICLE as v', 'v.ID', '=', 'pv.VEHICLE_ID')
            ->leftJoin('KATEGORI_PENYELENGGARAAN as kp', 'kp.ID', '=', 'pv.KATEGORI_PENYELENGGARAAN_ID')
            ->where('pv.BENGKEL_PANEL_ID', $panelId)
            ->whereRaw("UPPER(pv.REPAIR_MODE) = 'BENGKEL_PANEL'")
            ->whereRaw("UPPER(pv.STATUS_DATA) = 'ACTIVE'")
            ->whereRaw("UPPER(pv.STATUS) IN ('IN PROGRESS', 'IN_PROGRESS', 'DALAM PROSES', 'COMPLETED', 'COMPLETE', 'SELESAI')")
            ->select(
                DB::raw('pv.STATUS as "STATUS"'),
                DB::raw('pv.COMPLETED_AT as "COMPLETED_AT"'),
                DB::raw('pv.ID as "ID"'),
                DB::raw('pv.NO_ARAHAN_KERJA as "NO_ARAHAN_KERJA"'),
                DB::raw('pv.JC_KATEGORI_IDS as "JC_KATEGORI_IDS"'),
                DB::raw('pv.JC_TEMPOH_HARI as "JC_TEMPOH_HARI"'),
                DB::raw('pv.JC_KATEGORI_REMARK as "JC_KATEGORI_REMARK"'),
                DB::raw('pv.JC_REMARK as "JC_REMARK"'),
                DB::raw('pv.REPAIR_REMARK as "REPAIR_REMARK"'),
                DB::raw('pv.ODOMETER as "ODOMETER"'),
                DB::raw('pv.JURUTERA_AT as "JURUTERA_AT"'),
                DB::raw('pv.BENGKEL_ACCEPTED_AT as "BENGKEL_ACCEPTED_AT"'),
                DB::raw('pv.SH_JUMLAH as "SH_JUMLAH"'),
                DB::raw('pv.SH_JANGKA_SIAP as "SH_JANGKA_SIAP"'),
                DB::raw('pv.SH_SUBMITTED_AT as "SH_SUBMITTED_AT"'),
                DB::raw('pv.SH_STATUS as "SH_STATUS"'),
                DB::raw('pv.SH_REMARK as "SH_REMARK"'),
                DB::raw('pv.SH_NO as "SH_NO"'),
                DB::raw('kp.NAMA_KATEGORI as "KATEGORI_NAMA"'),
                DB::raw('v.NO_PLAT as "NO_PLAT"'),
                DB::raw('v.BUATAN as "BUATAN"'),
                DB::raw('v.MODEL as "MODEL"'),
                DB::raw('v.JENIS_KENDERAAN as "JENIS_KENDERAAN"')
            )
            ->orderByDesc('pv.ID')
            ->get()
            // The Oracle driver lowercases column names; the view reads them in uppercase.
            ->map(fn ($r) => (object) array_change_key_case((array) $r, CASE_UPPER));

        // Latest allowed Jangka Siap per job: Tempoh (Hari) in working days from the Terima date.
        $holidays = $this->holidayDates();
        $rows->each(function ($r) use ($holidays) {
            $r->MAX_SIAP = ($r->BENGKEL_ACCEPTED_AT && $r->JC_TEMPOH_HARI)
                ? $this->addWorkingDays(\Carbon\Carbon::parse($r->BENGKEL_ACCEPTED_AT), (int) $r->JC_TEMPOH_HARI, $holidays)->toDateString()
                : null;
        });

        // Kategori selenggara the Job Controller picked are stored as comma-separated ids.
        $kategoriNames = DB::connection('oracle')
            ->table('KATEGORI_SELENGGARA')
            ->get()
            ->mapWithKeys(function ($k) {
                $k = array_change_key_case((array) $k, CASE_LOWER);

                return [(string) $k['id'] => $k['kategori_name']];
            });

        $items = DB::connection('oracle')
            ->table('PENYELENGGARAAN_SEBUT_HARGA')
            ->whereIn('PENYELENGGARAAN_VEHICLE_ID', $rows->pluck('ID')->all() ?: [0])
            ->orderBy('ID')
            ->get()
            ->map(fn ($i) => array_change_key_case((array) $i, CASE_LOWER))
            ->groupBy('penyelenggaraan_vehicle_id')
            ->map(fn ($g) => $g->map(fn ($i) => [
                'alat_ganti' => $i['alat_ganti'],
                'tempoh_jaminan' => $i['tempoh_jaminan'],
                'unit' => (int) $i['unit'],
                'harga_seunit' => (float) $i['harga_seunit'],
            ])->values());

        return view('pages.bengkel-portal.penyelenggaraan-list', [
            'title' => 'Senarai Penyelenggaraan',
            'rows' => $rows,
            'kategoriNames' => $kategoriNames,
            'shItems' => $items,
        ]);
    }

    /** Active public holiday dates (Y-m-d => true), national and state scopes. */
    private function holidayDates(): array
    {
        return DB::connection('oracle')
            ->table('PUBLIC_HOLIDAY')
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->select(DB::raw("TO_CHAR(HOLIDAY_DATE, 'YYYY-MM-DD') as d"))
            ->get()
            ->mapWithKeys(fn ($r) => [array_change_key_case((array) $r, CASE_LOWER)['d'] => true])
            ->all();
    }

    /** The date that is $days working days after $from (Sat/Sun and public holidays do not count). */
    private function addWorkingDays(\Carbon\Carbon $from, int $days, array $holidays): \Carbon\Carbon
    {
        $date = $from->copy()->startOfDay();
        $guard = 0;
        while ($days > 0 && $guard++ < 3660) {
            $date->addDay();
            if (!$date->isWeekend() && !isset($holidays[$date->toDateString()])) {
                $days--;
            }
        }

        return $date;
    }

    /** The job, only if it is an active, in-progress bengkel-panel job assigned to the logged-in bengkel. */
    private function ownJob($id)
    {
        return DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->where('BENGKEL_PANEL_ID', session('bengkel_panel_id'))
            ->whereRaw("UPPER(REPAIR_MODE) = 'BENGKEL_PANEL'")
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->whereRaw("UPPER(STATUS) IN ('IN PROGRESS', 'IN_PROGRESS', 'DALAM PROSES')")
            ->first();
    }

    // The bengkel prints the Arahan Kerja to attach to its invoice (own jobs only).
    public function arahanKerjaPdf($id)
    {
        abort_unless($this->ownJobAnyStatus($id), 404, 'Arahan kerja tidak dijumpai.');

        $job = \App\Helpers\ArahanKerjaPdf::load($id);
        abort_unless($job, 404, 'Arahan kerja tidak dijumpai.');

        return \App\Helpers\ArahanKerjaPdf::download($job);
    }

    private function ownJobAnyStatus($id)
    {
        return DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->where('BENGKEL_PANEL_ID', session('bengkel_panel_id'))
            ->exists();
    }

    public function terima($id)
    {
        $job = $this->ownJob($id);
        if (!$job) {
            return response()->json(['message' => 'Kerja tidak dijumpai.'], 404);
        }

        DB::connection('oracle')->table('PENYELENGGARAAN_VEHICLE')
            ->where('ID', $id)
            ->whereNull('BENGKEL_ACCEPTED_AT')
            ->update([
                'BENGKEL_ACCEPTED_AT' => now('Asia/Kuala_Lumpur'),
                'BENGKEL_ACCEPTED_BY' => session('bengkel_username'),
            ]);

        return response()->json(['ok' => true]);
    }

    public function sebutHarga(Request $request, $id)
    {
        $job = $this->ownJob($id);
        if (!$job) {
            return response()->json(['message' => 'Kerja tidak dijumpai.'], 404);
        }
        $job = (object) array_change_key_case((array) $job, CASE_UPPER);
        if (!$job->BENGKEL_ACCEPTED_AT) {
            return response()->json(['message' => 'Sila terima kerja ini terlebih dahulu.'], 422);
        }
        if (strtoupper((string) ($job->SH_STATUS ?? '')) === 'LULUS') {
            return response()->json(['message' => 'Sebutharga telah diluluskan dan tidak boleh diubah.'], 422);
        }

        $data = $request->validate([
            'items' => 'required|array|min:1|max:100',
            'items.*.alat_ganti' => 'required|string|max:255',
            'items.*.tempoh_jaminan' => 'required|integer|min:0|max:600',
            'items.*.unit' => 'required|integer|min:1|max:100000',
            'items.*.harga_seunit' => 'required|numeric|min:0|max:99999999',
            'jangka_siap' => 'required|date|after_or_equal:today',
        ], [
            'items.required' => 'Sila masukkan sekurang-kurangnya satu item.',
            'items.*.alat_ganti.required' => 'Alat ganti wajib diisi.',
            'items.*.tempoh_jaminan.required' => 'Tempoh jaminan (bulan) wajib diisi.',
            'items.*.unit.required' => 'Unit wajib diisi.',
            'items.*.unit.min' => 'Unit mestilah sekurang-kurangnya 1.',
            'items.*.harga_seunit.required' => 'Harga seunit wajib diisi.',
            'jangka_siap.required' => 'Jangka kenderaan siap wajib diisi.',
            'jangka_siap.after_or_equal' => 'Jangka kenderaan siap tidak boleh sebelum hari ini.',
        ]);

        // Jangka siap cannot exceed Tempoh (Hari) set by the Job Controller, counted from the Terima date.
        if ($job->JC_TEMPOH_HARI) {
            $maxSiap = $this->addWorkingDays(\Carbon\Carbon::parse($job->BENGKEL_ACCEPTED_AT), (int) $job->JC_TEMPOH_HARI, $this->holidayDates());
            if (\Carbon\Carbon::parse($data['jangka_siap'])->startOfDay()->gt($maxSiap)) {
                $msg = 'Jangka kenderaan siap tidak boleh melebihi tempoh ' . $job->JC_TEMPOH_HARI
                    . ' hari bekerja (' . $maxSiap->format('d/m/Y') . ').';

                return response()->json(['message' => $msg, 'errors' => ['jangka_siap' => [$msg]]], 422);
            }
        }

        $total = 0;
        $rows = [];
        foreach ($data['items'] as $it) {
            // Price is always recomputed server-side (unit x harga seunit).
            $harga = round((int) $it['unit'] * (float) $it['harga_seunit'], 2);
            $total += $harga;
            $rows[] = [
                'PENYELENGGARAAN_VEHICLE_ID' => $id,
                'ALAT_GANTI' => trim($it['alat_ganti']),
                'TEMPOH_JAMINAN' => (int) $it['tempoh_jaminan'],
                'UNIT' => (int) $it['unit'],
                'HARGA_SEUNIT' => (float) $it['harga_seunit'],
                'HARGA' => $harga,
            ];
        }

        // No sebutharga "<round>-IV<nnn>": nnn is fixed for the job; round goes up only when a rejected one is sent again.
        $ivNo = $job->SH_IV_NO ? (int) $job->SH_IV_NO : null;
        $round = max(1, (int) ($job->SH_ROUND ?? 0));
        if ($ivNo && strtoupper((string) ($job->SH_STATUS ?? '')) === 'DITOLAK') {
            $round++;
        }

        for ($attempt = 1; ; $attempt++) {
            try {
                DB::connection('oracle')->transaction(function () use ($id, $rows, $total, $data, $ivNo, $round) {
                    // New sebutharga: take the next counting number (unique index guards against two sending at once).
                    $iv = $ivNo ?: ((int) DB::connection('oracle')->table('PENYELENGGARAAN_VEHICLE')->max('SH_IV_NO')) + 1;

                    DB::connection('oracle')->table('PENYELENGGARAAN_SEBUT_HARGA')
                        ->where('PENYELENGGARAAN_VEHICLE_ID', $id)->delete();
                    DB::connection('oracle')->table('PENYELENGGARAAN_SEBUT_HARGA')->insert($rows);
                    DB::connection('oracle')->table('PENYELENGGARAAN_VEHICLE')->where('ID', $id)->update([
                        'SH_JUMLAH' => round($total, 2),
                        'SH_JANGKA_SIAP' => $data['jangka_siap'],
                        // Tarikh sebutharga = the moment the bengkel sends it.
                        'SH_SUBMITTED_AT' => now('Asia/Kuala_Lumpur'),
                        'SH_IV_NO' => $iv,
                        'SH_ROUND' => $round,
                        'SH_NO' => $round . '-IV' . str_pad((string) $iv, 3, '0', STR_PAD_LEFT),
                        // (Re)submission always goes back to waiting for the Penolong Jurutera.
                        'SH_STATUS' => 'MENUNGGU',
                        'SH_DECIDED_BY' => null,
                        'SH_DECIDED_AT' => null,
                        'SH_REMARK' => null,
                    ]);
                });
                break;
            } catch (\Illuminate\Database\QueryException $e) {
                if ($ivNo || $attempt >= 5) {
                    throw $e;
                }
            }
        }

        return response()->json(['ok' => true]);
    }

    public function logout(Request $request)
    {
        // Super admin testing as a bengkel: log out only returns to the original staff account.
        if ($request->session()->has('impersonate_bengkel')) {
            return app(ImpersonateController::class)->stop($request);
        }

        $request->session()->forget(['bengkel_account_id', 'bengkel_panel_id', 'bengkel_username', 'bengkel_nama']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('bengkel-login')->with('success', 'Anda telah log keluar.');
    }
}
