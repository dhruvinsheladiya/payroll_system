<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per work session (a single clock-in/clock-out pair). A day may
        // have many; `clock_out` is null while the session is open. The parent
        // `attendances` row is the recomputed daily summary.
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained()->cascadeOnDelete();

            $table->dateTime('clock_in');
            $table->dateTime('clock_out')->nullable();

            // Worked minutes for this session, set when it is closed.
            $table->unsignedInteger('duration_minutes')->nullable();

            $table->timestamps();

            $table->index(['attendance_id', 'clock_in']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_sessions');
    }
};
