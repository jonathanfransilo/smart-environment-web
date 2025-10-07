<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Remove old foreign keys first (if exists)
        try {
            Schema::table('waste_deliveries', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });
        } catch (\Exception $e) {
            // Foreign key might not exist, continue
        }

        Schema::table('waste_deliveries', function (Blueprint $table) {
            // Drop old user_id column (not needed in schedule-based system)
            if (Schema::hasColumn('waste_deliveries', 'user_id')) {
                $table->dropColumn('user_id');
            }

            // Add new columns for schedule-based system
            $table->unsignedBigInteger('schedule_id')->nullable()->after('service_account_id');
            // Note: collector_id TIDAK DIPERLUKAN karena sudah ada di collector_assignments
            $table->date('pickup_date')->nullable()->after('schedule_id');

            // Add confirmation status
            $table->enum('confirmation_status', ['pending', 'confirmed', 'skipped', 'no_waste'])
                  ->default('pending')
                  ->after('status');

            // Add additional timestamps
            $table->datetime('confirmed_at')->nullable()->after('confirmation_status');
            $table->datetime('collected_at')->nullable()->after('confirmed_at');
            $table->datetime('completed_at')->nullable()->after('collected_at');

            // Add notes columns
            $table->text('resident_note')->nullable()->after('completed_at')
                  ->comment('Catatan dari warga');
            $table->text('collector_notes')->nullable()->after('resident_note')
                  ->comment('Catatan collector saat pickup');

            // Add photo column
            $table->string('photo_url')->nullable()->after('collector_notes')
                  ->comment('URL foto bukti pickup');
        });

        // Modify status enum to include new statuses
        DB::statement("ALTER TABLE waste_deliveries MODIFY COLUMN status ENUM('pending','confirmed','in_progress','collected','skipped','completed','cancelled') DEFAULT 'pending'");

        // Add foreign keys
        Schema::table('waste_deliveries', function (Blueprint $table) {
            $table->foreign('schedule_id')
                  ->references('id')
                  ->on('schedules')
                  ->cascadeOnDelete();

            // Add indexes for better query performance
            $table->index('pickup_date');
            $table->index('confirmation_status');
            $table->index(['schedule_id', 'pickup_date']);
        });

        // Migrate existing data: set pickup_date from scheduled_at
        DB::statement("UPDATE waste_deliveries SET pickup_date = DATE(scheduled_at) WHERE scheduled_at IS NOT NULL");

        // Drop old column (commented out for safety - uncomment when ready)
        // Schema::table('waste_deliveries', function (Blueprint $table) {
        //     $table->dropColumn('scheduled_at');
        // });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('waste_deliveries', function (Blueprint $table) {
            // Restore scheduled_at if needed
            if (!Schema::hasColumn('waste_deliveries', 'scheduled_at')) {
                $table->datetime('scheduled_at')->nullable();
            }

            // Drop foreign keys
            $table->dropForeign(['schedule_id']);

            // Drop indexes
            $table->dropIndex(['pickup_date']);
            $table->dropIndex(['confirmation_status']);
            $table->dropIndex(['schedule_id', 'pickup_date']);

            // Drop new columns
            $table->dropColumn([
                'schedule_id',
                'pickup_date',
                'confirmation_status',
                'confirmed_at',
                'collected_at',
                'completed_at',
                'resident_note',
                'collector_notes',
                'photo_url'
            ]);

            // Restore user_id column
            $table->unsignedBigInteger('user_id')->after('service_account_id');
        });

        // Restore user_id foreign key
        Schema::table('waste_deliveries', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // Restore old status enum
        DB::statement("ALTER TABLE waste_deliveries MODIFY COLUMN status ENUM('scheduled','on_progress','collected','cancelled','completed') DEFAULT 'scheduled'");
    }
};
