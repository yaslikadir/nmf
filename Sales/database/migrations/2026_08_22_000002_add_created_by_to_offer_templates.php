<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('offer_templates') || Schema::hasColumn('offer_templates', 'created_by')) {
            return;
        }

        Schema::table('offer_templates', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by')->nullable()->after('branch_id');
            $table->index('created_by', 'offer_templates_created_by_index');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('offer_templates') || !Schema::hasColumn('offer_templates', 'created_by')) {
            return;
        }

        Schema::table('offer_templates', function (Blueprint $table) {
            $table->dropIndex('offer_templates_created_by_index');
            $table->dropColumn('created_by');
        });
    }
};
