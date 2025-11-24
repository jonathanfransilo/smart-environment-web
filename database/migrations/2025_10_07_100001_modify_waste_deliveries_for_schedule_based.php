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

            // Metadata untuk request pickup di luar jadwal
            $table->enum('pickup_type', ['scheduled', 'request'])->default('scheduled')->after('pickup_date');
            $table->enum('request_status', ['sent', 'processing', 'pending', 'completed', 'paid', 'rejected'])
                  ->nullable()
                  ->after('pickup_type');
            $table->dateTime('requested_at')->nullable()->after('request_status');
            $table->date('requested_pickup_date')->nullable()->after('requested_at');
            $table->time('requested_pickup_time')->nullable()->after('requested_pickup_date');
            $table->unsignedBigInteger('requested_by')->nullable()->after('requested_pickup_time');
            $table->unsignedBigInteger('assigned_collector_id')->nullable()->after('requested_by');
            $table->text('rejection_reason')->nullable()->after('assigned_collector_id');

            // Estimasi kantong & biaya
            $table->unsignedInteger('bag_count')->default(0)->after('rejection_reason');
            $table->decimal('unit_price_snapshot', 12, 2)->nullable()->after('bag_count');
            $table->decimal('base_amount', 12, 2)->default(0)->after('unit_price_snapshot');
            $table->decimal('extra_fee', 12, 2)->default(0)->after('base_amount');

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

            $table->foreign('requested_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('assigned_collector_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            // Add indexes for better query performance
            $table->index('pickup_date');
            $table->index('confirmation_status');
            $table->index(['schedule_id', 'pickup_date']);
            $table->index(['pickup_type', 'request_status']);
            $table->index('assigned_collector_id');
            $table->index('requested_by');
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
            $table->dropForeign(['requested_by']);
            $table->dropForeign(['assigned_collector_id']);

            // Drop indexes
            $table->dropIndex('waste_deliveries_pickup_date_index');
            $table->dropIndex('waste_deliveries_confirmation_status_index');
            $table->dropIndex('waste_deliveries_schedule_id_pickup_date_index');
            $table->dropIndex('waste_deliveries_pickup_type_request_status_index');
            $table->dropIndex('waste_deliveries_assigned_collector_id_index');
            $table->dropIndex('waste_deliveries_requested_by_index');

            // Drop new columns
            $table->dropColumn([
                'schedule_id',
                'pickup_date',
                'pickup_type',
                'request_status',
                'requested_at',
                'requested_pickup_date',
                'requested_pickup_time',
                'requested_by',
                'assigned_collector_id',
                'rejection_reason',
                'bag_count',
                'unit_price_snapshot',
                'base_amount',
                'extra_fee',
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
