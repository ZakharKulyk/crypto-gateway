<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Снапшоты курсов из Go-сервиса
        // Нужны для: аудита, бэкапа если Redis упал, аналитики
        Schema::create('exchange_rate_snapshots', function (Blueprint $table) {
            $table->id();
            $table->enum('currency', ['BTC', 'ETH', 'USDT']);
            $table->decimal('usd_rate', 18, 8);        // 1 BTC = X USD
            $table->string('source');                  // binance | coingecko | fallback
            $table->timestamp('fetched_at');
            $table->timestamps();

            $table->index(['currency', 'fetched_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rate_snapshots');
    }
};
