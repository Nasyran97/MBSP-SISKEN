<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KategoriSelenggaraController extends Controller
{
    private const TABLE = 'KATEGORI_SELENGGARA';

    private function db()
    {
        return DB::connection('oracle')->table(self::TABLE);
    }

    public function list()
    {
        $kategori = $this->db()
            ->select(
                DB::raw('ID as "ID"'),
                DB::raw('KATEGORI_NAME as "KATEGORI_NAME"'),
                DB::raw('CREATED_BY as "CREATED_BY"'),
                DB::raw('CREATED_AT as "CREATED_AT"'),
                DB::raw('UPDATED_BY as "UPDATED_BY"'),
                DB::raw('UPDATED_AT as "UPDATED_AT"'),
                DB::raw('STATUS_DATA as "STATUS_DATA"')
            )
            ->orderBy('KATEGORI_NAME')
            ->get();

        return view('pages.kategori-selenggara.kategori-selenggara-list', [
            'title' => 'Senarai Kategori Selenggara',
            'kategori' => $kategori,
        ]);
    }

    public function add()
    {
        return view('pages.kategori-selenggara.kategori-selenggara-add', [
            'title' => 'Tambah Kategori Selenggara',
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'kategori_name' => 'required|string|max:255',
        ], [
            'kategori_name.required' => 'Sila masukkan nama kategori selenggara.',
        ]);

        $name = strtoupper(trim($request->kategori_name));

        $exists = $this->db()
            ->whereRaw('UPPER(TRIM(KATEGORI_NAME)) = ?', [$name])
            ->first();

        if ($exists) {
            $status = strtoupper($exists->STATUS_DATA ?? $exists->status_data ?? '');

            return redirect()->back()->withInput()->with(
                'error',
                $status === 'DELETE'
                    ? 'Kategori selenggara ini telah wujud tetapi berstatus DELETE. Sila aktifkan semula di senarai.'
                    : 'Kategori selenggara ini telah wujud.'
            );
        }

        $this->db()->insert([
            'KATEGORI_NAME' => $name,
            'CREATED_BY' => session('nostaff') ?? 'SYSTEM',
            'CREATED_AT' => now('Asia/Kuala_Lumpur'),
            'STATUS_DATA' => 'ACTIVE',
        ]);

        return redirect()
            ->route('kategori-selenggara-list')
            ->with('success', 'Kategori selenggara berjaya ditambah.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'kategori_name' => 'required|string|max:255',
        ], [
            'kategori_name.required' => 'Sila masukkan nama kategori selenggara.',
        ]);

        if (!$this->db()->where('ID', $id)->exists()) {
            return redirect()->back()->with('error', 'Rekod tidak dijumpai.');
        }

        $name = strtoupper(trim($request->kategori_name));

        $duplicate = $this->db()
            ->whereRaw('UPPER(TRIM(KATEGORI_NAME)) = ?', [$name])
            ->where('ID', '<>', $id)
            ->whereRaw("(UPPER(STATUS_DATA) = 'ACTIVE' OR STATUS_DATA IS NULL)")
            ->exists();

        if ($duplicate) {
            return redirect()->back()->withInput()->with('error', 'Kategori selenggara ini telah wujud.');
        }

        $this->db()->where('ID', $id)->update([
            'KATEGORI_NAME' => $name,
            'UPDATED_BY' => session('nostaff') ?? 'SYSTEM',
            'UPDATED_AT' => now('Asia/Kuala_Lumpur'),
        ]);

        return redirect()->back()->with('success', 'Kategori selenggara berjaya dikemaskini.');
    }

    public function delete($id)
    {
        return $this->setStatus($id, 'DELETE', 'Kategori selenggara berjaya dipadam.');
    }

    public function activate($id)
    {
        return $this->setStatus($id, 'ACTIVE', 'Kategori selenggara berjaya diaktifkan semula.');
    }

    private function setStatus($id, string $status, string $message)
    {
        if (!$this->db()->where('ID', $id)->exists()) {
            return redirect()->back()->with('error', 'Rekod tidak dijumpai.');
        }

        $this->db()->where('ID', $id)->update([
            'STATUS_DATA' => $status,
            'UPDATED_BY' => session('nostaff') ?? 'SYSTEM',
            'UPDATED_AT' => now('Asia/Kuala_Lumpur'),
        ]);

        return redirect()->back()->with('success', $message);
    }
}
