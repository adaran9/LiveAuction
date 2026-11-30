<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auctions', function (Blueprint $table) {
            // Hidden by an admin: out of every list, no bids; the seller sees the reason.
            $table->timestamp('hidden_at')->nullable();
            $table->string('hidden_reason', 200)->nullable();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 20); // fraud | wrong_info | offensive | duplicate | other
            $table->string('note', 500)->nullable();
            $table->string('status', 10)->default('open'); // open | dismissed | actioned
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['auction_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
        Schema::table('auctions', function (Blueprint $table) {
            $table->dropColumn(['hidden_at', 'hidden_reason']);
        });
    }
};
