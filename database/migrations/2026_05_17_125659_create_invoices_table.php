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
        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->decimal('amount_usd', 15, 2);
            $table->decimal('amount_crypto', 18, 8);
            $table->enum('currency', ['BTC', 'ETH', 'USDT']);
            $table->decimal('rate_at_creation', 15);
            $table->string('wallet_address', 64);
            $table->enum('status', ['pending', 'confirmed', 'settled', 'expired'])
                ->default('pending');
            $table->string('tx_hash', 128)->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
