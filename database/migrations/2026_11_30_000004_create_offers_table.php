<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Offers between the seller and the highest bidder when the reserve was not met (24 h window).
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auction_id')->constrained()->cascadeOnDelete();
            $table->string('from_role', 6); // seller | buyer
            $table->unsignedBigInteger('amount');
            $table->string('status', 10)->default('pending'); // pending | accepted | declined | countered
            $table->timestamps();
            $table->index(['auction_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
