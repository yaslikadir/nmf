<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Talepler Tablosu
        Schema::table('customer_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('customer_requests', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('id');
                $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            }
        });

        // 2. Teklifler Tablosu
        Schema::table('offers', function (Blueprint $table) {
            if (!Schema::hasColumn('offers', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('id');
                $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            }
        });

        // 3. Şablonlar Tablosu (Şablonlar da şubeye özel olsun ki ortalık karışmasın)
        Schema::table('offer_templates', function (Blueprint $table) {
            if (!Schema::hasColumn('offer_templates', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('id');
                $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
            }
        });
    }

    public function down(): void
    {
        // (Geri alma işlemleri - dropForeign ve dropColumn eklenebilir)
    }
};