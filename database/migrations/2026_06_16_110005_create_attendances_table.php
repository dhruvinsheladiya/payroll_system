<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('date');

            $table->dateTime('clock_in')->nullable();
            $table->dateTime('clock_out')->nullable();

            // Auto-calculated by the attendance service.
            $table->decimal('total_hours', 5, 2)->default(0);
            $table->unsignedInteger('late_minutes')->default(0);
            $table->decimal('overtime_hours', 5, 2)->default(0);

            // AttendanceStatus backed enum stored as string.
            $table->string('status')->index();

            $table->string('remarks')->nullable();
            $table->timestamps();

            // One attendance row per employee per day (idempotency / no double clock-in).
            $table->unique(['employee_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
