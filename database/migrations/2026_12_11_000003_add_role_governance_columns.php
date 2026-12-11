<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->string('slug', 128)->nullable()->after('key');
            $table->string('scope', 16)->default('global')->after('label');
            $table->boolean('is_system')->default(false)->after('role_type');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete()->after('organization_id');
        });

        DB::table('roles')->update([
            'slug' => DB::raw('key'),
            'scope' => DB::raw("CASE WHEN organization_id IS NULL THEN 'global' ELSE 'organization' END"),
            'is_system' => DB::raw("role_type = 'system'"),
        ]);

        Schema::table('roles', function (Blueprint $table): void {
            $table->unique(['organization_id', 'slug']);
        });

        // PostgreSQL treats NULLs as distinct in unique indexes, so global role
        // slug uniqueness needs a partial index instead of the composite one.
        DB::statement('CREATE UNIQUE INDEX roles_slug_global_unique ON roles (slug) WHERE organization_id IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS roles_slug_global_unique');

        Schema::table('roles', function (Blueprint $table): void {
            $table->dropUnique(['organization_id', 'slug']);
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['slug', 'scope', 'is_system']);
        });
    }
};
