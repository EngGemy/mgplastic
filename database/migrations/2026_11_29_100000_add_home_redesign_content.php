<?php

use App\Models\HomeMapCity;
use App\Support\HomeContentDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('website_settings', 'home_content')) {
            Schema::table('website_settings', function (Blueprint $table) {
                $table->json('home_content')->nullable();
            });
        }

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'show_on_home')) {
                $table->boolean('show_on_home')->default(false)->index();
            }
            if (! Schema::hasColumn('products', 'home_sort')) {
                $table->unsignedSmallInteger('home_sort')->default(0);
            }
            if (! Schema::hasColumn('products', 'home_image')) {
                $table->string('home_image')->nullable();
            }
            if (! Schema::hasColumn('products', 'home_is_pipe')) {
                $table->boolean('home_is_pipe')->default(false);
            }
        });

        if (! Schema::hasTable('home_map_cities')) {
            Schema::create('home_map_cities', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('kind')->nullable();
                $table->text('text')->nullable();
                $table->decimal('lng', 9, 4);
                $table->decimal('lat', 9, 4);
                $table->boolean('is_hub')->default(false);
                $table->boolean('is_small')->default(false);
                $table->string('anchor', 10)->nullable();
                $table->smallInteger('dx')->nullable();
                $table->smallInteger('dy')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (HomeMapCity::query()->count() === 0) {
            foreach (HomeContentDefaults::cities() as $city) {
                HomeMapCity::query()->create($city);
            }
        }

        HomeContentDefaults::syncAssets();
    }

    public function down(): void
    {
        Schema::dropIfExists('home_map_cities');

        Schema::table('products', function (Blueprint $table) {
            foreach (['show_on_home', 'home_sort', 'home_image', 'home_is_pipe'] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        if (Schema::hasColumn('website_settings', 'home_content')) {
            Schema::table('website_settings', function (Blueprint $table) {
                $table->dropColumn('home_content');
            });
        }
    }
};
