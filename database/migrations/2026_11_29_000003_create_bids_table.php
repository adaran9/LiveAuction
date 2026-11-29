<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auction_id')->constrained()->cascadeOnDelete();
            // Null after the bidder deletes the account; bidder_no keeps the public label.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('bidder_no');
            $table->unsignedBigInteger('amount');
            $table->timestamp('created_at')->nullable();

            // Backstop: two bids can never share an amount on one auction.
            $table->unique(['auction_id', 'amount']);
            $table->index(['user_id', 'auction_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bids');
    }
};
