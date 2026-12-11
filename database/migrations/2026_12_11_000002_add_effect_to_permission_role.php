<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permission_role', function (Blueprint $table): void {
            $table->string('effect', 8)->default('allow')->after('role_id');
        });

        DB::table('permission_role')->whereNull('effect')->update(['effect' => 'allow']);
    }

    public function down(): void
    {
        Schema::table('permission_role', function (Blueprint $table): void {
            $table->dropColumn('effect');
        });
    }
};
