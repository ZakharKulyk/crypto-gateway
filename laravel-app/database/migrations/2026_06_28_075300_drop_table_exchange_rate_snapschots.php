<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('exchange_rate_snapshots');

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('exchange_rate_snapshots', function (Blueprint $table) {
            $table->id();
            $table->enum('currency', ['BTC', 'ETH', 'USDT']);
            $table->decimal('usd_rate', 18, 8);
            $table->string('source');
            $table->timestamp('fetched_at');
            $table->timestamps();

            $table->index(['currency', 'fetched_at']);
        });
    }
};
