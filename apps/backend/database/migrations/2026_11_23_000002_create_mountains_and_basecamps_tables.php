<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mountains', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->decimal('elevation_meters', 8, 2)->nullable();
            $table->string('status', 40)->default('active');
            $table->timestamps();
            $table->unique('code');
        });

        Schema::create('basecamps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mountain_id')->constrained('mountains')->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 255);
            $table->string('subdomain', 63);
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->unsignedInteger('daily_capacity')->default(0);
            $table->string('status', 40)->default('active');
            $table->timestamps();
            $table->unique('code');
            $table->unique('subdomain');
            $table->index(['mountain_id', 'status'], 'basecamps_mountain_status');
        });

        DB::statement('ALTER TABLE `basecamps` ADD CONSTRAINT `basecamp_coordinates` CHECK ((latitude IS NULL OR latitude BETWEEN -90 AND 90) AND (longitude IS NULL OR longitude BETWEEN -180 AND 180))');

        DB::statement('ALTER TABLE `basecamps` ADD CONSTRAINT `basecamp_subdomain` CHECK (subdomain REGEXP \'^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$\' AND subdomain = LOWER(subdomain) COLLATE utf8mb4_bin AND subdomain NOT IN (\'admin\',\'api\',\'www\',\'mail\',\'static\'))');

        Schema::create('user_basecamps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('basecamp_id')->constrained('basecamps')->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'basecamp_id'], 'user_basecamps_pair_unique');
        });

        Schema::create('basecamp_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('basecamp_id')->constrained('basecamps')->restrictOnDelete();
            $table->string('public_name', 255)->nullable();
            $table->string('logo_path', 1024)->nullable();
            $table->string('primary_color', 20)->nullable();
            $table->text('public_description')->nullable();
            $table->boolean('reservations_enabled')->default(false);
            $table->json('branding')->nullable();
            $table->timestamps();
            $table->unique('basecamp_id');
        });

        Schema::create('hiking_trails', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('basecamp_id')->constrained('basecamps')->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->decimal('distance_km', 8, 3)->nullable();
            $table->string('status', 40)->default('active');
            $table->timestamps();
            $table->unique(['basecamp_id', 'code'], 'trails_code_unique');
            $table->unique(['id', 'basecamp_id'], 'trails_id_basecamp_unique');
        });

        DB::statement('ALTER TABLE `hiking_trails` ADD CONSTRAINT `trail_distance` CHECK (distance_km IS NULL OR distance_km >= 0)');

        Schema::create('trail_quotas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hiking_trail_id')->constrained('hiking_trails')->restrictOnDelete();
            $table->date('quota_date');
            $table->unsignedInteger('capacity');
            $table->timestamps();
            $table->unique(['hiking_trail_id', 'quota_date'], 'trail_quotas_date_unique');
        });

        Schema::create('trail_closures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hiking_trail_id')->constrained('hiking_trails')->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->text('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['hiking_trail_id', 'starts_at', 'ends_at'], 'trail_closures_window');
        });

        DB::statement('ALTER TABLE `trail_closures` ADD CONSTRAINT `closure_window` CHECK (ends_at > starts_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('trail_closures');
        Schema::dropIfExists('trail_quotas');
        Schema::dropIfExists('hiking_trails');
        Schema::dropIfExists('basecamp_settings');
        Schema::dropIfExists('user_basecamps');
        Schema::dropIfExists('basecamps');
        Schema::dropIfExists('mountains');
    }
};
