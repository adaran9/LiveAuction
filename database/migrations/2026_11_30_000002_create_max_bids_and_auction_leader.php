<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Proxy bidding: each bidder's private maximum per auction. Never sent to other users.
        Schema::create('max_bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            // When this amount was set: equal maximums are won by the earlier one.
            $table->timestamp('set_at', 6);
            $table->unique(['auction_id', 'user_id']);
        });

        Schema::table('auctions', function (Blueprint $table) {
            // The current leader, decided under the auction lock (ties make amounts ambiguous).
            $table->foreignId('leader_id')->nullable()->after('current_price')->constrained('users')->nullOnDelete();
            // Bumped by every bid so the locking UPDATE always changes a row (MySQL counts changed rows).
            $table->unsignedInteger('bid_seq')->default(0)->after('leader_id');
        });
    }

    public function down(): void
    {
        Schema::table('auctions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('leader_id');
            $table->dropColumn('bid_seq');
        });
        Schema::dropIfExists('max_bids');
    }
};
