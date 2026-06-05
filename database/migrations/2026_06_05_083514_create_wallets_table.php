<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;




return new class extends Migration {
    public function up(): void
    {
        // Кошельки - в учебной версии фиксированные адреса из .env
        // В проде: динамическая генерация HD Wallet (BIP-32/44)
        Schema::create('wallets', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->enum('currency', ['BTC', 'ETH', 'USDT']);
            $table->string('address');
            $table->string('network')->default('mainnet'); // mainnet / testnet

            // NULL = системный кошелёк (из .env), UUID = кошелёк мерчанта
            // Для учебного проекта: один системный кошелёк на валюту
            $table->uuid('merchant_id')->nullable();
            $table->foreign('merchant_id')
                ->references('id')
                ->on('merchants')
                ->nullOnDelete();

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['currency', 'address']);
            $table->index(['currency', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
