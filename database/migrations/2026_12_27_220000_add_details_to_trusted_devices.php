<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** What lets the user recognise a device in the list. */
    public function up(): void
    {
        Schema::table('trusted_devices', function (Blueprint $table) {
            $table->string('ip_address', 45)->nullable()->after('token_hash');
            $table->text('user_agent')->nullable()->after('ip_address');
            $table->timestamp('last_used_at')->nullable()->after('user_agent');
        });
    }

    public function down(): void
    {
        Schema::table('trusted_devices', function (Blueprint $table) {
            $table->dropColumn(['ip_address', 'user_agent', 'last_used_at']);
        });
    }
};
