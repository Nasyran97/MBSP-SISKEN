<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Job Controller assessment: kategori selenggara (comma-separated IDs) and repair duration limit in days.
    public function up(): void
    {
        Schema::table('penyelenggaraan_vehicle', function (Blueprint $table) {
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'jc_kategori_ids')) {
                $table->string('jc_kategori_ids', 500)->nullable();
            }
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'jc_kategori_remark')) {
                $table->string('jc_kategori_remark', 1000)->nullable();
            }
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'jc_tempoh_hari')) {
                $table->unsignedSmallInteger('jc_tempoh_hari')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('penyelenggaraan_vehicle', function (Blueprint $table) {
            $table->dropColumn(['jc_kategori_ids', 'jc_kategori_remark', 'jc_tempoh_hari']);
        });
    }
};
