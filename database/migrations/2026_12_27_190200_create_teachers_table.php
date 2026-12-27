<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What only a teacher has. Their name and login are in users, and personal details in profiles. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            // Both are deleted together, see PersonService.
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->string('employee_no', 30)->unique();
            $table->date('joining_date');
            $table->string('status', 20);
            $table->string('designation', 100);
            $table->string('qualification');
            $table->string('specialization')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teachers');
    }
};
