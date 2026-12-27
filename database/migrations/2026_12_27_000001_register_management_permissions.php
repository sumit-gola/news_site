<?php

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Fresh installs populate the catalog through DatabaseSeeder after import.
        if (DB::table('roles')->where('name', 'admin')->exists()) {
            DB::transaction(fn () => (new RolesAndPermissionsSeeder)->run());
        }
    }

    public function down(): void
    {
        // Keep permissions and any subsequent assignments on rollback.
    }
};
