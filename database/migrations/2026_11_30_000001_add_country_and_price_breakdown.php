<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auctions', function (Blueprint $table) {
            // ISO-2; nullable only for listings created before countries existed.
            $table->char('country', 2)->nullable()->after('location');
        });

        // amount stays the hammer price; the buyer's costs are fixed when they pay (destination known).
        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedInteger('commission')->nullable()->after('amount');
            $table->unsignedInteger('auction_fee')->nullable()->after('commission');
            $table->unsignedInteger('vat')->nullable()->after('auction_fee');
            $table->unsignedInteger('transport')->nullable()->after('vat');
            $table->char('destination_country', 2)->nullable()->after('transport');
            $table->unsignedBigInteger('total')->nullable()->after('destination_country');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['commission', 'auction_fee', 'vat', 'transport', 'destination_country', 'total']);
        });
        Schema::table('auctions', function (Blueprint $table) {
            $table->dropColumn('country');
        });
    }
};
