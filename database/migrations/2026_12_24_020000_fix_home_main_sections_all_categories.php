<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Home «كل التصنيفات»: restore the plumber/guest section title and raise the
 * item cap so every category + color child can appear.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('home_layout_sections')) {
            DB::table('home_layout_sections')
                ->where('type', 'main_sections')
                ->where(function ($q) {
                    $q->whereNull('title')
                        ->orWhere('title', '')
                        ->orWhere('title', 'الأقسام الرئيسية')
                        ->orWhere('title', 'البحث عن المنتجات حسب الصوره')
                        ->orWhere('title', 'البحث عن المنتجات حسب الصورة');
                })
                ->update([
                    'title' => 'كل التصنيفات',
                    'limit' => 24,
                ]);

            DB::table('home_layout_sections')
                ->where('type', 'pipe_systems')
                ->where(function ($q) {
                    $q->where('limit', '<', 12)->orWhereNull('limit');
                })
                ->update(['limit' => 12]);
        }

        if (Schema::hasTable('home_mobile_settings')) {
            DB::table('home_mobile_settings')
                ->where(function ($q) {
                    $q->whereNull('main_sections_title')
                        ->orWhere('main_sections_title', '')
                        ->orWhere('main_sections_title', 'الأقسام الرئيسية');
                })
                ->update(['main_sections_title' => 'كل التصنيفات']);

            if (Schema::hasColumn('home_mobile_settings', 'layout_version')) {
                DB::table('home_mobile_settings')->increment('layout_version');
            }
        }
    }

    public function down(): void
    {
        // Titles and limits stay as published catalog labels.
    }
};
