<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('merchants', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('company_name')->nullable();
            $table->string('website')->nullable();


            $table->enum('status', [
                'pending_verification',
                'active',
                'suspended',
            ])->default('pending_verification');

            $table->string('webhook_url')->nullable();
            $table->string('webhook_secret')->nullable();


            $table->integer('api_requests_count')->default(0);
            $table->timestamp('api_requests_reset_at')->nullable();

            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index('email');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchants');
    }
};
