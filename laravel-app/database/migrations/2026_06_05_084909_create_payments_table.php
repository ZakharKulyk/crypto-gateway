<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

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

            // data from blockchain
            $table->string('tx_hash', 128);
            $table->string('chain', 48);
            $index = $table->string('transfer_index', 128);
            if (DB::getDriverName() === 'mysql') {
                $index->collation('utf8mb4_bin');
            }
            $table->string('from_address')->nullable();
            $table->string('to_address');
            $table->decimal('amount_received', 18, 8);
            $table->enum('network', ['bitcoin', 'ethereum', 'tron']);

            // confirmations
            // BTC: 1 for small sums, 3+ for big
            // ETH: 12
            // USDT (TRC-20): 19
            $table->unsignedInteger('confirmations')->default(0);
            $table->unsignedInteger('confirmations_required');
            $table->unsignedBigInteger('block_number')->nullable();

            $table->timestamp('detected_at')->nullable();    // when transaction foind
            $table->timestamp('confirmed_at')->nullable();   // when was fully confirmed

            $table->timestamps();

            $table->index(['invoice_id']);
            $table->unique(['network', 'chain', 'tx_hash', 'transfer_index']);
            $table->index(['tx_hash']);
            $table->index(['to_address', 'network']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
