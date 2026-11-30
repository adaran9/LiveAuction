<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
            // Blocked accounts cannot log in and their listings leave the catalogue.
            $table->timestamp('blocked_at')->nullable();
            $table->string('blocked_reason', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'blocked_at', 'blocked_reason']);
        });
    }
};
