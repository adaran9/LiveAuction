<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auctions', function (Blueprint $table) {
            // Cents. The reserve is never shown to buyers; buy now is public.
            $table->unsignedBigInteger('reserve_price')->nullable()->after('current_price');
            $table->unsignedBigInteger('buy_now_price')->nullable()->after('reserve_price');
        });
    }

    public function down(): void
    {
        Schema::table('auctions', function (Blueprint $table) {
            $table->dropColumn(['reserve_price', 'buy_now_price']);
        });
    }
};
