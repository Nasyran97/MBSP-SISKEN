<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Sebut harga approval by Penolong Jurutera: MENUNGGU -> LULUS / DITOLAK.
    public function up(): void
    {
        Schema::table('penyelenggaraan_vehicle', function (Blueprint $table) {
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'sh_status')) {
                $table->string('sh_status', 20)->nullable();
            }
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'sh_decided_by')) {
                $table->string('sh_decided_by', 100)->nullable();
            }
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'sh_decided_at')) {
                $table->timestamp('sh_decided_at', 6)->nullable();
            }
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'sh_remark')) {
                $table->string('sh_remark', 1000)->nullable();
            }
        });

        // Sebut harga already submitted before this migration is waiting for approval.
        DB::table('penyelenggaraan_vehicle')
            ->whereNotNull('sh_submitted_at')
            ->whereNull('sh_status')
            ->update(['sh_status' => 'MENUNGGU']);
    }

    public function down(): void
    {
        Schema::table('penyelenggaraan_vehicle', function (Blueprint $table) {
            $table->dropColumn(['sh_status', 'sh_decided_by', 'sh_decided_at', 'sh_remark']);
        });
    }
};
