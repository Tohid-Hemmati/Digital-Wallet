<?php

namespace App\Console\Commands;

use App\Models\Wallet;
use App\Models\Transaction;
use App\Enums\TransactionTypeEnum;
use App\Enums\TransactionStatusEnum;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class WalletDailyReconciliation extends Command
{
    protected $signature = 'wallet:daily-reconciliation 
                            {--date= : Date to reconcile (Y-m-d format, defaults to yesterday)}';

    protected $description = 'Daily reconciliation report: Compare expected vs actual wallet balances';

    public function handle(): int
    {
        $date = $this->option('date') 
            ? \Carbon\Carbon::parse($this->option('date')) 
            : now()->subDay();

        $this->info("Starting daily reconciliation for {$date->format('Y-m-d')}...");

        $discrepancies = [];
        $wallets = Wallet::all();

        foreach ($wallets as $wallet) {
            $expectedBalance = $this->calculateExpectedBalance($wallet, $date);
            $actualBalance = (float) $wallet->balance;

            if (abs($expectedBalance - $actualBalance) > 0.01) { // Allow 0.01 tolerance
                $discrepancies[] = [
                    'wallet_id' => $wallet->id,
                    'user_id' => $wallet->user_id,
                    'currency' => $wallet->currency->value,
                    'expected_balance' => $expectedBalance,
                    'actual_balance' => $actualBalance,
                    'difference' => $actualBalance - $expectedBalance,
                ];

                $this->warn("Discrepancy found for wallet {$wallet->id}: Expected {$expectedBalance}, Actual {$actualBalance}");
            }
        }

        $report = $this->generateReport($date, $discrepancies);

        Log::info('Daily Reconciliation Report', $report);

        if (!empty($discrepancies)) {
            $this->sendAdminNotification($report);
            $this->error("Found " . count($discrepancies) . " discrepancies. Admin notified.");
            return Command::FAILURE;
        }

        $this->info("Reconciliation completed successfully. No discrepancies found.");
        return Command::SUCCESS;
    }

    private function calculateExpectedBalance(Wallet $wallet, $date): float
    {
        $endOfDay = $date->copy()->endOfDay();

        $transactions = Transaction::where('wallet_id', $wallet->id)
            ->where('created_at', '<=', $endOfDay)
            ->where('status', TransactionStatusEnum::COMPLETED)
            ->get();

        $balance = 0.00;

        foreach ($transactions as $transaction) {
            $amount = (float) $transaction->amount;
            $fee = (float) $transaction->fee;

            match($transaction->transaction_type) {
                TransactionTypeEnum::DEPOSIT => $balance += $amount,
                TransactionTypeEnum::WITHDRAWAL => $balance -= $amount,
                TransactionTypeEnum::TRANSFER => $balance -= ($amount + $fee), // Outgoing
                TransactionTypeEnum::REFUND => $balance += $amount,
            };
        }

        $incomingTransfers = DB::table('transfers')
            ->join('transactions', 'transfers.transaction_id', '=', 'transactions.id')
            ->where('transfers.to_wallet_id', $wallet->id)
            ->where('transactions.status', TransactionStatusEnum::COMPLETED->value)
            ->where('transactions.created_at', '<=', $endOfDay)
            ->sum('transfers.amount');

        $balance += (float) $incomingTransfers;

        return round($balance, 2);
    }

    private function generateReport($date, array $discrepancies): array
    {
        return [
            'date' => $date->format('Y-m-d'),
            'total_wallets_checked' => Wallet::count(),
            'discrepancies_count' => count($discrepancies),
            'discrepancies' => $discrepancies,
            'generated_at' => now()->toISOString(),
        ];
    }

    private function sendAdminNotification(array $report): void
    {
        $adminEmails = config('app.admin_emails', []);

        foreach ($adminEmails as $email) {
            Mail::raw(
                "Daily Reconciliation Report\n\n" . 
                "Date: {$report['date']}\n" .
                "Discrepancies: {$report['discrepancies_count']}\n\n" .
                json_encode($report['discrepancies'], JSON_PRETTY_PRINT),
                function ($message) use ($email) {
                    $message->to($email)
                        ->subject('Daily Reconciliation - Discrepancies Found');
                }
            );
        }
    }
}
