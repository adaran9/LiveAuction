<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auctions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('winner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description');

            // Money in integer cents.
            $table->unsignedBigInteger('starting_price');
            $table->unsignedBigInteger('min_increment');
            $table->unsignedBigInteger('current_price')->nullable();

            $table->timestamp('ends_at');
            $table->timestamp('closed_at')->nullable();

            // Car specs: one car per auction.
            $table->string('make');
            $table->string('model');
            $table->string('variant')->nullable();
            $table->date('first_registration');
            $table->unsignedInteger('mileage_km');
            $table->string('fuel');
            $table->string('transmission');
            $table->unsignedSmallInteger('power_kw');
            $table->unsignedSmallInteger('engine_cc')->nullable();
            $table->string('body_type');
            $table->string('color');
            $table->unsignedTinyInteger('doors');
            $table->unsignedTinyInteger('seats');
            $table->string('vin')->nullable();
            $table->string('location');
            $table->boolean('damaged')->default(false);

            $table->timestamps();

            $table->index(['closed_at', 'ends_at']);
            $table->index(['make', 'model']);
            $table->index('fuel');
            $table->index('first_registration');
            $table->index('mileage_km');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auctions');
    }
};
