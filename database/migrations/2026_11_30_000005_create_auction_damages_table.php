<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Condition report: one row per damage on a fixed body zone (App\Enums\DamageZone).
        Schema::create('auction_damages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auction_id')->constrained()->cascadeOnDelete();
            $table->string('zone', 30);
            $table->string('type', 20);
            $table->string('severity', 10);
            $table->string('note', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auction_damages');
    }
};
