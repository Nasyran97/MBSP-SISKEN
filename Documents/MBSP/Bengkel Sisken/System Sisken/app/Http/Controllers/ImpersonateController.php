<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ImpersonateController extends Controller
{
    public function start(Request $request)
    {
        $this->ensureRealUserIsSuperAdmin();

        $targetNostaff = trim((string) $request->input('nostaff'));

        if ($targetNostaff === '') {
            return back()->with('impersonate_error', 'Sila masukkan No Staf.');
        }

        $target = DB::connection('oracle')
            ->table('users')
            ->where('nostaff', $targetNostaff)
            ->first();

        if (!$target) {
            return back()->with('impersonate_error', 'Akaun No Staf tersebut tidak dijumpai.');
        }

        $this->rememberOriginal($request);

        // Coming from a bengkel luar impersonation: drop the bengkel session first.
        $request->session()->forget(self::BENGKEL_KEYS);

        session([
            'user_id' => $target->id,
            'nostaff' => $target->nostaff,
            'nama'    => $target->nama,
            'email'   => $target->email,
        ]);

        return back()->with(
            'impersonate_success',
            'Kini menyemak sistem sebagai No Staf ' . $target->nostaff . ' (' . $target->nama . ').'
        );
    }

    // Switch to a bengkel panel luar account (opens the bengkel portal as that workshop).
    public function startBengkel(Request $request)
    {
        $this->ensureRealUserIsSuperAdmin();

        $account = DB::connection('oracle')
            ->table('BENGKEL_PANEL_ACCOUNT as a')
            ->join('BENGKEL_PANEL as p', 'p.ID', '=', 'a.BENGKEL_PANEL_ID')
            ->where('a.ID', (int) $request->input('account_id'))
            ->whereRaw("UPPER(a.STATUS_DATA) = 'ACTIVE'")
            ->whereRaw("UPPER(NVL(p.STATUS_DATA, 'ACTIVE')) NOT IN ('DELETED', 'INACTIVE')")
            ->select('a.id', 'a.bengkel_panel_id', 'a.username', 'p.nama_panel')
            ->first();

        if (!$account) {
            return back()->with('impersonate_error', 'Akaun bengkel tidak dijumpai atau tidak aktif.');
        }

        $account = (object) array_change_key_case((array) $account, CASE_LOWER);

        $this->rememberOriginal($request);

        // Bengkel portal and menu treat "bengkel_account_id and no user_id" as a bengkel session.
        $request->session()->forget(['user_id', 'nostaff', 'nama', 'email']);

        session([
            'bengkel_account_id' => $account->id,
            'bengkel_panel_id'   => $account->bengkel_panel_id,
            'bengkel_username'   => $account->username,
            'bengkel_nama'       => $account->nama_panel,
            'impersonate_bengkel' => true,
        ]);

        return redirect()->route('bengkel-penyelenggaraan')
            ->with('impersonate_success', 'Kini menyemak sebagai bengkel ' . $account->nama_panel . ' (' . $account->username . ').');
    }

    public function stop(Request $request)
    {
        $original = $request->session()->get('impersonate_original');

        if (!$original) {
            return back();
        }

        $wasBengkel = $request->session()->has('impersonate_bengkel');

        $request->session()->forget(self::BENGKEL_KEYS);

        session([
            'user_id' => $original['user_id'],
            'nostaff' => $original['nostaff'],
            'nama'    => $original['nama'],
            'email'   => $original['email'],
        ]);

        $request->session()->forget('impersonate_original');

        // The bengkel portal is not available to staff, so go back to the staff side instead of back().
        $redirect = $wasBengkel ? redirect()->route('penyelenggaraan-list') : back();

        return $redirect->with('impersonate_success', 'Kembali ke akaun asal.');
    }

    private const BENGKEL_KEYS = ['bengkel_account_id', 'bengkel_panel_id', 'bengkel_username', 'bengkel_nama', 'impersonate_bengkel'];

    private function rememberOriginal(Request $request): void
    {
        if (!$request->session()->has('impersonate_original')) {
            $request->session()->put('impersonate_original', [
                'user_id' => session('user_id'),
                'nostaff' => session('nostaff'),
                'nama'    => session('nama'),
                'email'   => session('email'),
            ]);
        }
    }

    private function ensureRealUserIsSuperAdmin()
    {
        $original = session('impersonate_original');
        $realNostaff = $original['nostaff'] ?? session('nostaff');

        if (!$realNostaff) {
            abort(403, 'Sila log masuk semula.');
        }

        $realUser = DB::connection('oracle')
            ->table('users')
            ->where('nostaff', $realNostaff)
            ->first();

        if (!$realUser) {
            abort(403, 'Akaun tidak dijumpai.');
        }

        $moduleRole = json_decode($realUser->module_role ?? $realUser->MODULE_ROLE ?? '[]', true);
        $isSuperAdmin = false;

        if (is_array($moduleRole)) {
            foreach ($moduleRole as $item) {
                $module = strtoupper(trim($item['module'] ?? ''));
                $role = (int) ($item['role'] ?? 0);

                if ($module === 'SUPERADMIN' && $role === 1) {
                    $isSuperAdmin = true;
                    break;
                }
            }
        }

        if (!$isSuperAdmin) {
            abort(403, 'Hanya SUPERADMIN dibenarkan menukar akaun ujian.');
        }
    }
}
