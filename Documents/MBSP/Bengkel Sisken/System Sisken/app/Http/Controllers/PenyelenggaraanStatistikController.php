<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Statistik Penyelenggaraan: job totals split between bengkel dalam (INTERNAL)
 * and bengkel panel luar (BENGKEL_PANEL).
 */
class PenyelenggaraanStatistikController extends Controller
{
    private const BULAN = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];

    public function index(Request $request)
    {
        $this->authorizeAccess();

        $conn = DB::connection('oracle');

        $years = $conn->table('PENYELENGGARAAN_VEHICLE')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM CREATED_AT) AS "Y"')
            ->whereNotNull('CREATED_AT')
            ->get()
            ->map(fn ($r) => (int) array_change_key_case((array) $r, CASE_LOWER)['y'])
            ->push((int) now()->year)
            ->unique()->sortDesc()->values()->all();

        $year = (int) $request->input('tahun', now()->year);
        if (!in_array($year, $years, true)) {
            $year = (int) now()->year;
        }

        $rows = $conn->table('PENYELENGGARAAN_VEHICLE as pv')
            ->leftJoin('KATEGORI_PENYELENGGARAAN as kp', 'kp.ID', '=', 'pv.KATEGORI_PENYELENGGARAAN_ID')
            ->leftJoin('BENGKEL_PANEL as bp', 'bp.ID', '=', 'pv.BENGKEL_PANEL_ID')
            ->whereRaw("UPPER(pv.STATUS_DATA) = 'ACTIVE'")
            ->whereRaw('EXTRACT(YEAR FROM pv.CREATED_AT) = ?', [$year])
            ->select(
                DB::raw('pv.STATUS as "STATUS"'),
                DB::raw('pv.REPAIR_MODE as "REPAIR_MODE"'),
                DB::raw('pv.BENGKEL_PANEL_ID as "PANEL_ID"'),
                DB::raw('bp.NAMA_PANEL as "PANEL_NAMA"'),
                DB::raw('kp.NAMA_KATEGORI as "KATEGORI"'),
                DB::raw('pv.SH_JUMLAH as "SH_JUMLAH"'),
                DB::raw('pv.CREATED_AT as "CREATED_AT"'),
                DB::raw('pv.COMPLETED_AT as "COMPLETED_AT"')
            )
            ->get()
            ->map(function ($r) {
                $r = array_change_key_case((array) $r, CASE_LOWER);
                $status = strtoupper(trim((string) ($r['status'] ?? '')));
                $r['state'] = match (true) {
                    in_array($status, ['COMPLETED', 'COMPLETE', 'SELESAI'], true) => 'selesai',
                    in_array($status, ['CANCELLED', 'CANCELED', 'DITOLAK', 'REJECTED'], true) => 'batal',
                    default => 'aktif',
                };
                $mode = strtoupper(trim((string) ($r['repair_mode'] ?? '')));
                $r['mode'] = match ($mode) {
                    'BENGKEL_PANEL' => 'luar',
                    'INTERNAL' => 'dalam',
                    default => 'belum',
                };
                $r['created'] = $this->parse($r['created_at'] ?? null);
                $r['hours'] = null;
                if ($r['state'] === 'selesai' && $r['created'] && ($done = $this->parse($r['completed_at'] ?? null))) {
                    $r['hours'] = max(0, $r['created']->diffInMinutes($done) / 60);
                }

                return $r;
            });

        $dalam = $rows->where('mode', 'dalam');
        $luar = $rows->where('mode', 'luar');

        return view('pages.penyelenggaraan.statistik-penyelenggaraan', [
            'title' => 'Statistik Penyelenggaraan',
            'year' => $year,
            'years' => $years,
            'overall' => $this->summary($rows),
            'dalam' => $this->summary($dalam),
            'luar' => $this->summary($luar),
            'belumDinilai' => $rows->where('mode', 'belum')->count(),
            'kosLuar' => (float) $luar->sum(fn ($r) => (float) ($r['sh_jumlah'] ?? 0)),
            'monthly' => $this->monthly($rows),
            'byKategori' => $this->byKategori($rows),
            'panels' => $this->panelStats($luar),
            'bulan' => self::BULAN,
        ]);
    }

    private function summary($rows): array
    {
        $rows = collect($rows);
        $total = $rows->count();
        $selesai = $rows->where('state', 'selesai')->count();
        $hours = $rows->pluck('hours')->filter(fn ($h) => $h !== null);

        return [
            'total' => $total,
            'selesai' => $selesai,
            'aktif' => $rows->where('state', 'aktif')->count(),
            'batal' => $rows->where('state', 'batal')->count(),
            'rate' => $total ? (int) round($selesai / $total * 100) : 0,
            'avg_hours' => $hours->isNotEmpty() ? round($hours->avg(), 1) : null,
        ];
    }

    private function monthly($rows): array
    {
        $out = ['dalam' => array_fill(0, 12, 0), 'luar' => array_fill(0, 12, 0)];

        foreach ($rows as $r) {
            if (!$r['created'] || !isset($out[$r['mode']])) {
                continue;
            }
            $out[$r['mode']][$r['created']->month - 1]++;
        }

        return $out;
    }

    private function byKategori($rows): array
    {
        return $rows->groupBy(fn ($r) => str_replace('_', ' ', trim((string) ($r['kategori'] ?? ''))) ?: '-')
            ->map(fn ($g) => [
                'dalam' => $g->where('mode', 'dalam')->count(),
                'luar' => $g->where('mode', 'luar')->count(),
            ])
            ->sortByDesc(fn ($v) => $v['dalam'] + $v['luar'])
            ->take(10)
            ->all();
    }

    private function panelStats($luar): array
    {
        return $luar->groupBy(fn ($r) => $r['panel_id'] ?: 0)
            ->map(function ($g) {
                $quoted = $g->filter(fn ($r) => (float) ($r['sh_jumlah'] ?? 0) > 0);
                $monthly = array_fill(0, 12, 0);
                foreach ($g as $r) {
                    if ($r['created']) {
                        $monthly[$r['created']->month - 1]++;
                    }
                }

                return [
                    'nama' => $g->first()['panel_nama'] ?: 'Tidak dinyatakan',
                    'stats' => $this->summary($g),
                    'kos' => (float) $g->sum(fn ($r) => (float) ($r['sh_jumlah'] ?? 0)),
                    'bil_sebutharga' => $quoted->count(),
                    'avg_kos' => $quoted->isNotEmpty() ? (float) $quoted->avg(fn ($r) => (float) $r['sh_jumlah']) : null,
                    'monthly' => $monthly,
                    'categories' => $g
                        ->groupBy(fn ($r) => str_replace('_', ' ', trim((string) ($r['kategori'] ?? ''))) ?: '-')
                        ->map->count()->sortDesc()->take(6)->all(),
                ];
            })
            ->sortByDesc(fn ($p) => $p['stats']['total'])
            ->values()
            ->all();
    }

    private function parse($value): ?Carbon
    {
        try {
            return $value ? Carbon::parse($value) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function authorizeAccess(): void
    {
        $nostaff = session('nostaff');
        $user = $nostaff ? DB::connection('oracle')->table('USERS')->where('NOSTAFF', $nostaff)->first() : null;

        if (!$user) {
            abort(403, 'Sila log masuk semula.');
        }

        $roles = json_decode($user->MODULE_ROLE ?? $user->module_role ?? '[]', true) ?: [];
        foreach ($roles as $item) {
            $module = strtoupper(trim($item['module'] ?? ''));
            if (in_array($module, ['SUPERADMIN', 'PENYELENGGARAAN'], true)) {
                return;
            }
        }

        abort(403, 'Anda tidak mempunyai akses.');
    }
}
