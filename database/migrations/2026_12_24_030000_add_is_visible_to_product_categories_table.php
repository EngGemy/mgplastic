<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_categories') || Schema::hasColumn('product_categories', 'is_visible')) {
            return;
        }

        Schema::table('product_categories', function (Blueprint $table) {
            $table->boolean('is_visible')->default(true)->after('parent_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_categories') || ! Schema::hasColumn('product_categories', 'is_visible')) {
            return;
        }

        Schema::table('product_categories', function (Blueprint $table) {
            $table->dropColumn('is_visible');
        });
    }
};
