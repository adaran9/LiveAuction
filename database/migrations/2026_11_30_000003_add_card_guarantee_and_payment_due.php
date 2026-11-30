<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Simulated card on file: never the number, only what a real gateway would return.
            $table->string('card_brand', 20)->nullable();
            $table->char('card_last4', 4)->nullable();
            $table->string('card_token', 40)->nullable();
            // Account guarantee: held on the first bid, forfeited at 3 overdue payments.
            $table->string('guarantee_status', 10)->default('none');
            $table->unsignedInteger('guarantee_amount')->nullable();
            $table->string('guarantee_reference', 40)->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->timestamp('due_at')->nullable()->after('status');
            $table->index(['user_id', 'status', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'status', 'due_at']);
            $table->dropColumn('due_at');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['card_brand', 'card_last4', 'card_token', 'guarantee_status', 'guarantee_amount', 'guarantee_reference']);
        });
    }
};
