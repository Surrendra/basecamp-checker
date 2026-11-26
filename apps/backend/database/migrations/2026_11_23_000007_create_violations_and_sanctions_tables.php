<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('violation_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 80);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique('code');
        });

        Schema::create('sanction_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('violation_type_id')->constrained('violation_types')->restrictOnDelete();
            $table->string('code', 80);
            $table->unsignedInteger('version');
            $table->string('name', 255);
            $table->text('description');
            $table->json('terms')->nullable();
            $table->dateTime('effective_from');
            $table->dateTime('effective_until')->nullable();
            $table->timestamps();
            $table->unique(['code', 'version'], 'sanction_rule_version_unique');
        });

        DB::statement('ALTER TABLE `sanction_rules` ADD CONSTRAINT `sanction_rule_window` CHECK (effective_until IS NULL OR effective_until > effective_from)');

        DB::statement('ALTER TABLE `sanction_rules` ADD CONSTRAINT `sanction_rule_version` CHECK (version > 0)');

        Schema::create('hiker_violations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reservation_id');
            $table->unsignedBigInteger('reservation_detail_id');
            $table->foreignId('violation_type_id')->constrained('violation_types')->restrictOnDelete();
            $table->unsignedBigInteger('waste_inspection_id')->nullable();
            $table->text('description');
            $table->string('status', 40)->default('pending_review');
            $table->foreignId('reported_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('reported_at');
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
            $table->unique(['id', 'reservation_detail_id'], 'violations_id_participant_unique');
            $table->foreign(['reservation_detail_id', 'reservation_id'], 'violation_participant_reservation_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
            $table->foreign(['waste_inspection_id', 'reservation_id'], 'violation_inspection_reservation_fk')->references(['id', 'reservation_id'])->on('waste_inspections')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE `hiker_violations` ADD CONSTRAINT `violation_verification` CHECK (status IN (\'pending_review\',\'verified\',\'dismissed\') AND (status = \'pending_review\' OR (verified_by IS NOT NULL AND verified_at IS NOT NULL)))');

        Schema::create('hiker_sanctions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('hiker_violation_id');
            $table->unsignedBigInteger('reservation_detail_id');
            $table->foreignId('sanction_rule_id')->constrained('sanction_rules')->restrictOnDelete();
            $table->json('rule_snapshot');
            $table->string('status', 40)->default('active');
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('issued_at');
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();
            $table->foreign(['hiker_violation_id', 'reservation_detail_id'], 'sanction_violation_participant_fk')->references(['id', 'reservation_detail_id'])->on('hiker_violations')->restrictOnDelete();
            $table->index(['reservation_detail_id', 'status'], 'sanctions_participant_status');
        });

        DB::statement('ALTER TABLE `hiker_sanctions` ADD CONSTRAINT `sanction_status` CHECK (status IN (\'active\',\'resolved\',\'revoked\',\'expired\'))');

        DB::statement('ALTER TABLE `hiker_sanctions` ADD CONSTRAINT `sanction_resolution` CHECK (status NOT IN (\'resolved\',\'revoked\') OR (resolved_at IS NOT NULL AND resolved_by IS NOT NULL AND resolution_notes IS NOT NULL))');

        DB::statement('ALTER TABLE `hiker_sanctions` ADD CONSTRAINT `sanction_expiry` CHECK (expires_at IS NULL OR expires_at > issued_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('hiker_sanctions');
        Schema::dropIfExists('hiker_violations');
        Schema::dropIfExists('sanction_rules');
        Schema::dropIfExists('violation_types');
    }
};
