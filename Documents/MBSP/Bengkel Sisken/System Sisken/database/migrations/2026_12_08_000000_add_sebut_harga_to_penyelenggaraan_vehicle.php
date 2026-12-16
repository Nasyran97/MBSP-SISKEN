<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Bengkel panel luar: Terima (accept job) -> Sebut Harga (quotation items + total) -> jangka kenderaan siap.
    public function up(): void
    {
        Schema::table('penyelenggaraan_vehicle', function (Blueprint $table) {
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'bengkel_accepted_at')) {
                $table->timestamp('bengkel_accepted_at', 6)->nullable();
            }
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'bengkel_accepted_by')) {
                $table->string('bengkel_accepted_by', 100)->nullable();
            }
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'sh_jumlah')) {
                $table->decimal('sh_jumlah', 12, 2)->nullable();
            }
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'sh_jangka_siap')) {
                $table->date('sh_jangka_siap')->nullable();
            }
            if (!Schema::hasColumn('penyelenggaraan_vehicle', 'sh_submitted_at')) {
                $table->timestamp('sh_submitted_at', 6)->nullable();
            }
        });

        if (!Schema::hasTable('penyelenggaraan_sebut_harga')) {
            Schema::create('penyelenggaraan_sebut_harga', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('penyelenggaraan_vehicle_id')->index();
                $table->string('alat_ganti', 255);
                $table->unsignedSmallInteger('tempoh_jaminan')->nullable(); // bulan
                $table->unsignedInteger('unit');
                $table->decimal('harga_seunit', 12, 2);
                $table->decimal('harga', 12, 2);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('penyelenggaraan_sebut_harga');
        Schema::table('penyelenggaraan_vehicle', function (Blueprint $table) {
            $table->dropColumn(['bengkel_accepted_at', 'bengkel_accepted_by', 'sh_jumlah', 'sh_jangka_siap', 'sh_submitted_at']);
        });
    }
};
