<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('admin_role', 50)->nullable()->default(null)->after('role');
            $table->json('admin_permissions')->nullable()->after('admin_role');
            $table->index(['role', 'admin_role']);
        });

        // Backfill existing admin users to super_admin
        DB::table('users')->where('role', 'admin')->update([
            'admin_role' => 'super_admin',
            'admin_permissions' => json_encode(['*']),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'admin_role']);
            $table->dropColumn(['admin_role', 'admin_permissions']);
        });
    }
};
