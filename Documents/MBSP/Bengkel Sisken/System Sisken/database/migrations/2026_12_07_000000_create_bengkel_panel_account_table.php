<?php

use App\Helpers\BengkelPanelAccountHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bengkel_panel_account')) {
            Schema::create('bengkel_panel_account', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('bengkel_panel_id')->unique();
                $table->string('username', 100)->unique();
                $table->string('password', 255);            // bcrypt hash - used for login
                $table->text('password_encrypted')->nullable(); // Crypt-encrypted, so admin can view/share the password
                $table->string('must_change_password', 1)->default('Y')->nullable();
                $table->timestamp('last_login_at', 6)->nullable();
                $table->string('created_by', 100)->nullable();
                $table->timestamp('created_at', 6)->useCurrent()->nullable();
                $table->string('updated_by', 100)->nullable();
                $table->timestamp('updated_at', 6)->nullable();
                $table->string('status_data', 20)->default('ACTIVE')->nullable();
            });
        }

        // Generate accounts for every existing (non-deleted) bengkel panel.
        $ids = DB::table('BENGKEL_PANEL')
            ->where(function ($q) {
                $q->whereNull('STATUS_DATA')->orWhere('STATUS_DATA', '!=', 'DELETED');
            })
            ->pluck('id');

        foreach ($ids as $id) {
            BengkelPanelAccountHelper::ensureFor((int) $id, 'SYSTEM');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bengkel_panel_account');
    }
};
