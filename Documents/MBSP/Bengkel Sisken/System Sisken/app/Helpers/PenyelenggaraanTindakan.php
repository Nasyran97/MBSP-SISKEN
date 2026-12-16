<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;

// Inbox of penyelenggaraan jobs that are waiting for an action from the current user.
// Used by the "Tindakan Diperlukan" page and the sidemenu badge.
class PenyelenggaraanTindakan
{
    public const ROLE_PEGAWAI_PUSKEB = 49;
    public const ROLE_PJ = 81;
    public const ROLE_PEGAWAI_JURUTERA = 101;
    public const ROLE_JC_MEKANIK = 121;
    public const ROLE_JC_WELDING = 122;

    private const FLOW_KATEGORI = ['PEMBAIKAN BERAT', 'PEMBAIKAN RINGAN', 'SERVIS', 'KIMPALAN', 'AIRCOND'];
    private const JC_WELDING_KATEGORI = ['KIMPALAN'];
    private const JC_MEKANIK_KATEGORI = ['PEMBAIKAN BERAT', 'PEMBAIKAN RINGAN', 'SERVIS', 'AIRCOND'];

    private static array $memo = [];

    private static function hasRole($user, string $module, int $role): bool
    {
        return ServisKelulusan::hasRole($user, $module, $role);
    }

    private static function norm($nama): string
    {
        return strtoupper(trim(str_replace('_', ' ', (string) $nama)));
    }

    public static function count($user): int
    {
        return count(self::forUser($user));
    }

    // List of tasks: ['id','plat','model','kategori','no_arahan','tindakan','keterangan','tarikh','tab','mode','sebagai']
    public static function forUser($user): array
    {
        $userId = $user->ID ?? $user->id;

        return self::$memo[$userId] ??= self::compute($user);
    }

    private static function compute($user): array
    {
        $isSuper = self::hasRole($user, 'SUPERADMIN', 1);
        $isPuskeb = $isSuper || self::hasRole($user, 'PENYELENGGARAAN', self::ROLE_PEGAWAI_PUSKEB);
        $isPj = $isSuper || self::hasRole($user, 'PENYELENGGARAAN', self::ROLE_PJ);
        $isJurutera = $isSuper || self::hasRole($user, 'PENYELENGGARAAN', self::ROLE_PEGAWAI_JURUTERA);

        $jcKategori = [];
        if ($isSuper) {
            $jcKategori = self::FLOW_KATEGORI;
        } else {
            if (self::hasRole($user, 'PENYELENGGARAAN', self::ROLE_JC_WELDING)) {
                $jcKategori = array_merge($jcKategori, self::JC_WELDING_KATEGORI);
            }
            if (self::hasRole($user, 'PENYELENGGARAAN', self::ROLE_JC_MEKANIK)) {
                $jcKategori = array_merge($jcKategori, self::JC_MEKANIK_KATEGORI);
            }
        }

        if (!$isPuskeb && !$isPj && !$isJurutera && empty($jcKategori)) {
            return [];
        }

        $rows = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE as pv')
            ->leftJoin('VEHICLE as v', 'v.ID', '=', 'pv.VEHICLE_ID')
            ->leftJoin('KATEGORI_PENYELENGGARAAN as kp', 'kp.ID', '=', 'pv.KATEGORI_PENYELENGGARAAN_ID')
            ->select(
                DB::raw('pv.ID as "id"'),
                DB::raw('pv.STATUS as "status"'),
                DB::raw('pv.NO_ARAHAN_KERJA as "no_arahan"'),
                DB::raw('pv.REPAIR_MODE as "repair_mode"'),
                DB::raw('pv.BREAKDOWN_RESULT as "breakdown_result"'),
                DB::raw('pv.CREATED_AT as "created_at"'),
                DB::raw('pv.PENDING_AT as "pending_at"'),
                DB::raw('pv.JC_AT as "jc_at"'),
                DB::raw('pv.PJ_AT as "pj_at"'),
                DB::raw('pv.SH_STATUS as "sh_status"'),
                DB::raw('pv.SH_NO as "sh_no"'),
                DB::raw('pv.SH_JUMLAH as "sh_jumlah"'),
                DB::raw('pv.SH_SUBMITTED_AT as "sh_submitted_at"'),
                DB::raw('v.NO_PLAT as "plat"'),
                DB::raw('v.BUATAN as "buatan"'),
                DB::raw('v.MODEL as "model"'),
                DB::raw('kp.NAMA_KATEGORI as "kategori"')
            )
            ->whereRaw("UPPER(pv.STATUS_DATA) = 'ACTIVE'")
            ->whereRaw("UPPER(pv.STATUS) IN ('PENDING', 'PENGESAHAN', 'PENGESAHAN JURUTERA', 'IN PROGRESS', 'IN_PROGRESS', 'DALAM PROSES')")
            ->orderBy('pv.ID', 'DESC')
            ->get();

        $tasks = [];

        foreach ($rows as $r) {
            $r = array_change_key_case((array) $r, CASE_LOWER);
            $status = strtoupper(trim((string) $r['status']));
            $kategori = self::norm($r['kategori']);
            $isFlow = in_array($kategori, self::FLOW_KATEGORI, true);
            $assessed = trim((string) $r['repair_mode']) !== '';
            $luar = strtoupper(trim((string) $r['repair_mode'])) === 'BENGKEL_PANEL'
                || strtoupper(trim((string) $r['breakdown_result'])) === 'BENGKEL_PANEL';

            $base = [
                'id' => $r['id'],
                'plat' => $r['plat'] ?: '-',
                'model' => trim(($r['buatan'] ?? '') . ' ' . ($r['model'] ?? '')) ?: '-',
                'kategori' => $r['kategori'] ? str_replace('_', ' ', $r['kategori']) : '-',
                'no_arahan' => $r['no_arahan'] ?: '-',
                'tab' => 'PENDING',
                'mode' => $luar ? 'LUAR' : 'DALAM',
            ];

            if ($status === 'PENDING') {
                if ($isPuskeb) {
                    $tasks[] = $base + [
                        'tindakan' => 'Terima Permohonan',
                        'keterangan' => 'Permohonan baharu menunggu penerimaan.',
                        'sebagai' => 'Pegawai PUSKEB',
                        'tarikh' => $r['created_at'],
                        'warna' => 'blue',
                    ];
                }
                continue;
            }

            if ($status === 'PENGESAHAN') {
                $base['tab'] = 'PENGESAHAN';

                if ($isFlow && !$assessed) {
                    if (in_array($kategori, $jcKategori, true)) {
                        $tasks[] = $base + [
                            'tindakan' => 'Penilaian Job Controller',
                            'keterangan' => 'Nilai masalah dan tentukan pembaikan dalaman atau bengkel panel.',
                            'sebagai' => 'Job Controller',
                            'tarikh' => $r['pending_at'] ?: $r['created_at'],
                            'warna' => 'violet',
                        ];
                    }
                } elseif ($isPj) {
                    $tasks[] = $base + [
                        'tindakan' => 'Pengesahan Penolong Jurutera',
                        'keterangan' => $isFlow ? 'Penilaian Job Controller menunggu kelulusan anda.' : 'Permohonan menunggu pengesahan anda.',
                        'sebagai' => 'Penolong Jurutera',
                        'tarikh' => $r['jc_at'] ?: ($r['pending_at'] ?: $r['created_at']),
                        'warna' => 'amber',
                    ];
                }
                continue;
            }

            if ($status === 'PENGESAHAN JURUTERA') {
                if ($isJurutera) {
                    $base['tab'] = 'PENGESAHAN';
                    $tasks[] = $base + [
                        'tindakan' => 'Kelulusan Arahan Kerja',
                        'keterangan' => 'Telah disahkan Penolong Jurutera, menunggu kelulusan Pegawai Jurutera.',
                        'sebagai' => 'Pegawai Jurutera',
                        'tarikh' => $r['pj_at'] ?: $r['created_at'],
                        'warna' => 'teal',
                    ];
                }
                continue;
            }

            // IN PROGRESS: sebutharga from bengkel panel luar waiting for Penolong Jurutera.
            if ($isPj && !empty($r['sh_submitted_at']) && strtoupper((string) ($r['sh_status'] ?? 'MENUNGGU')) === 'MENUNGGU') {
                $base['tab'] = 'PROGRESS';
                $base['mode'] = 'LUAR';
                $jumlah = 'RM ' . number_format((float) $r['sh_jumlah'], 2);
                $tasks[] = $base + [
                    'tindakan' => 'Kelulusan Sebutharga',
                    'keterangan' => 'Sebutharga ' . ($r['sh_no'] ?: '') . ' (' . $jumlah . ') menunggu kelulusan.',
                    'sebagai' => 'Penolong Jurutera',
                    'tarikh' => $r['sh_submitted_at'],
                    'warna' => 'orange',
                ];
            }
        }

        return $tasks;
    }
}
