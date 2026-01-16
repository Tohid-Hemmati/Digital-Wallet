<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('wallet_id');
            $table->enum('transaction_type', ['deposit', 'withdrawal', 'transfer', 'refund']);
            $table->decimal('amount', 20, 2);
            $table->decimal('fee', 20, 2)->default(0.00);
            $table->char('currency', 3);
            $table->enum('status', ['pending', 'completed', 'failed', 'pending_review'])->default('pending');
            $table->uuid('related_transaction_id')->nullable();
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->string('idempotency_key')->unique()->nullable();
            $table->uuid('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('wallet_id')->references('id')->on('wallets')->onDelete('cascade');
            $table->foreign('reviewed_by')->references('id')->on('users')->onDelete('set null');
            
            $table->index('wallet_id');
            $table->index('status');
            $table->index('transaction_type');
            $table->index('created_at');
            $table->index('idempotency_key');
            $table->index(['wallet_id', 'created_at']);
        });
        

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreign('related_transaction_id')->references('id')->on('transactions')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
