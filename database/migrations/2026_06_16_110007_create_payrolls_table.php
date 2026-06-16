<?php

use App\Enums\PayrollStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();

            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month'); // 1-12

            $table->string('status')->default(PayrollStatus::Pending->value)->index();

            // --- Salary breakdown snapshot (money: decimal(12,2), never float) ---
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->decimal('house_allowance', 12, 2)->default(0);
            $table->decimal('travel_allowance', 12, 2)->default(0);
            $table->decimal('overtime_amount', 12, 2)->default(0);
            $table->decimal('leave_deduction', 12, 2)->default(0); // unpaid-leave deduction
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('other_deductions', 12, 2)->default(0);
            $table->decimal('net_salary', 12, 2)->default(0);

            // --- Attendance summary snapshot (frozen at generation time) ---
            $table->unsignedSmallInteger('payable_days')->default(0);
            $table->unsignedSmallInteger('present_days')->default(0);
            $table->unsignedSmallInteger('absent_days')->default(0);
            $table->unsignedSmallInteger('half_days')->default(0);
            $table->unsignedSmallInteger('leave_days')->default(0);
            $table->unsignedSmallInteger('unpaid_leave_days')->default(0);
            $table->decimal('overtime_hours', 6, 2)->default(0);
            $table->unsignedSmallInteger('late_count')->default(0);

            // Full immutable snapshot (employee + breakdown) used to render the slip.
            $table->json('snapshot')->nullable();

            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('processed_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            // One payroll per employee per month — idempotency anchor.
            $table->unique(['employee_id', 'year', 'month']);
            $table->index(['year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
