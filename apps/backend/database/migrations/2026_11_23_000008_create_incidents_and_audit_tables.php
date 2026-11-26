<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->restrictOnDelete();
            $table->unsignedBigInteger('reservation_detail_id')->nullable();
            $table->string('severity', 40)->default('low');
            $table->string('status', 40)->default('open');
            $table->text('description');
            $table->foreignId('reported_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('reported_at');
            $table->text('resolution_notes')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
            $table->foreign(['reservation_detail_id', 'reservation_id'], 'incident_participant_reservation_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
            $table->index(['reservation_id', 'status'], 'incidents_reservation_status');
        });

        DB::statement('ALTER TABLE `incident_reports` ADD CONSTRAINT `incident_severity` CHECK (severity IN (\'low\',\'moderate\',\'high\',\'critical\'))');

        DB::statement('ALTER TABLE `incident_reports` ADD CONSTRAINT `incident_status` CHECK (status IN (\'open\',\'investigating\',\'resolved\'))');

        DB::statement('ALTER TABLE `incident_reports` ADD CONSTRAINT `incident_resolution` CHECK (status <> \'resolved\' OR (resolved_by IS NOT NULL AND resolved_at IS NOT NULL AND resolution_notes IS NOT NULL))');

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('basecamp_id')->nullable()->constrained('basecamps')->restrictOnDelete();
            $table->string('action', 120);
            $table->string('subject_table', 80);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();
            $table->index(['subject_table', 'subject_id', 'occurred_at'], 'audit_subject_history');
            $table->index(['basecamp_id', 'occurred_at'], 'audit_basecamp_history');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('incident_reports');
    }
};
