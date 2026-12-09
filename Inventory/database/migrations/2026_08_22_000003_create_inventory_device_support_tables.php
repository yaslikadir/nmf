<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stock_movements')) {
            Schema::create('stock_movements', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->unsignedBigInteger('material_id');
                $table->unsignedBigInteger('inventory_id')->nullable();
                $table->enum('type', ['in', 'out']);
                $table->decimal('quantity', 15, 2);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('reason')->nullable();
                $table->timestamps();

                $table->foreign('material_id')->references('id')->on('materials')->onDelete('cascade');
                $table->foreign('inventory_id')->references('id')->on('inventories')->nullOnDelete();
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('device_actions')) {
            Schema::create('device_actions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->unsignedBigInteger('device_id');
                $table->string('action_type');
                $table->text('description')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->dateTime('action_date')->nullable();
                $table->string('status')->default('Açık');
                $table->timestamps();

                $table->foreign('device_id')->references('id')->on('devices')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('device_user')) {
            Schema::create('device_user', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('device_id');
                $table->unsignedBigInteger('user_id');
                $table->timestamps();
                $table->unique(['device_id', 'user_id']);

                $table->foreign('device_id')->references('id')->on('devices')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('device_user');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('device_actions');
    }
};
