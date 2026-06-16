<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_slips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->constrained()->cascadeOnDelete();
            // Denormalised for fast employee slip-history queries.
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();

            $table->string('slip_number')->unique();

            // Stored PDF location on the private 'slips' disk.
            $table->string('file_disk')->default('slips');
            $table->string('file_path')->nullable();

            // A forced payroll re-run supersedes the prior slip rather than deleting it.
            $table->boolean('is_current')->default(true)->index();
            $table->dateTime('generated_at')->nullable();

            $table->timestamps();

            $table->index(['employee_id', 'is_current']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_slips');
    }
};
