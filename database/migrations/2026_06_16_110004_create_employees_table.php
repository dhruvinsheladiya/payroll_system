<?php

use App\Enums\EmploymentType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();

            // One-to-one with the login identity. Name + email live on `users`;
            // this table is purely the employment profile.
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            // Auto-generated EMP-0001 (Employee model creating event, withTrashed()).
            $table->string('employee_code', 20)->unique();

            $table->string('phone', 20)->nullable();
            $table->date('date_of_joining')->index();

            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('designation_id')->constrained()->restrictOnDelete();

            // EmploymentType backed enum stored as string (no DB ENUM).
            $table->string('employment_type')->default(EmploymentType::FullTime->value)->index();

            // Money: decimal(12,2), never float.
            $table->decimal('basic_salary', 12, 2)->default(0);

            // Active / Inactive employment status.
            $table->boolean('is_active')->default(true)->index();

            $table->softDeletes(); // archive acts here, never on the login
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
