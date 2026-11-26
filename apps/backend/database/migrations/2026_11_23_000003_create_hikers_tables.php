<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hikers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('full_name', 255);
            $table->date('birth_date')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('identity_type', 40)->nullable();
            $table->text('identity_number')->nullable();
            $table->timestamps();
            $table->unique('user_id');
        });

        Schema::create('hiker_emergency_contacts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hiker_id')->constrained('hikers')->restrictOnDelete();
            $table->string('name', 255);
            $table->string('relationship', 80);
            $table->string('phone', 40);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hiker_emergency_contacts');
        Schema::dropIfExists('hikers');
    }
};
