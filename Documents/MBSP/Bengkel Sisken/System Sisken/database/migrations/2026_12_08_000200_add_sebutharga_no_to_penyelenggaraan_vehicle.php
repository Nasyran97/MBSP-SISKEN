<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // No sebutharga: "<round>-IV<nnn>". nnn (sh_iv_no) is fixed per job, round (sh_round) goes up with every resubmission.
    public function up(): void
    {
        Schema::table('penyelenggaraan_vehicle', function (Blueprint $table) {
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'sh_iv_no')) {
                $table->unsignedInteger('sh_iv_no')->nullable();
            }
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'sh_round')) {
                $table->unsignedSmallInteger('sh_round')->nullable();
            }
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'sh_no')) {
                $table->string('sh_no', 20)->nullable();
            }
        });

        // Counting number must never repeat.
        Schema::table('penyelenggaraan_vehicle', function (Blueprint $table) {
            $table->unique('sh_iv_no', 'pv_sh_iv_no_uq');
        });

        // Number the sebutharga that were already submitted, oldest first.
        $next = ((int) DB::table('penyelenggaraan_vehicle')->max('sh_iv_no')) + 1;

        $rows = DB::table('penyelenggaraan_vehicle')
            ->whereNotNull('sh_submitted_at')
            ->whereNull('sh_iv_no')
            ->orderBy('sh_submitted_at')
            ->orderBy('id')
            ->pluck('id');

        foreach ($rows as $id) {
            DB::table('penyelenggaraan_vehicle')->where('id', $id)->update([
                'sh_iv_no' => $next,
                'sh_round' => 1,
                'sh_no' => '1-IV' . str_pad((string) $next, 3, '0', STR_PAD_LEFT),
            ]);
            $next++;
        }
    }

    public function down(): void
    {
        Schema::table('penyelenggaraan_vehicle', function (Blueprint $table) {
            $table->dropUnique('pv_sh_iv_no_uq');
        });
        Schema::table('penyelenggaraan_vehicle', function (Blueprint $table) {
            $table->dropColumn(['sh_iv_no', 'sh_round', 'sh_no']);
        });
    }
};
