<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->boolean('is_global')->default(false)->index();
            $table->foreignUuid('primary_contact_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('organization_addresses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('type')->nullable();
            $table->string('custom_type')->nullable();
            $table->string('street')->nullable();
            $table->string('address2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('country')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('archived')->default(false);
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->timestamps();
        });

        Schema::create('organization_roles', function (Blueprint $table) {
            $table->foreignUuid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUuid('role_id')->constrained('roles')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['organization_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_roles');
        Schema::dropIfExists('organization_addresses');
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('primary_contact_user_id');
            $table->dropColumn('is_global');
        });
    }
};
