<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. ENVANTER KATEGORİLERİ (INVENTORY CATEGORIES)
        if (!Schema::hasTable('inventory_categories')) {
            Schema::create('inventory_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        // 2. MALZEMELER VE KİMYASALLAR (MATERIALS)
        if (!Schema::hasTable('materials')) {
            Schema::create('materials', function (Blueprint $table) {
                $table->id();
                $table->boolean('is_active')->default(true);
                $table->string('code', 50)->nullable();
                $table->unsignedBigInteger('category_id');
                $table->string('name');
                $table->string('manufacturer')->nullable()->comment('Üretici Firma Adı');
                $table->string('lot_no')->nullable()->comment('Katalog / Lot No');
                $table->string('storage_condition')->nullable()->comment('Saklama Koşulu');
                $table->string('shelf_no')->nullable()->comment('Bulunduğu Raf No');
                $table->date('expiry_date')->nullable()->comment('Son Kullanma Tarihi');
                $table->string('formula')->nullable();
                $table->text('cas_no')->nullable();
                $table->string('sku')->unique();
                $table->string('unit')->nullable();
                $table->decimal('min_stock', 15, 2)->default(0.00);
                $table->string('msds_file')->nullable();
                $table->timestamps();

                $table->foreign('category_id')->references('id')->on('inventory_categories');
            });
        }

        // 3. STOK HAREKETLERİ (INVENTORIES)
        if (!Schema::hasTable('inventories')) {
            Schema::create('inventories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('material_id');
                $table->string('lot_number')->nullable();
                $table->decimal('quantity', 15, 2);
                $table->date('expiration_date')->nullable();
                $table->string('storage_location')->nullable();
                $table->timestamps();

                $table->foreign('material_id')->references('id')->on('materials')->onDelete('cascade');
            });
        }

        // 4. CİHAZLAR VE EKİPMANLAR (DEVICES)
        if (!Schema::hasTable('devices')) {
            Schema::create('devices', function (Blueprint $table) {
                $table->id();
                $table->boolean('is_active')->default(true);
                $table->string('name');
                $table->string('brand')->nullable();
                $table->string('model')->nullable();
                $table->string('serial_no')->nullable()->unique();
                $table->string('inventory_no')->unique();
                $table->unsignedBigInteger('device_location_id')->nullable();
                $table->string('location')->nullable();
                $table->unsignedBigInteger('responsible_id')->nullable();
                $table->string('status')->default('Aktif');
                
                $table->date('entry_date')->nullable();
                $table->date('purchase_date')->nullable();
                $table->date('warranty_end_date')->nullable();
                
                $table->integer('maintenance_period_days')->nullable();
                $table->integer('calibration_period_days')->nullable();
                $table->integer('verification_period_days')->nullable();
                
                $table->date('last_maintenance_date')->nullable();
                $table->date('next_maintenance_date')->nullable();
                $table->date('last_calibration_date')->nullable();
                $table->date('next_calibration_date')->nullable();
                $table->date('last_verification_date')->nullable();
                $table->date('next_verification_date')->nullable();
                
                $table->text('technical_specs')->nullable();
                $table->text('measurement_scope')->nullable();
                $table->string('image')->nullable();
                
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('device_location_id')->references('id')->on('definitions')->onDelete('set null');
                $table->foreign('responsible_id')->references('id')->on('users')->onDelete('set null');
            });
        }

        // 5. CİHAZ BAKIMLARI (DEVICE MAINTENANCES)
        if (!Schema::hasTable('device_maintenances')) {
            Schema::create('device_maintenances', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('device_id');
                $table->string('type')->default('Periyodik');
                $table->string('value')->nullable()->comment('Sadece doğrulama işleminde girilen ölçüm değeri');
                $table->date('maintenance_date');
                $table->text('description')->nullable();
                $table->string('performed_by')->nullable();
                $table->string('result')->default('Başarılı');
                $table->decimal('cost', 10, 2)->default(0.00);
                $table->string('document')->nullable();
                $table->timestamps();

                $table->foreign('device_id')->references('id')->on('devices')->onDelete('cascade');
            });
        }

        // 6. CİHAZ KALİBRASYONLARI (DEVICE CALIBRATIONS)
        if (!Schema::hasTable('device_calibrations')) {
            Schema::create('device_calibrations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('device_id');
                $table->date('calibration_date');
                $table->date('valid_until');
                $table->string('certificate_no')->nullable();
                $table->string('lab_name')->nullable();
                $table->string('result')->default('Geçti');
                $table->text('notes')->nullable();
                $table->string('document')->nullable();
                $table->timestamps();

                $table->foreign('device_id')->references('id')->on('devices')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_calibrations');
        Schema::dropIfExists('device_maintenances');
        Schema::dropIfExists('devices');
        Schema::dropIfExists('inventories');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('inventory_categories');
    }
};