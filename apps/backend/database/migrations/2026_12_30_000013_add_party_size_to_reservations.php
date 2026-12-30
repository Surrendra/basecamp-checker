<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Walk-in registrations may record the group as a head count without a profile per member.
        Schema::table('reservations', function (Blueprint $table): void {
            $table->unsignedSmallInteger('party_size')->nullable()->after('type');
        });

        DB::statement('ALTER TABLE `reservations` ADD CONSTRAINT `reservation_party_size` CHECK (party_size IS NULL OR party_size BETWEEN 1 AND 200)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `reservations` DROP CONSTRAINT `reservation_party_size`');

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn('party_size');
        });
    }
};
