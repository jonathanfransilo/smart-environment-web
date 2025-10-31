<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_accounts', function (Blueprint $table) {
            $table->unsignedBigInteger('rw_id')->nullable()->after('area_id');
            
            $table->foreign('rw_id')->references('id')->on('rws')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_accounts', function (Blueprint $table) {
            $table->dropForeign(['rw_id']);
            $table->dropColumn('rw_id');
        });
    }
};
