<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portals', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug', 50)->unique();
            $table->string('portal_link', 2048)->nullable();
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_down')->default(false)->index();
            $table->text('maintenance_message')->nullable();
            $table->string('maintenance_secret_key', 64);
            $table->timestamp('down_at')->nullable();
            $table->timestamp('up_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portals');
    }
};
