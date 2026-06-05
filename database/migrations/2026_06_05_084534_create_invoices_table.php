<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('merchant_id');
            $table->foreign('merchant_id')
                ->references('id')
                ->on('merchants')
                ->cascadeOnDelete();

            // Суммы
            $table->decimal('amount_usd', 12, 2);       // Исходная сумма в USD
            $table->decimal('amount_crypto', 18, 8);     // Конвертированная сумма
            $table->enum('currency', ['BTC', 'ETH', 'USDT']);
            $table->decimal('rate_at_creation', 18, 8);  // Курс зафиксированный при создании
            $table->string('rate_source')->default('go-service'); // источник курса

            // Кошелёк для оплаты
            $table->string('wallet_address');
            $table->uuid('wallet_id')->nullable();
            $table->foreign('wallet_id')
                ->references('id')
                ->on('wallets')
                ->nullOnDelete();

            // Статус жизненного цикла
            // pending   → ожидает оплаты
            // confirming → транзакция найдена, ждём подтверждений
            // confirmed  → нужное кол-во подтверждений получено
            // settled    → финальный статус, средства зачислены
            // expired    → TTL 30 мин истёк без оплаты
            // failed     → ошибка или неверная сумма
            $table->enum('status', [
                'pending',
                'confirming',
                'confirmed',
                'settled',
                'expired',
                'failed',
            ])->default('pending');

            // Метаданные от мерчанта
            $table->string('order_id')->nullable();    // ID заказа в системе мерчанта
            $table->text('description')->nullable();
            $table->string('redirect_url')->nullable(); // Куда редиректить после оплаты
            $table->json('metadata')->nullable();       // Произвольные данные

            $table->timestamp('expires_at');            // created_at + 30 минут
            $table->timestamps();
            $table->softDeletes();

            $table->index(['merchant_id', 'status']);
            $table->index(['merchant_id', 'created_at']);
            $table->index(['wallet_address', 'status']);
            $table->index('expires_at');
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
