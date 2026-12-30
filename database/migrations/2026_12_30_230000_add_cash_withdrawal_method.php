<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('withdrawal_requests') || ! Schema::hasColumn('withdrawal_requests', 'method')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE withdrawal_requests MODIFY COLUMN method ENUM('bank_transfer','mobile_wallet','cash') NOT NULL DEFAULT 'bank_transfer'");

            return;
        }

        if ($driver === 'sqlite') {
            Schema::table('withdrawal_requests', function (Blueprint $table) {
                $table->string('method_tmp', 32)->default('bank_transfer');
            });

            DB::table('withdrawal_requests')->update([
                'method_tmp' => DB::raw('method'),
            ]);

            Schema::table('withdrawal_requests', function (Blueprint $table) {
                $table->dropColumn('method');
            });

            Schema::table('withdrawal_requests', function (Blueprint $table) {
                $table->renameColumn('method_tmp', 'method');
            });
        }
    }

    public function down(): void
    {
        // Keep cash method — rolling back would reject existing cash requests.
    }
};
