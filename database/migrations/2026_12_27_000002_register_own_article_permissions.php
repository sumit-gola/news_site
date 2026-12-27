<?php

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('roles')->exists()) {
            DB::transaction(fn () => (new RolesAndPermissionsSeeder)->run());
        }
    }

    public function down(): void
    {
        // Preserve assignments made after deployment.
    }
};
