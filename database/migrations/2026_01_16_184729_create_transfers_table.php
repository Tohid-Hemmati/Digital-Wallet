<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('from_wallet_id');
            $table->uuid('to_wallet_id');
            $table->uuid('transaction_id');
            $table->decimal('amount', 20, 2);
            $table->decimal('fee', 20, 2)->default(0.00);
            $table->enum('status', ['completed', 'pending', 'failed', 'refunded'])->default('pending');
            $table->timestamps();
            
            $table->foreign('from_wallet_id')->references('id')->on('wallets')->onDelete('cascade');
            $table->foreign('to_wallet_id')->references('id')->on('wallets')->onDelete('cascade');
            $table->foreign('transaction_id')->references('id')->on('transactions')->onDelete('cascade');
            
            $table->index('from_wallet_id');
            $table->index('to_wallet_id');
            $table->index('created_at');
            $table->index(['from_wallet_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfers');
    }
};
