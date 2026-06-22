<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;




return new class extends Migration {
    public function up(): void
    {

        Schema::create('wallets', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->enum('currency', ['BTC', 'ETH', 'USDT']);
            $table->string('address');
            $table->string('network')->default('mainnet'); // mainnet / testnet

            // null because of system wallets, which are not tied to any merchant
            // for project 1 system wallet for each currency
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
