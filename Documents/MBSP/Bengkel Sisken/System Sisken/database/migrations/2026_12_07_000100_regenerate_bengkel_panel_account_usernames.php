<?php

use App\Helpers\BengkelPanelAccountHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Re-create usernames of existing accounts with the new rule (AWS JAYA MOTORS SDN BHD -> AWSJMSB).
    public function up(): void
    {
        $rows = DB::table('bengkel_panel_account as a')
            ->join('BENGKEL_PANEL as p', 'p.ID', '=', 'a.BENGKEL_PANEL_ID')
            ->orderBy('a.id')
            ->select('a.bengkel_panel_id', 'p.id as id', 'p.nama_panel', 'p.kod_panel')
            ->get();

        foreach ($rows as $row) {
            DB::table('bengkel_panel_account')
                ->where('bengkel_panel_id', $row->id)
                ->update([
                    'username'   => BengkelPanelAccountHelper::makeUsername($row, (int) $row->id),
                    'updated_by' => 'SYSTEM',
                    'updated_at' => now('Asia/Kuala_Lumpur'),
                ]);
        }
    }

    public function down(): void
    {
        // Not reversible: previous usernames were derived from KOD_PANEL.
    }
};
