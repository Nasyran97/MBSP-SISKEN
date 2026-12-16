<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps every version of a user's jawatan / kod_jawatan / jabatan / kod_jabatan
 * with the period it was valid, so historical records can show the user's
 * position and department as they were at that time (not as they are now).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profile_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('nostaff', 50)->nullable();
            $table->string('jawatan', 255)->nullable();
            $table->string('kod_jawatan', 50)->nullable();
            $table->string('jabatan', 255)->nullable();
            $table->string('kod_jabatan', 50)->nullable();
            $table->timestamp('effective_from', 6);
            $table->timestamp('effective_to', 6)->nullable(); // NULL = current version
            $table->timestamp('created_at', 6)->useCurrent()->nullable();

            $table->index(['user_id', 'effective_from']);
        });

        // Baseline: one open-ended row per existing user. The real past values are
        // unknown, so the baseline starts at the earliest possible date and older
        // records fall back to the profile the user had when this was installed.
        $earliest = '2000-01-01 00:00:00';

        DB::table('users')->orderBy('id')->get()->each(function ($u) use ($earliest) {
            $u = array_change_key_case((array) $u, CASE_LOWER);

            DB::table('user_profile_history')->insert([
                'user_id'        => $u['id'],
                'nostaff'        => $u['nostaff'] ?? null,
                'jawatan'        => $u['jawatan'] ?? null,
                'kod_jawatan'    => $u['kod_jawatan'] ?? null,
                'jabatan'        => $u['jabatan'] ?? null,
                'kod_jabatan'    => $u['kod_jabatan'] ?? null,
                'effective_from' => $earliest,
                'effective_to'   => null,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profile_history');
    }
};
