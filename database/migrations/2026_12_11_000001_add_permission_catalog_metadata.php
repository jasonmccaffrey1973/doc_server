<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permissions', function (Blueprint $table): void {
            $table->string('name')->nullable()->after('key');
            $table->text('description')->nullable()->after('name');
            $table->string('page_key', 64)->nullable()->index()->after('resource');
            $table->string('category', 64)->nullable()->after('page_key');
            $table->string('action', 32)->nullable()->after('category');
            $table->integer('sort_order')->default(0)->after('action');
        });
    }

    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table): void {
            $table->dropColumn(['name', 'description', 'page_key', 'category', 'action', 'sort_order']);
        });
    }
};
