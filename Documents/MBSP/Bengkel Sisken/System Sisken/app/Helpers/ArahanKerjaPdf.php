<?php

namespace App\Helpers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

/**
 * Arahan Kerja (work order) PDF for a bengkel-panel job. Everything below the heading is
 * taken from the record as it stands after the Pegawai Jurutera's kelulusan.
 */
class ArahanKerjaPdf
{
    /** The approved bengkel-panel job as an upper-case keyed object, or null. */
    public static function load(int|string $id): ?object
    {
        $row = DB::connection('oracle')
            ->table('PENYELENGGARAAN_VEHICLE as pv')
            ->leftJoin('VEHICLE as v', 'v.ID', '=', 'pv.VEHICLE_ID')
            ->leftJoin('USERS as driver', 'driver.ID', '=', 'pv.DRIVER_ID')
            ->leftJoin('USERS as jkjg', 'jkjg.ID', '=', 'pv.JKJG_ID')
            ->leftJoin('PENGAWAS_VEHICLE as p', function ($join) {
                $join->on('p.VEHICLE_ID', '=', 'v.ID')->whereRaw("UPPER(p.STATUS_DATA) = 'ACTIVE'");
            })
            ->leftJoin('USERS as pic', 'pic.ID', '=', 'p.USER_ID')
            ->leftJoin('BENGKEL_PANEL as bp', 'bp.ID', '=', 'pv.BENGKEL_PANEL_ID')
            ->leftJoin('USERS as lulus', 'lulus.NOSTAFF', '=', 'pv.JURUTERA_BY')
            ->where('pv.ID', $id)
            ->whereRaw("UPPER(pv.STATUS_DATA) = 'ACTIVE'")
            ->whereRaw("UPPER(pv.REPAIR_MODE) = 'BENGKEL_PANEL'")
            ->whereNotNull('pv.NO_ARAHAN_KERJA')
            ->whereNotNull('pv.JURUTERA_AT')
            ->select(
                DB::raw('pv.ID as "ID"'),
                DB::raw('pv.NO_ARAHAN_KERJA as "NO_ARAHAN_KERJA"'),
                DB::raw('pv.JC_KATEGORI_IDS as "JC_KATEGORI_IDS"'),
                DB::raw('pv.JC_KATEGORI_REMARK as "JC_KATEGORI_REMARK"'),
                DB::raw('pv.JC_REMARK as "JC_REMARK"'),
                DB::raw('pv.REPAIR_REMARK as "REPAIR_REMARK"'),
                DB::raw('pv.JC_TEMPOH_HARI as "JC_TEMPOH_HARI"'),
                DB::raw('pv.ODOMETER as "ODOMETER"'),
                DB::raw('pv.DRIVER_PHONE_NUM as "DRIVER_PHONE_NUM"'),
                DB::raw('pv.JURUTERA_AT as "JURUTERA_AT"'),
                DB::raw('v.NO_PLAT as "NO_PLAT"'),
                DB::raw('v.BUATAN as "BUATAN"'),
                DB::raw('v.MODEL as "MODEL"'),
                DB::raw('v.JENIS_KENDERAAN as "JENIS_KENDERAAN"'),
                DB::raw('v.LOKASI_PENEMPATAN as "LOKASI_PENEMPATAN"'),
                DB::raw('driver.NAMA as "DRIVER_NAMA"'),
                DB::raw('jkjg.NAMA as "JKJG_NAMA"'),
                DB::raw('pic.NAMA as "PIC_NAMA"'),
                DB::raw('bp.NAMA_PANEL as "BENGKEL_NAMA"'),
                DB::raw('bp.ALAMAT as "BENGKEL_ALAMAT"'),
                DB::raw('bp.NO_TEL as "BENGKEL_NO_TEL"'),
                DB::raw('lulus.NAMA as "PELULUS_NAMA"')
            )
            ->first();

        return $row ? (object) array_change_key_case((array) $row, CASE_UPPER) : null;
    }

    public static function download(object $job)
    {
        $ids = array_filter(array_map('trim', explode(',', (string) ($job->JC_KATEGORI_IDS ?? ''))));
        $kategori = '';
        if ($ids) {
            $kategori = DB::connection('oracle')->table('KATEGORI_SELENGGARA')
                ->whereIn('ID', $ids)->get()
                ->map(fn ($k) => strtoupper(array_change_key_case((array) $k, CASE_LOWER)['kategori_name']))
                ->implode(' / ');
        }

        $kerja = trim((string) ($job->JC_KATEGORI_REMARK ?: ($job->JC_REMARK ?: $job->REPAIR_REMARK)));

        $logoPath = public_path('images/logo/logo-mbsp.png');
        $logo = is_file($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        $pdf = Pdf::loadView('pdf.arahan-kerja', [
            'j' => $job,
            'kategori' => $kategori,
            'kerjaLines' => $kerja === '' ? [] : preg_split('/\r\n|\r|\n/', $kerja),
            'model' => trim(($job->BUATAN ?? '') . ' ' . ($job->MODEL ?? '')),
            'tempoh' => $job->JC_TEMPOH_HARI ? 'TIDAK MELEBIHI ' . $job->JC_TEMPOH_HARI . ' HARI' : '-',
            'tarikhLulus' => \Carbon\Carbon::parse($job->JURUTERA_AT)->format('j/n/Y'),
            'logo' => $logo,
        ])->setPaper('a4');

        return $pdf->stream('Arahan Kerja ' . str_replace('/', '-', $job->NO_ARAHAN_KERJA) . '.pdf');
    }
}
