<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waste_deliveries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_account_id');
            $table->unsignedBigInteger('user_id');
            $table->enum('status', ['scheduled','on_progress','collected','cancelled','completed'])->default('scheduled');
            $table->dateTime('scheduled_at');
            $table->text('note')->nullable();
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('service_account_id')->references('id')->on('service_accounts')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_deliveries');
    }
};
