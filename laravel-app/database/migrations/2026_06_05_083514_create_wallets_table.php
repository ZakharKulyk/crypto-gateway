<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;




return new class extends Migration {
    public function up(): void
    {

        Schema::create('wallets', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->enum('currency', ['BTC', 'ETH', 'USDT']);
            $address = $table->string('address');
            if (DB::getDriverName() === 'mysql') {
                $address->collation('utf8mb4_bin');
            }
            $table->string('network')->default('mainnet'); // mainnet / testnet

            $table->uuid('merchant_id')->nullable();
            $table->foreign('merchant_id')
                ->references('id')
                ->on('merchants')
                ->nullOnDelete();

            $table->boolean('is_active')->default(true);
            $table->timestamp('reserved_at')->nullable();
            $table->timestamps();

            $table->unique(['currency', 'network', 'address']);
            $table->index(['merchant_id', 'currency', 'network', 'is_active', 'reserved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
