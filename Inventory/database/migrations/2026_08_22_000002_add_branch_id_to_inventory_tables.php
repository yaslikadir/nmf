<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'inventory_categories', 'materials', 'inventories', 'devices',
            'device_maintenances', 'device_calibrations', 'device_actions',
            'device_locations', 'equipment', 'stock_movements',
        ] as $tableName) {
            if (!Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'branch_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('branch_id')->nullable()->index()->after('id');
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'inventory_categories', 'materials', 'inventories', 'devices',
            'device_maintenances', 'device_calibrations', 'device_actions',
            'device_locations', 'equipment', 'stock_movements',
        ] as $tableName) {
            if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, 'branch_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('branch_id');
            });
        }
    }
};
