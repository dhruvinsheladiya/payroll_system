<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // Polymorphic target (employee, payroll, leave, ...). morphs() indexes the pair.
            $table->morphs('auditable');

            // e.g. created / updated / deleted / restored / leave_status_changed /
            // salary_changed / payroll_generated.
            $table->string('event')->index();

            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            // Acting user — set explicitly so it is correct in CLI/queue/seeders
            // where auth()->id() is null.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('description')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
