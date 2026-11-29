<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'show_on_website')) {
                // Opt-out switch for the public "distributor network" on the website.
                $table->boolean('show_on_website')->default(true)->after('is_featured_wholesaler');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'show_on_website')) {
                $table->dropColumn('show_on_website');
            }
        });
    }
};
