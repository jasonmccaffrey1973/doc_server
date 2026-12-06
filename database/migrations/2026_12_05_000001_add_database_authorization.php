<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Course content is disposable during this initial authorization rollout.
        DB::table('courses')->delete();
        Schema::table('courses', function (Blueprint $table): void {
            $table->foreignUuid('organization_id')->after('id')->constrained()->cascadeOnDelete();
            $table->index(['organization_id', 'status']);
        });

        Schema::table('roles', function (Blueprint $table): void {
            $table->string('role_type', 16)->default('system')->index();
            $table->foreignUuid('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('key', 128)->unique();
            $table->string('resource', 64);
            $table->boolean('is_delegable')->default(true);
            $table->boolean('is_global_only')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table): void {
            $table->foreignUuid('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
            $table->timestamps();
        });

        Schema::create('user_role_assignments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('role_id')->constrained()->cascadeOnDelete();
            $table->string('scope_type', 32);
            $table->uuid('scope_id')->nullable();
            $table->string('status', 16)->default('active');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->foreignUuid('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status', 'scope_type', 'scope_id'], 'ura_subject_scope_idx');
            $table->index(['scope_type', 'scope_id', 'status'], 'ura_scope_status_idx');
        });


        // Preserve existing role grants as global assignments during the transition.
        DB::table('user_roles')->orderBy('id')->each(function (object $grant): void {
            DB::table('user_role_assignments')->insert([
                'id' => (string) Illuminate\Support\Str::uuid(),
                'user_id' => $grant->user_id,
                'role_id' => $grant->role_id,
                'scope_type' => 'global',
                'scope_id' => null,
                'status' => 'active',
                'created_at' => $grant->created_at,
                'updated_at' => $grant->updated_at,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_role_assignments');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::table('courses', function (Blueprint $table): void {
            $table->dropIndex(['organization_id', 'status']);
            $table->dropConstrainedForeignId('organization_id');
        });
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('organization_id');
            $table->dropIndex(['role_type']);
            $table->dropColumn(['role_type', 'is_active']);
        });

    }
};
