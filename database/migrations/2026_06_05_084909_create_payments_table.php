<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('invoice_id');
            $table->foreign('invoice_id')
                ->references('id')
                ->on('invoices')
                ->cascadeOnDelete();

            // Данные из блокчейна
            $table->string('tx_hash')->unique();
            $table->string('from_address')->nullable();
            $table->string('to_address');
            $table->decimal('amount_received', 18, 8);
            $table->enum('network', ['bitcoin', 'ethereum', 'tron']); // TRC-20 USDT в Tron

            // Подтверждения
            // BTC: 1 для малых сумм, 3+ для крупных
            // ETH: 12 стандарт
            // USDT (TRC-20): 19
            $table->unsignedInteger('confirmations')->default(0);
            $table->unsignedInteger('confirmations_required');
            $table->unsignedBigInteger('block_number')->nullable();

            $table->timestamp('detected_at')->nullable();    // Когда транзакция найдена
            $table->timestamp('confirmed_at')->nullable();   // Когда достигнут нужный порог

            $table->timestamps();

            $table->index(['invoice_id']);
            $table->index(['tx_hash']);
            $table->index(['to_address', 'network']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
