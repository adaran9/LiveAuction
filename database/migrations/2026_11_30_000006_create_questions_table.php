<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auction_id')->constrained()->cascadeOnDelete();
            // Who asked is kept only to tell them about the answer; it is never shown.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('body', 500);
            $table->text('answer')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
            $table->index(['auction_id', 'answered_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
