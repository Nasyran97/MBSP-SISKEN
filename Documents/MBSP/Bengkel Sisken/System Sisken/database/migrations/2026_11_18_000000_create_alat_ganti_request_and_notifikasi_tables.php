<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Leader requests alat ganti -> Pegawai Stor receives -> marks ready -> leader confirms (memuaskan Y/N).
        if (!Schema::hasTable('pny_alat_request')) {
            Schema::create('pny_alat_request', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('penyelenggaraan_id');
                $table->string('status', 20)->default('DIMINTA'); // DIMINTA / DITERIMA / SEDIA / SELESAI
                $table->unsignedInteger('round_no')->default(1);
                $table->longText('remark_request')->nullable();
                $table->unsignedBigInteger('requested_user_id')->nullable();
                $table->string('requested_by', 100)->nullable();
                $table->timestamp('requested_at', 6)->nullable();
                $table->string('received_by', 100)->nullable();
                $table->timestamp('received_at', 6)->nullable();
                $table->string('ready_by', 100)->nullable();
                $table->timestamp('ready_at', 6)->nullable();
                $table->char('satisfied', 1)->nullable(); // Y / N (latest answer)
                $table->longText('remark_satisfy')->nullable();
                $table->string('satisfied_by', 100)->nullable();
                $table->timestamp('satisfied_at', 6)->nullable();
                $table->string('status_data', 20)->default('ACTIVE');
                $table->timestamp('created_at', 6)->useCurrent()->nullable();
                $table->string('created_by', 100)->nullable();
                $table->timestamp('updated_at', 6)->nullable();
                $table->string('updated_by', 100)->nullable();
            });
        }

        if (!Schema::hasTable('pny_alat_request_item')) {
            Schema::create('pny_alat_request_item', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('request_id');
                $table->unsignedBigInteger('alat_ganti_id');
                $table->unsignedInteger('quantity');
                $table->timestamp('created_at', 6)->useCurrent()->nullable();
            });
        }

        // History of every step (diminta, diterima, sedia, memuaskan / tidak memuaskan + remark).
        if (!Schema::hasTable('pny_alat_request_log')) {
            Schema::create('pny_alat_request_log', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('request_id');
                $table->string('event', 30);
                $table->longText('remark')->nullable();
                $table->string('event_by', 100)->nullable();
                $table->timestamp('event_at', 6)->useCurrent()->nullable();
            });
        }

        if (!Schema::hasTable('notifikasi')) {
            Schema::create('notifikasi', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('title', 200);
                $table->string('message', 500)->nullable();
                $table->string('url', 300)->nullable();
                $table->char('is_read', 1)->default('N');
                $table->timestamp('created_at', 6)->useCurrent()->nullable();
                $table->timestamp('read_at', 6)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('pny_alat_request_log');
        Schema::dropIfExists('pny_alat_request_item');
        Schema::dropIfExists('pny_alat_request');
    }
};
