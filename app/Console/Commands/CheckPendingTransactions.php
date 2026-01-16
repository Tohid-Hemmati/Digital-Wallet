<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Enums\TransactionStatusEnum;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CheckPendingTransactions extends Command
{
    protected $signature = 'transactions:check-pending 
                            {--hours=24 : Hours threshold for pending transactions}
                            {--auto-expire : Automatically expire transactions older than threshold}';

    protected $description = 'Check pending review transactions older than threshold and notify admin';

    public function handle(): int
    {
        $hours = (int) $this->option('hours');
        $threshold = now()->subHours($hours);

        $this->info("Checking pending review transactions older than {$hours} hours...");

        $pendingTransactions = Transaction::where('status', TransactionStatusEnum::PENDING_REVIEW)
            ->where('created_at', '<=', $threshold)
            ->with(['wallet.user', 'transfer'])
            ->get();

        if ($pendingTransactions->isEmpty()) {
            $this->info("No pending transactions found.");
            return Command::SUCCESS;
        }

        $this->warn("Found {$pendingTransactions->count()} pending transactions older than {$hours} hours.");

        Log::warning('Pending Review Transactions', [
            'count' => $pendingTransactions->count(),
            'threshold' => $threshold->toISOString(),
            'transactions' => $pendingTransactions->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'wallet_id' => $transaction->wallet_id,
                    'amount' => $transaction->amount,
                    'created_at' => $transaction->created_at->toISOString(),
                    'age_hours' => $transaction->created_at->diffInHours(now()),
                ];
            })->toArray(),
        ]);

        $this->sendAdminNotification($pendingTransactions, $hours);

        if ($this->option('auto-expire')) {
            $this->autoExpireTransactions($pendingTransactions);
        }

        return Command::SUCCESS;
    }

    private function sendAdminNotification($transactions, int $hours): void
    {
        $adminEmails = config('app.admin_emails', []);

        $summary = "Pending Review Transactions Report\n\n";
        $summary .= "Threshold: {$hours} hours\n";
        $summary .= "Found: {$transactions->count()} transactions\n\n";

        foreach ($transactions as $transaction) {
            $summary .= "Transaction ID: {$transaction->id}\n";
            $summary .= "Amount: {$transaction->amount} {$transaction->currency->value}\n";
            $summary .= "User: {$transaction->wallet->user->name} ({$transaction->wallet->user->email})\n";
            $summary .= "Created: {$transaction->created_at->format('Y-m-d H:i:s')}\n";
            $summary .= "Age: {$transaction->created_at->diffInHours(now())} hours\n\n";
        }

        foreach ($adminEmails as $email) {
            Mail::raw($summary, function ($message) use ($email) {
                $message->to($email)
                    ->subject('Pending Review Transactions Alert');
            });
        }
    }

    private function autoExpireTransactions($transactions): void
    {
        $this->info("Auto-expiring {$transactions->count()} transactions...");

        foreach ($transactions as $transaction) {
            $transaction->update([
                'status' => TransactionStatusEnum::FAILED,
                'description' => $transaction->description . ' [Auto-expired after 24 hours]',
            ]);
        }

        $this->info("Transactions auto-expired.");
    }
}
