<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kategori_selenggara')) {
            Schema::create('kategori_selenggara', function (Blueprint $table) {
                $table->id();
                $table->string('kategori_name', 255);
                $table->string('created_by', 100)->nullable();
                $table->timestamp('created_at', 6)->useCurrent()->nullable();
                $table->string('updated_by', 100)->nullable();
                $table->timestamp('updated_at', 6)->nullable();
                $table->string('status_data', 20)->default('ACTIVE')->nullable();
            });
        }

        foreach (['ENJIN', 'HYDRAULIC', 'BODY', 'CHASIS'] as $name) {
            $exists = DB::table('kategori_selenggara')
                ->whereRaw('UPPER(kategori_name) = ?', [$name])
                ->exists();

            if (!$exists) {
                DB::table('kategori_selenggara')->insert([
                    'kategori_name' => $name,
                    'created_by' => 'SYSTEM',
                    'status_data' => 'ACTIVE',
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_selenggara');
    }
};
