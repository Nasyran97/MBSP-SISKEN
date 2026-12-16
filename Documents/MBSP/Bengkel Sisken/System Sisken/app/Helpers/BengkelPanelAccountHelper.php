<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class BengkelPanelAccountHelper
{
    /**
     * Username = first word in full + first letter of every other word, uppercase.
     *   "AF Mutiara Venture"        -> AFMV
     *   "AWS Jaya Motors Sdn Bhd"   -> AWSJMSB
     * A numeric suffix is added only if the result is already taken.
     * Falls back to the KOD_PANEL (or "BENGKEL{id}") when the name has no usable characters.
     */
    public static function makeUsername(object $panel, ?int $exceptPanelId = null): string
    {
        $nama = (string) ($panel->nama_panel ?? '');
        $nama = preg_replace("/['’`]/u", '', $nama);                 // Ali's -> Alis
        $nama = preg_replace('/[^A-Za-z0-9\s]/', ' ', $nama);        // "&", "(", ".", "-" act as word breaks
        $words = preg_split('/\s+/', trim($nama), -1, PREG_SPLIT_NO_EMPTY);

        if ($words) {
            $base = strtoupper(array_shift($words));
            foreach ($words as $w) {
                $base .= strtoupper($w[0]);
            }
        } else {
            $kod = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($panel->kod_panel ?? '')));
            $base = $kod !== '' ? $kod : 'BENGKEL' . ($panel->id ?? '');
        }

        $username = $base;
        $i = 2;

        while (self::usernameTaken($username, $exceptPanelId)) {
            $username = $base . $i++;
        }

        return $username;
    }

    private static function usernameTaken(string $username, ?int $exceptPanelId): bool
    {
        $q = DB::table('bengkel_panel_account')->whereRaw('UPPER(USERNAME) = ?', [strtoupper($username)]);

        if ($exceptPanelId !== null) {
            $q->where('bengkel_panel_id', '!=', $exceptPanelId);
        }

        return $q->exists();
    }

    /**
     * 10 random characters, no look-alikes (0/O, 1/l/I), guaranteed upper + lower + digit.
     */
    public static function makePassword(int $length = 10): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnpqrstuvwxyz';
        $digit = '23456789';
        $all = $upper . $lower . $digit;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digit[random_int(0, strlen($digit) - 1)],
        ];

        while (count($chars) < $length) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        shuffle($chars);

        return implode('', $chars);
    }

    /**
     * Create the account for a panel if it does not have one yet. Returns true when created.
     */
    public static function ensureFor(int $panelId, ?string $by = null): bool
    {
        if (DB::table('bengkel_panel_account')->where('bengkel_panel_id', $panelId)->exists()) {
            return false;
        }

        $panel = DB::table('BENGKEL_PANEL')->where('ID', $panelId)->first();

        if (!$panel) {
            return false;
        }

        $password = self::makePassword();

        DB::table('bengkel_panel_account')->insert([
            'bengkel_panel_id'   => $panelId,
            'username'           => self::makeUsername($panel),
            'password'           => Hash::make($password),
            'password_encrypted' => Crypt::encryptString($password),
            'must_change_password' => 'Y',
            'created_by'         => $by,
            'status_data'        => 'ACTIVE',
        ]);

        return true;
    }

    public static function resetPassword(int $panelId, ?string $by = null): ?string
    {
        $password = self::makePassword();

        $updated = DB::table('bengkel_panel_account')
            ->where('bengkel_panel_id', $panelId)
            ->update([
                'password'           => Hash::make($password),
                'password_encrypted' => Crypt::encryptString($password),
                'must_change_password' => 'Y',
                'updated_by'         => $by,
                'updated_at'         => now('Asia/Kuala_Lumpur'),
            ]);

        return $updated ? $password : null;
    }
}
