<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auction_images', function (Blueprint $table) {
            // Author and license for photos that require attribution (e.g. CC BY-SA).
            $table->string('credit', 300)->nullable()->after('position');
            $table->string('credit_url', 500)->nullable()->after('credit');
        });
    }

    public function down(): void
    {
        Schema::table('auction_images', function (Blueprint $table) {
            $table->dropColumn(['credit', 'credit_url']);
        });
    }
};
