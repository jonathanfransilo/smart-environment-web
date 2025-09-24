<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waste_collections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('waste_delivery_id');
            $table->unsignedBigInteger('collector_id');
            $table->unsignedBigInteger('waste_carry_id')->nullable();
            $table->dateTime('collected_at');
            $table->enum('status', ['pending','verified','rejected'])->default('pending');
            $table->decimal('total_weight', 10, 3)->nullable();
            $table->string('evidence_photo_url')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->foreign('waste_delivery_id')->references('id')->on('waste_deliveries')->cascadeOnDelete();
            $table->foreign('collector_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('waste_carry_id')->references('id')->on('waste_carries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_collections');
    }
};
