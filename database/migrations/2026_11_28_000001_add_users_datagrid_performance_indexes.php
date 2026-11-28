<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
            DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS users_name_id_index ON users (name, id)');
            DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS users_created_at_id_index ON users (created_at, id)');
            DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS users_name_trgm_index ON users USING gin (name gin_trgm_ops)');
            DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS users_username_trgm_index ON users USING gin (username gin_trgm_ops)');
            DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS users_email_trgm_index ON users USING gin (email gin_trgm_ops)');

            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->index(['name', 'id'], 'users_name_id_index');
            $table->index(['created_at', 'id'], 'users_created_at_id_index');
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX CONCURRENTLY IF EXISTS users_email_trgm_index');
            DB::statement('DROP INDEX CONCURRENTLY IF EXISTS users_username_trgm_index');
            DB::statement('DROP INDEX CONCURRENTLY IF EXISTS users_name_trgm_index');
            DB::statement('DROP INDEX CONCURRENTLY IF EXISTS users_created_at_id_index');
            DB::statement('DROP INDEX CONCURRENTLY IF EXISTS users_name_id_index');

            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_name_id_index');
            $table->dropIndex('users_created_at_id_index');
        });
    }
};
