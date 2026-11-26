<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('basecamp_id')->constrained('basecamps')->restrictOnDelete();
            $table->string('code', 80);
            $table->string('name', 255);
            $table->string('category', 80);
            $table->string('unit', 40);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['basecamp_id', 'code'], 'inspection_items_code_unique');
            $table->unique(['id', 'basecamp_id'], 'items_id_basecamp_unique');
        });

        Schema::create('inspection_item_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('basecamp_id');
            $table->unsignedBigInteger('reservation_id');
            $table->unsignedBigInteger('inspection_item_id');
            $table->unsignedBigInteger('reservation_detail_id')->nullable();
            $table->string('ownership', 40);
            $table->string('unit', 40);
            $table->string('item_name', 255);
            $table->string('item_category', 80);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['id', 'reservation_id'], 'records_id_reservation_unique');
            $table->foreign(['reservation_id', 'basecamp_id'], 'records_reservation_basecamp_fk')->references(['id', 'basecamp_id'])->on('reservations')->restrictOnDelete();
            $table->foreign(['inspection_item_id', 'basecamp_id'], 'records_item_basecamp_fk')->references(['id', 'basecamp_id'])->on('inspection_items')->restrictOnDelete();
            $table->foreign(['reservation_detail_id', 'reservation_id'], 'records_personal_owner_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE `inspection_item_records` ADD CONSTRAINT `record_ownership` CHECK ((ownership = \'personal\' AND reservation_detail_id IS NOT NULL) OR (ownership = \'shared\' AND reservation_detail_id IS NULL))');

        Schema::create('waste_inspections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->restrictOnDelete();
            $table->unsignedBigInteger('reservation_detail_id')->nullable();
            $table->string('stage', 40);
            $table->string('status', 40)->default('pending');
            $table->foreignId('inspected_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('inspected_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['id', 'reservation_id'], 'inspections_id_reservation_unique');
            $table->foreign(['reservation_detail_id', 'reservation_id'], 'inspections_participant_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
            $table->index(['reservation_id', 'stage', 'status'], 'inspections_stage_status');
        });

        DB::statement('ALTER TABLE `waste_inspections` ADD CONSTRAINT `inspection_stage` CHECK (stage IN (\'check_in\',\'check_out\'))');

        DB::statement('ALTER TABLE `waste_inspections` ADD CONSTRAINT `inspection_status` CHECK (status IN (\'pending\',\'completed\',\'voided\'))');

        DB::statement('ALTER TABLE `waste_inspections` ADD CONSTRAINT `inspection_completion` CHECK (status <> \'completed\' OR (inspected_by IS NOT NULL AND inspected_at IS NOT NULL))');

        Schema::create('waste_inspection_details', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reservation_id');
            $table->unsignedBigInteger('waste_inspection_id');
            $table->unsignedBigInteger('inspection_item_record_id');
            $table->decimal('quantity', 12, 3);
            $table->text('condition_notes')->nullable();
            $table->timestamps();
            $table->unique(['waste_inspection_id', 'inspection_item_record_id'], 'inspection_record_unique');
            $table->unique(['id', 'waste_inspection_id'], 'inspection_details_id_header_unique');
            $table->foreign(['waste_inspection_id', 'reservation_id'], 'details_inspection_reservation_fk')->references(['id', 'reservation_id'])->on('waste_inspections')->restrictOnDelete();
            $table->foreign(['inspection_item_record_id', 'reservation_id'], 'details_record_reservation_fk')->references(['id', 'reservation_id'])->on('inspection_item_records')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE `waste_inspection_details` ADD CONSTRAINT `inspection_quantity` CHECK (quantity >= 0)');

        Schema::create('inspection_evidences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('waste_inspection_id')->constrained('waste_inspections')->restrictOnDelete();
            $table->unsignedBigInteger('waste_inspection_detail_id')->nullable();
            $table->string('disk', 80);
            $table->string('path', 1024);
            $table->string('mime_type', 120)->nullable();
            $table->string('sha256', 64)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('captured_at')->nullable();
            $table->timestamps();
            $table->foreign(['waste_inspection_detail_id', 'waste_inspection_id'], 'evidence_detail_header_fk')->references(['id', 'waste_inspection_id'])->on('waste_inspection_details')->restrictOnDelete();
        });

        Schema::create('shared_item_assignments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reservation_id');
            $table->unsignedBigInteger('inspection_item_record_id');
            $table->unsignedBigInteger('reservation_detail_id');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('assigned_at');
            $table->string('status', 40)->default('unresolved');
            $table->dateTime('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique('inspection_item_record_id', 'shared_assignment_record_unique');
            $table->unique(['id', 'reservation_id'], 'assignments_id_reservation_unique');
            $table->foreign(['inspection_item_record_id', 'reservation_id'], 'assignment_record_reservation_fk')->references(['id', 'reservation_id'])->on('inspection_item_records')->restrictOnDelete();
            $table->foreign(['reservation_detail_id', 'reservation_id'], 'assignment_custodian_reservation_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE `shared_item_assignments` ADD CONSTRAINT `assignment_resolution` CHECK ((status = \'unresolved\' AND resolved_at IS NULL AND resolved_by IS NULL) OR (status = \'resolved\' AND resolved_at IS NOT NULL AND resolved_by IS NOT NULL))');

        Schema::create('shared_item_custody_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reservation_id');
            $table->unsignedBigInteger('shared_item_assignment_id');
            $table->unsignedBigInteger('from_reservation_detail_id')->nullable();
            $table->unsignedBigInteger('to_reservation_detail_id');
            $table->foreignId('transferred_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('transferred_at');
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->foreign(['shared_item_assignment_id', 'reservation_id'], 'custody_assignment_reservation_fk')->references(['id', 'reservation_id'])->on('shared_item_assignments')->restrictOnDelete();
            $table->foreign(['from_reservation_detail_id', 'reservation_id'], 'custody_from_reservation_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
            $table->foreign(['to_reservation_detail_id', 'reservation_id'], 'custody_to_reservation_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
            $table->index(['shared_item_assignment_id', 'transferred_at'], 'custody_history');
        });

        DB::statement('ALTER TABLE `shared_item_custody_logs` ADD CONSTRAINT `custody_different` CHECK (from_reservation_detail_id IS NULL OR from_reservation_detail_id <> to_reservation_detail_id)');

        Schema::create('inspection_reconciliations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('waste_inspection_detail_id')->constrained('waste_inspection_details')->restrictOnDelete();
            $table->string('status', 40)->default('pending');
            $table->text('discrepancy_description');
            $table->text('resolution_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique('waste_inspection_detail_id', 'reconciliation_detail_unique');
        });

        DB::statement('ALTER TABLE `inspection_reconciliations` ADD CONSTRAINT `reconciliation_review` CHECK ((status = \'pending\' AND reviewed_by IS NULL AND reviewed_at IS NULL) OR (status = \'resolved\' AND reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL AND resolution_notes IS NOT NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_reconciliations');
        Schema::dropIfExists('shared_item_custody_logs');
        Schema::dropIfExists('shared_item_assignments');
        Schema::dropIfExists('inspection_evidences');
        Schema::dropIfExists('waste_inspection_details');
        Schema::dropIfExists('waste_inspections');
        Schema::dropIfExists('inspection_item_records');
        Schema::dropIfExists('inspection_items');
    }
};
