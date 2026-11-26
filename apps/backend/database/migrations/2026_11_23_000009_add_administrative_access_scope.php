<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('is_active')->default(true));
        Schema::table('roles', fn (Blueprint $table) => $table->boolean('is_active')->default(true));
        Schema::table('user_basecamps', function (Blueprint $table): void {
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::create('user_mountains', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('mountain_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'mountain_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_mountains');
        Schema::table('user_basecamps', fn (Blueprint $table) => $table->dropColumn(['assigned_at', 'revoked_at', 'is_active']));
        Schema::table('roles', fn (Blueprint $table) => $table->dropColumn('is_active'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_active'));
    }
};
