<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('basecamp_regulations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('basecamp_id')->constrained('basecamps')->restrictOnDelete();
            $table->string('code', 80);
            $table->unsignedInteger('version');
            $table->string('title', 255);
            $table->text('content');
            $table->dateTime('effective_from');
            $table->dateTime('effective_until')->nullable();
            $table->boolean('is_required')->default(true);
            $table->timestamps();
            $table->unique(['basecamp_id', 'code', 'version'], 'regulation_version_unique');
            $table->unique(['id', 'basecamp_id'], 'regulation_id_basecamp_unique');
        });

        DB::statement('ALTER TABLE `basecamp_regulations` ADD CONSTRAINT `regulation_window` CHECK (effective_until IS NULL OR effective_until > effective_from)');

        DB::statement('ALTER TABLE `basecamp_regulations` ADD CONSTRAINT `regulation_version` CHECK (version > 0)');

        Schema::create('regulation_acceptances', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('basecamp_id');
            $table->unsignedBigInteger('reservation_id');
            $table->unsignedBigInteger('reservation_detail_id');
            $table->unsignedBigInteger('basecamp_regulation_id');
            $table->dateTime('accepted_at');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['reservation_detail_id', 'basecamp_regulation_id'], 'participant_regulation_unique');
            $table->foreign(['reservation_id', 'basecamp_id'], 'acceptances_reservation_basecamp_fk')->references(['id', 'basecamp_id'])->on('reservations')->restrictOnDelete();
            $table->foreign(['reservation_detail_id', 'reservation_id'], 'acceptances_participant_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
            $table->foreign(['basecamp_regulation_id', 'basecamp_id'], 'acceptances_regulation_basecamp_fk')->references(['id', 'basecamp_id'])->on('basecamp_regulations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regulation_acceptances');
        Schema::dropIfExists('basecamp_regulations');
    }
};
