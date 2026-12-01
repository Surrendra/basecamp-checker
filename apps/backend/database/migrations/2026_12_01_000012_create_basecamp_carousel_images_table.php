<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('basecamp_carousel_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('basecamp_id')->constrained()->restrictOnDelete();
            $table->string('path', 255)->unique();
            $table->string('caption', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->timestamps();
            $table->index(['basecamp_id', 'sort_order', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('basecamp_carousel_images');
    }
};
