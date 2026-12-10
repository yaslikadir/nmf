<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sample_transfers')) {
            return;
        }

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

    public function down(): void
    {
        if (!Schema::hasTable('sample_transfers')) {
            return;
        }

        Schema::table('sample_transfers', function (Blueprint $table) {
            foreach ([
                'transport_conditions',
                'condition_check_result',
                'received_date',
                'transfer_date',
                'received_by',
                'requested_by',
            ] as $column) {
                if (Schema::hasColumn('sample_transfers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
