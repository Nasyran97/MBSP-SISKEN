<?php

namespace App\Helpers;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Versioned jawatan / kod_jawatan / jabatan / kod_jabatan per user.
 *
 * record()  - call whenever those fields may have changed; a new version is only
 *             written when a value really differs from the current one.
 * joinAsOf() - join the version that was valid on a record's date onto a query.
 */
class UserProfileHistory
{
    private const FIELDS = ['jawatan', 'kod_jawatan', 'jabatan', 'kod_jabatan'];

    private static ?bool $tableExists = null;

    public static function available(): bool
    {
        if (self::$tableExists === null) {
            try {
                self::$tableExists = Schema::connection('oracle')->hasTable('user_profile_history');
            } catch (\Throwable $e) {
                self::$tableExists = false;
            }
        }

        return self::$tableExists;
    }

    // Never let history bookkeeping break login or user creation.
    public static function record(int|string $userId, ?string $nostaff, array $profile): void
    {
        if (!self::available()) {
            return;
        }

        try {
            self::write($userId, $nostaff, $profile);
        } catch (\Throwable $e) {
            Log::error('UserProfileHistory::record failed', ['user_id' => $userId, 'error' => $e->getMessage()]);
        }
    }

    private static function write(int|string $userId, ?string $nostaff, array $profile): void
    {
        $new = [];
        foreach (self::FIELDS as $f) {
            $v = isset($profile[$f]) ? trim((string) $profile[$f]) : null;
            $new[$f] = $v === '' ? null : $v;
        }

        $conn = DB::connection('oracle');

        $current = $conn->table('user_profile_history')
            ->where('user_id', $userId)
            ->whereNull('effective_to')
            ->orderByDesc('effective_from')
            ->first();

        if ($current) {
            $cur = array_change_key_case((array) $current, CASE_LOWER);

            $same = true;
            foreach (self::FIELDS as $f) {
                if (($cur[$f] ?? null) !== $new[$f]) {
                    $same = false;
                    break;
                }
            }

            if ($same) {
                return;
            }
        }

        $conn->transaction(function () use ($conn, $userId, $nostaff, $new, $current) {
            $now = now();

            if ($current) {
                $conn->table('user_profile_history')
                    ->where('user_id', $userId)
                    ->whereNull('effective_to')
                    ->update(['effective_to' => $now]);
            }

            $conn->table('user_profile_history')->insert([
                'user_id'        => $userId,
                'nostaff'        => $nostaff,
                'jawatan'        => $new['jawatan'],
                'kod_jawatan'    => $new['kod_jawatan'],
                'jabatan'        => $new['jabatan'],
                'kod_jabatan'    => $new['kod_jabatan'],
                'effective_from' => $now,
                'effective_to'   => null,
            ]);
        });
    }

    /**
     * Left-join the profile version valid at $dateColumn (e.g. 'pv.CREATED_AT')
     * for the user whose id is in $userIdColumn (e.g. 'pv.DRIVER_ID') as $alias.
     * Falls back to the earliest known version when the date predates all history.
     * Columns: $alias.JAWATAN, KOD_JAWATAN, JABATAN, KOD_JABATAN.
     */
    public static function joinAsOf(Builder $query, string $alias, string $userIdColumn, string $dateColumn): Builder
    {
        // Table not created yet: fall back to the user's current values (same column names).
        if (!self::available()) {
            return $query->leftJoin("USERS as {$alias}", "{$alias}.ID", '=', $userIdColumn);
        }

        return $query->leftJoin("USER_PROFILE_HISTORY as {$alias}", function ($join) use ($alias, $userIdColumn, $dateColumn) {
            $join->on("{$alias}.USER_ID", '=', $userIdColumn)
                ->whereRaw("COALESCE({$dateColumn}, SYSTIMESTAMP) >= {$alias}.EFFECTIVE_FROM")
                ->whereRaw("({$alias}.EFFECTIVE_TO IS NULL OR COALESCE({$dateColumn}, SYSTIMESTAMP) < {$alias}.EFFECTIVE_TO)");
        });
    }
}
