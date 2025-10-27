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
        Schema::table('articles', function (Blueprint $table) {
            // Drop foreign key constraint first
            $table->dropForeign(['author_id']);
        });
        
        // Copy user names to a new author column
        \DB::statement('ALTER TABLE articles ADD COLUMN author VARCHAR(255) NULL AFTER content');
        \DB::statement('
            UPDATE articles a
            LEFT JOIN users u ON a.author_id = u.id
            SET a.author = u.name
            WHERE a.author_id IS NOT NULL
        ');
        
        Schema::table('articles', function (Blueprint $table) {
            // Drop the old author_id column
            $table->dropColumn('author_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            // Add back author_id column
            $table->unsignedBigInteger('author_id')->nullable()->after('content');
            
            // Try to restore the foreign key
            $table->foreign('author_id')->references('id')->on('users')->nullOnDelete();
            
            // Drop author column
            $table->dropColumn('author');
        });
    }
};
