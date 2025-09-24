<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waste_carries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->string('vehicle_plate')->nullable();
            $table->dateTime('carried_at');
            $table->text('origin');
            $table->unsignedBigInteger('destination_id');
            $table->decimal('total_weight', 12, 3)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->foreign('operator_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('destination_id')->references('id')->on('garbage_dumps')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_carries');
    }
};
