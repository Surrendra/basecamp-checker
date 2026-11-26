<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('basecamp_id')->constrained('basecamps')->restrictOnDelete();
            $table->unsignedBigInteger('hiking_trail_id');
            $table->foreignId('booked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('code', 64);
            $table->string('type', 40)->default('individual');
            $table->string('status', 40)->default('draft');
            $table->dateTime('starts_at');
            $table->dateTime('expected_return_at');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique('code');
            $table->unique(['id', 'basecamp_id'], 'reservations_id_basecamp_unique');
            $table->foreign(['hiking_trail_id', 'basecamp_id'], 'reservations_trail_basecamp_fk')->references(['id', 'basecamp_id'])->on('hiking_trails')->restrictOnDelete();
            $table->index(['basecamp_id', 'status', 'starts_at'], 'reservations_basecamp_status');
        });

        DB::statement('ALTER TABLE `reservations` ADD CONSTRAINT `reservation_window` CHECK (expected_return_at > starts_at)');

        DB::statement('ALTER TABLE `reservations` ADD CONSTRAINT `reservation_type` CHECK (type IN (\'individual\',\'group\'))');

        DB::statement('ALTER TABLE `reservations` ADD CONSTRAINT `reservation_status` CHECK (status IN (\'draft\',\'confirmed\',\'in_progress\',\'completed\',\'cancelled\'))');

        Schema::create('reservation_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->restrictOnDelete();
            $table->foreignId('hiker_id')->constrained('hikers')->restrictOnDelete();
            $table->string('attendance_status', 40)->default('registered');
            $table->boolean('is_leader')->default(false);
            $table->dateTime('expected_return_at')->nullable();
            $table->dateTime('self_checkout_requested_at')->nullable();
            $table->foreignId('checkout_verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('checkout_verified_at')->nullable();
            $table->timestamps();
            $table->unique(['reservation_id', 'hiker_id'], 'reservation_hiker_unique');
            $table->unique(['id', 'reservation_id'], 'participants_id_reservation_unique');
            $table->index(['reservation_id', 'attendance_status'], 'participants_reservation_status');
        });

        DB::statement('ALTER TABLE `reservation_details` ADD CONSTRAINT `attendance_status` CHECK (attendance_status IN (\'registered\',\'checked_in\',\'checkout_pending\',\'checked_out\',\'cancelled\'))');

        DB::statement('ALTER TABLE `reservation_details` ADD CONSTRAINT `checkout_verification` CHECK (attendance_status <> \'checked_out\' OR (checkout_verified_by IS NOT NULL AND checkout_verified_at IS NOT NULL))');

        Schema::create('reservation_status_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->restrictOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->foreignId('changed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();
            $table->index(['reservation_id', 'occurred_at'], 'reservation_status_history');
        });

        Schema::create('hiker_check_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_detail_id')->constrained('reservation_details')->restrictOnDelete();
            $table->string('event', 40);
            $table->string('group_operation_id', 36)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('occurred_at');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['reservation_detail_id', 'occurred_at'], 'hiker_check_history');
            $table->index(['group_operation_id'], 'hiker_check_group');
        });

        DB::statement('ALTER TABLE `hiker_check_logs` ADD CONSTRAINT `check_event` CHECK (event IN (\'check_in\',\'checkout_requested\',\'check_out\',\'checkout_rejected\'))');
    }

    public function down(): void
    {
        Schema::dropIfExists('hiker_check_logs');
        Schema::dropIfExists('reservation_status_logs');
        Schema::dropIfExists('reservation_details');
        Schema::dropIfExists('reservations');
    }
};
