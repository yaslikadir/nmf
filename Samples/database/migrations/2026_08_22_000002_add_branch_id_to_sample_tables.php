<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'samples',
            'sample_transfers',
            'sample_preparations',
            'sample_disposals',
            'sample_transactions',
            'storage_locations',
            'measurement_plans',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'branch_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('branch_id')->nullable()->after('id');
                    $table->index('branch_id');
                });
            }
        }

        // Transfer controller’ının kullandığı tarih, personel ve taşıma alanları.
        if (Schema::hasTable('sample_transfers')) {
            Schema::table('sample_transfers', function (Blueprint $table) {
                if (!Schema::hasColumn('sample_transfers', 'requested_by')) {
                    $table->unsignedBigInteger('requested_by')->nullable()->after('to_location_id');
                }
                if (!Schema::hasColumn('sample_transfers', 'received_by')) {
                    $table->unsignedBigInteger('received_by')->nullable()->after('requested_by');
                }
                if (!Schema::hasColumn('sample_transfers', 'transfer_date')) {
                    $table->dateTime('transfer_date')->nullable()->after('transferred_by');
                }
                if (!Schema::hasColumn('sample_transfers', 'received_date')) {
                    $table->dateTime('received_date')->nullable()->after('transfer_date');
                }
                if (!Schema::hasColumn('sample_transfers', 'condition_check_result')) {
                    $table->string('condition_check_result')->nullable()->after('received_date');
                }
                if (!Schema::hasColumn('sample_transfers', 'transport_conditions')) {
                    $table->string('transport_conditions')->nullable()->after('condition_check_result');
                }
            });
        }

        // Ölçüm planlarının şubesi tekliften devralınır.
        if (Schema::hasTable('measurement_plans') && Schema::hasColumn('measurement_plans', 'offer_id')) {
            DB::statement("UPDATE measurement_plans p INNER JOIN offers o ON o.id = p.offer_id SET p.branch_id = o.branch_id WHERE p.branch_id IS NULL AND o.branch_id IS NOT NULL");
        }

        // Numunelerin şubesi tekliften devralınır.
        if (Schema::hasTable('samples') && Schema::hasColumn('samples', 'offer_id')) {
            DB::statement("UPDATE samples s INNER JOIN offers o ON o.id = s.offer_id SET s.branch_id = o.branch_id WHERE s.branch_id IS NULL AND o.branch_id IS NOT NULL");
        }

        // Alt süreç kayıtlarının şubesi numuneden devralınır.
        foreach (['sample_transfers', 'sample_preparations', 'sample_disposals', 'sample_transactions'] as $childTable) {
            if (Schema::hasTable($childTable) && Schema::hasColumn($childTable, 'sample_id')) {
                DB::statement("UPDATE {$childTable} c INNER JOIN samples s ON s.id = c.sample_id SET c.branch_id = s.branch_id WHERE c.branch_id IS NULL AND s.branch_id IS NOT NULL");
            }
        }
    }

    public function down(): void
    {
        foreach ([
            'sample_transactions',
            'sample_disposals',
            'sample_preparations',
            'sample_transfers',
            'storage_locations',
            'samples',
            'measurement_plans',
        ] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'branch_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('branch_id');
                });
            }
        }
    }
};
