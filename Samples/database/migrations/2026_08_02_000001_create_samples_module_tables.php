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
        // 1. DEPO LOKASYONLARI TABLOSU
        if (!Schema::hasTable('storage_locations')) {
            Schema::create('storage_locations', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('code', 50)->nullable();
                $table->string('type', 100)->nullable();
                $table->text('conditions')->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. ANA NUMUNELER TABLOSU
        if (!Schema::hasTable('samples')) {
            Schema::create('samples', function (Blueprint $table) {
                $table->id();
                $table->dateTime('received_at')->nullable();
                $table->string('barcode')->nullable()->unique();
                $table->string('customer_name')->nullable();
                $table->unsignedBigInteger('offer_id')->nullable();
                $table->string('status')->default('Pending');
                $table->longText('voc_table_data')->nullable();
                $table->text('description')->nullable();
                $table->string('global_status')->nullable()->comment('Numunenin genel laboratuvar sürecindeki durumu');
                $table->string('arrival_type')->nullable()->comment('Kargo, Elden vb.');
                $table->unsignedBigInteger('sampler_id')->nullable()->comment('Numuneyi alan personel');
                $table->dateTime('accepted_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->string('report_file')->nullable();
                $table->string('analysis_summary', 255);
                $table->json('field_data')->nullable();
                $table->json('selected_sub_parameters')->nullable();
                $table->integer('item_count')->default(1);
                $table->unsignedBigInteger('storage_location_id')->nullable();
                $table->unsignedBigInteger('acceptor_id')->nullable();
                $table->unsignedBigInteger('lab_accepted_by')->nullable();
                $table->timestamp('lab_accepted_at')->nullable();
                $table->text('lab_acceptance_note')->nullable();
                $table->string('sampling_location')->nullable();
                $table->string('coordinate_x')->nullable();
                $table->string('coordinate_y')->nullable();
                $table->dateTime('sampling_start_date')->nullable();
                $table->dateTime('sampling_end_date')->nullable();
                $table->string('sampling_purpose')->nullable();
                $table->string('sampling_standard')->nullable();
                $table->string('sampling_method')->nullable();
                $table->string('packaging_type')->nullable();
                $table->string('is_protected')->nullable();
                $table->string('transport_method')->nullable();
                $table->string('seal_number')->nullable();
                $table->string('total_volume')->nullable();
                $table->string('environment_temp')->nullable();
                $table->string('has_witness_sample')->nullable();
                $table->string('witness_seal_number')->nullable();
                $table->string('report_number')->nullable();
                $table->text('pre_treatments')->nullable();
                
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // 3. NUMUNE TRANSFERLERİ TABLOSU
        if (!Schema::hasTable('sample_transfers')) {
            Schema::create('sample_transfers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sample_id')->nullable();
                $table->unsignedBigInteger('from_location_id')->nullable();
                $table->unsignedBigInteger('to_location_id')->nullable();
                $table->unsignedBigInteger('transferred_by')->nullable();
                $table->string('status')->default('Completed');
                $table->text('notes')->nullable();
                
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // 4. NUMUNE ÖN İŞLEMLERİ (PREPARATIONS) TABLOSU
        if (!Schema::hasTable('sample_preparations')) {
            Schema::create('sample_preparations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sample_id');
                $table->string('process_name');
                $table->unsignedBigInteger('offer_item_id')->nullable();
                $table->unsignedBigInteger('technician_id')->nullable();
                $table->unsignedBigInteger('device_id')->nullable();
                $table->dateTime('started_at')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->string('status')->default('Bekliyor');
                $table->string('method_used')->nullable();
                $table->text('consumables_used')->nullable();
                $table->text('observations')->nullable();
                $table->text('secret_note')->nullable();
                
                $table->timestamps();

                // Foreign Keys
                $table->foreign('sample_id')->references('id')->on('samples')->onDelete('cascade');
                $table->foreign('offer_item_id')->references('id')->on('offer_items');
                $table->foreign('technician_id')->references('id')->on('users');
                $table->foreign('device_id')->references('id')->on('devices');
            });
        }

        // 5. NUMUNE İMHA (DISPOSALS) TABLOSU
        if (!Schema::hasTable('sample_disposals')) {
            Schema::create('sample_disposals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sample_id');
                $table->unsignedBigInteger('requested_by');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->unsignedBigInteger('disposed_by')->nullable();
                $table->string('disposal_method')->nullable();
                $table->string('disposal_reason');
                $table->text('waste_code')->nullable();
                $table->dateTime('request_date')->useCurrent();
                $table->dateTime('approval_date')->nullable();
                $table->dateTime('disposal_date')->nullable();
                $table->string('status')->default('Pending');
                $table->text('notes')->nullable();
                
                $table->timestamps();
                $table->softDeletes();

                // Foreign Keys
                $table->foreign('sample_id')->references('id')->on('samples')->onDelete('cascade');
                $table->foreign('requested_by')->references('id')->on('users');
                $table->foreign('approved_by')->references('id')->on('users');
                $table->foreign('disposed_by')->references('id')->on('users');
            });
        }

        // 6. NUMUNE SİSTEM HAREKETLERİ (TRANSACTIONS - BKM İÇİN)
        if (!Schema::hasTable('sample_transactions')) {
            Schema::create('sample_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sample_id');
                $table->unsignedBigInteger('user_id')->nullable()->comment('İşlemi yapan personel');
                $table->string('action_type')->comment('Örn: PREP_COMPLETE, TRANSFER, vs.');
                $table->string('from_location')->nullable()->comment('Nereden Çıktı?');
                $table->string('to_location')->nullable()->comment('Nereye Gitti?');
                $table->text('description')->nullable()->comment('İşlem detayı/notu');
                
                $table->timestamps();

                // Foreign Key
                $table->foreign('sample_id')->references('id')->on('samples')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sample_transactions');
        Schema::dropIfExists('sample_disposals');
        Schema::dropIfExists('sample_preparations');
        Schema::dropIfExists('sample_transfers');
        Schema::dropIfExists('samples');
        Schema::dropIfExists('storage_locations');
    }
};