// database/migrations/2024_xx_xx_add_name_fields_to_users.php

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('given_name', 100)->nullable()->after('id');
            $table->string('family_name', 100)->nullable()->after('given_name');
            $table->string('suffix', 50)->nullable()->after('family_name');
            $table->string('title', 50)->nullable()->after('suffix');
            
            // Index for GraphQL sorting
            $table->index('family_name', 'users_family_name_idx');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_family_name_idx');
            $table->dropColumn(['given_name', 'family_name', 'suffix', 'title']);
        });
    }
};
