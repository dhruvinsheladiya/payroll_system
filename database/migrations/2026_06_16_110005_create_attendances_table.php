<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Per-day attendance SUMMARY. The actual punches live in
        // `attendance_sessions` (multiple per day); every column below is
        // derived from those sessions by the AttendanceService.
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('date');

            // First clock-in and last clock-out across the day's sessions.
            $table->dateTime('first_in')->nullable();
            $table->dateTime('last_out')->nullable();

            // Worked time = sum of session durations; break = the gaps between
            // sessions (span first_in→last_out minus worked time).
            $table->unsignedInteger('total_work_minutes')->default(0);
            $table->unsignedInteger('total_break_minutes')->default(0);

            $table->unsignedInteger('late_minutes')->default(0);
            $table->decimal('overtime_hours', 5, 2)->default(0);

            // AttendanceStatus backed enum stored as string.
            $table->string('status')->index();

            $table->string('remarks')->nullable();
            $table->timestamps();

            // One summary row per employee per day.
            $table->unique(['employee_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
