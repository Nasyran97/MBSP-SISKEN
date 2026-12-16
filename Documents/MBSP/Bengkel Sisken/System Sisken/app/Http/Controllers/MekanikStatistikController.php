<?php

namespace App\Http\Controllers;

use App\Helpers\UserProfileHistory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MekanikStatistikController extends Controller
{
    private const BULAN = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];

    public function index(Request $request)
    {
        $this->authorizeAccess();

        $conn = DB::connection('oracle');

        // Years that actually have assignments, newest first (always include this year).
        $years = $conn->table('PENYELENGGARAAN_ASSIGNMENT')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM ASSIGNED_AT) AS "Y"')
            ->whereNotNull('ASSIGNED_AT')
            ->get()
            ->map(fn ($r) => (int) array_change_key_case((array) $r, CASE_LOWER)['y'])
            ->push((int) now()->year)
            ->unique()->sortDesc()->values()->all();

        $year = (int) $request->input('tahun', now()->year);
        if (!in_array($year, $years, true)) {
            $year = (int) now()->year;
        }

        $kategori = strtoupper(trim((string) $request->input('kategori', '')));

        $query = $conn->table('PENYELENGGARAAN_ASSIGNMENT as pa')
            ->join('PENYELENGGARAAN_VEHICLE as pv', 'pv.ID', '=', 'pa.PENYELENGGARAAN_ID')
            ->leftJoin('MEKANIK_GROUP as mg', 'mg.ID', '=', 'pa.GROUP_ID')
            ->leftJoin('USERS as u', 'u.ID', '=', 'pa.USER_ID')
            // Jawatan/jabatan as of the assignment date, not the current ones.
            ->tap(fn ($q) => UserProfileHistory::joinAsOf($q, 'uh', 'pa.USER_ID', 'pa.ASSIGNED_AT'))
            ->whereRaw("UPPER(pa.STATUS_DATA) = 'ACTIVE'")
            ->whereRaw("UPPER(pv.STATUS_DATA) = 'ACTIVE'")
            ->whereRaw('EXTRACT(YEAR FROM pa.ASSIGNED_AT) = ?', [$year])
            ->select(
                DB::raw('pa.ID as "ID"'),
                DB::raw('pa.CATEGORY_CODE as "CATEGORY_CODE"'),
                DB::raw('pa.ASSIGNMENT_TYPE as "ASSIGNMENT_TYPE"'),
                DB::raw('pa.GROUP_ID as "GROUP_ID"'),
                DB::raw('mg.GROUP_NAME as "GROUP_NAME"'),
                DB::raw('pa.USER_ID as "USER_ID"'),
                DB::raw('u.NAMA as "NAMA"'),
                DB::raw('u.NOSTAFF as "NOSTAFF"'),
                DB::raw('uh.JAWATAN as "JAWATAN"'),
                DB::raw('uh.JABATAN as "JABATAN"'),
                DB::raw('pa.STATUS as "STATUS"'),
                DB::raw('pa.ASSIGNED_AT as "ASSIGNED_AT"'),
                DB::raw('pa.COMPLETED_AT as "COMPLETED_AT"')
            );

        if ($kategori !== '') {
            $query->whereRaw('UPPER(pa.CATEGORY_CODE) = ?', [$kategori]);
        }

        $rows = $query->get()->map(function ($r) {
            $r = array_change_key_case((array) $r, CASE_LOWER);
            $status = strtoupper(trim($r['status'] ?? ''));
            $r['state'] = match (true) {
                $status === 'COMPLETED' => 'selesai',
                in_array($status, ['CANCELLED', 'CANCELED'], true) => 'batal',
                default => 'aktif',
            };
            $r['assigned'] = $this->parse($r['assigned_at'] ?? null);
            $r['hours'] = null;
            if ($r['state'] === 'selesai' && $r['assigned'] && ($done = $this->parse($r['completed_at'] ?? null))) {
                $r['hours'] = max(0, $r['assigned']->diffInMinutes($done) / 60);
            }

            return $r;
        });

        $categories = $conn->table('PENYELENGGARAAN_ASSIGNMENT')
            ->selectRaw('DISTINCT CATEGORY_CODE AS "C"')
            ->whereNotNull('CATEGORY_CODE')
            ->orderBy('CATEGORY_CODE')
            ->get()
            ->map(fn ($r) => strtoupper(trim(array_change_key_case((array) $r, CASE_LOWER)['c'])))
            ->unique()->values()->all();

        $isIndividual = fn ($r) => strtoupper($r['assignment_type'] ?? '') === 'INDIVIDUAL';
        $groupRows = $rows->filter(fn ($r) => !$isIndividual($r) && $r['group_id']);
        $personalRows = $rows->filter(fn ($r) => $isIndividual($r) && $r['user_id']);

        return view('pages.penyelenggaraan.statistik-mekanik', [
            'title' => 'Statistik Mekanik',
            'year' => $year,
            'years' => $years,
            'kategori' => $kategori,
            'categories' => $categories,
            'overall' => $this->summary($rows),
            'overallGroup' => $this->summary($groupRows),
            'overallPersonal' => $this->summary($personalRows),
            'monthly' => $this->monthly($rows),
            'byCategory' => $this->byCategory($rows),
            'groups' => $this->groupStats($groupRows),
            'personal' => $this->personalStats($personalRows),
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
        $assigned = array_fill(0, 12, 0);
        $selesai = array_fill(0, 12, 0);

        foreach ($rows as $r) {
            if (!$r['assigned']) {
                continue;
            }
            $m = $r['assigned']->month - 1;
            $assigned[$m]++;
            if ($r['state'] === 'selesai') {
                $selesai[$m]++;
            }
        }

        return ['assigned' => $assigned, 'selesai' => $selesai];
    }

    private function byCategory($rows): array
    {
        return $rows->groupBy(fn ($r) => strtoupper(trim($r['category_code'] ?? '')) ?: '-')
            ->map(fn ($g) => $g->count())
            ->sortDesc()
            ->all();
    }

    private function groupStats($rows): array
    {
        $members = DB::connection('oracle')
            ->table('MEKANIK_GROUP_MEMBER as m')
            ->leftJoin('USERS as u', 'u.ID', '=', 'm.USER_ID')
            ->whereRaw("UPPER(m.STATUS_DATA) = 'ACTIVE'")
            ->orderByRaw('UPPER(m.IS_LEADER) DESC')
            ->orderBy('u.NAMA')
            ->select(
                DB::raw('m.GROUP_ID as "GROUP_ID"'),
                DB::raw('m.IS_LEADER as "IS_LEADER"'),
                DB::raw('u.NAMA as "NAMA"')
            )
            ->get()
            ->map(fn ($r) => array_change_key_case((array) $r, CASE_LOWER))
            ->groupBy('group_id');

        // Show every active group, even those with no job in the selected period.
        $allGroups = DB::connection('oracle')->table('MEKANIK_GROUP')
            ->whereRaw("UPPER(STATUS_DATA) = 'ACTIVE'")
            ->orderBy('GROUP_NAME')
            ->select(
                DB::raw('ID as "ID"'),
                DB::raw('GROUP_NAME as "GROUP_NAME"'),
                DB::raw('CATEGORY_CODE as "CATEGORY_CODE"')
            )
            ->get()
            ->map(fn ($r) => array_change_key_case((array) $r, CASE_LOWER));

        $byGroup = $rows->groupBy('group_id');

        return $allGroups->map(function ($g) use ($byGroup, $members) {
            $jobs = collect($byGroup[$g['id']] ?? []);

            $g['members'] = collect($members[$g['id']] ?? [])->map(fn ($m) => [
                'nama' => $m['nama'] ?? '-',
                'leader' => strtoupper($m['is_leader'] ?? '') === 'Y',
            ])->all();
            $g['stats'] = $this->summary($jobs);
            $g['categories'] = $jobs
                ->groupBy(fn ($r) => strtoupper(trim($r['category_code'] ?? '')) ?: '-')
                ->map->count()->all();

            return $g;
        })->sortByDesc(fn ($g) => $g['stats']['total'])->values()->all();
    }

    private function personalStats($rows): array
    {
        // Pool members with no job still appear so workload gaps are visible.
        $pool = DB::connection('oracle')
            ->table('MEKANIK_INDIVIDUAL_POOL as pool')
            ->join('USERS as u', 'u.ID', '=', 'pool.USER_ID')
            ->whereRaw("UPPER(pool.STATUS_DATA) = 'ACTIVE'")
            ->select(
                DB::raw('u.ID as "USER_ID"'),
                DB::raw('u.NAMA as "NAMA"'),
                DB::raw('u.NOSTAFF as "NOSTAFF"'),
                DB::raw('u.JAWATAN as "JAWATAN"'),
                DB::raw('u.JABATAN as "JABATAN"')
            )
            ->get()
            ->map(fn ($r) => array_change_key_case((array) $r, CASE_LOWER))
            ->keyBy('user_id');

        $byUser = $rows->groupBy('user_id');
        $ids = $pool->keys()->merge($byUser->keys())->unique();

        return $ids->map(function ($id) use ($pool, $byUser) {
            $jobs = collect($byUser[$id] ?? []);
            $first = $jobs->first();
            $p = $pool[$id] ?? [];

            return [
                'user_id' => $id,
                // Prefer the jawatan/jabatan recorded for the assignment period.
                'nama' => $first['nama'] ?? $p['nama'] ?? '-',
                'nostaff' => $first['nostaff'] ?? $p['nostaff'] ?? '-',
                'jawatan' => $first['jawatan'] ?? $p['jawatan'] ?? '-',
                'jabatan' => $first['jabatan'] ?? $p['jabatan'] ?? '-',
                'stats' => $this->summary($jobs),
                'categories' => $jobs
                    ->groupBy(fn ($r) => strtoupper(trim($r['category_code'] ?? '')) ?: '-')
                    ->map->count()->all(),
            ];
        })->sortByDesc(fn ($x) => $x['stats']['total'])->values()->all();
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
