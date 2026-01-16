<?php

namespace App\Repositories\Eloquent;

use App\Models\FraudAlert;
use App\Repositories\Contracts\FraudAlertRepositoryInterface;
use App\Enums\FraudRuleTypeEnum;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class FraudAlertRepository implements FraudAlertRepositoryInterface
{
    public function find(string $id): ?FraudAlert
    {
        return FraudAlert::find($id);
    }

    public function create(array $data): FraudAlert
    {
        return FraudAlert::create($data);
    }

    public function update(FraudAlert $fraudAlert, array $data): FraudAlert
    {
        $fraudAlert->update($data);
        return $fraudAlert->fresh();
    }

    public function findByUserId(string $userId, int $perPage = 15): LengthAwarePaginator
    {
        return FraudAlert::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function findByRuleType(FraudRuleTypeEnum $ruleType, int $perPage = 15): LengthAwarePaginator
    {
        return FraudAlert::where('rule_type', $ruleType)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function getUnresolvedAlerts(int $perPage = 15): LengthAwarePaginator
    {
        return FraudAlert::where('is_resolved', false)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function getSuspiciousActivityReport(): array
    {
        $sevenDaysAgo = now()->subDays(7);

        $results = DB::table('fraud_alerts as fa')
            ->join('users as u', 'fa.user_id', '=', 'u.id')
            ->leftJoin('transactions as t', 'fa.transaction_id', '=', 't.id')
            ->where('fa.created_at', '>=', $sevenDaysAgo)
            ->where('fa.is_resolved', false)
            ->selectRaw('
                u.id as user_id,
                u.name,
                u.email,
                fa.rule_type,
                COUNT(*) as trigger_count,
                SUM(COALESCE(t.amount, 0)) as total_flagged_amount,
                MAX(fa.severity) as max_severity,
                MAX(fa.created_at) as last_triggered_at
            ')
            ->groupBy('u.id', 'u.name', 'u.email', 'fa.rule_type')
            ->orderBy('trigger_count', 'desc')
            ->orderBy('total_flagged_amount', 'desc')
            ->get();

        $report = [];
        foreach ($results as $row) {
            $userId = $row->user_id;
            
            if (!isset($report[$userId])) {
                $report[$userId] = [
                    'user_id' => $userId,
                    'name' => $row->name,
                    'email' => $row->email,
                    'total_triggers' => 0,
                    'total_flagged_amount' => 0,
                    'max_severity' => 'low',
                    'rules' => [],
                ];
            }

            $report[$userId]['total_triggers'] += (int) $row->trigger_count;
            $report[$userId]['total_flagged_amount'] += (float) $row->total_flagged_amount;
            
            if ($row->max_severity === 'high') {
                $report[$userId]['max_severity'] = 'high';
            } elseif ($row->max_severity === 'medium' && $report[$userId]['max_severity'] !== 'high') {
                $report[$userId]['max_severity'] = 'medium';
            }

            $report[$userId]['rules'][] = [
                'rule_type' => $row->rule_type,
                'trigger_count' => (int) $row->trigger_count,
                'flagged_amount' => (float) $row->total_flagged_amount,
                'last_triggered_at' => $row->last_triggered_at,
            ];
        }

        return array_values($report);
    }
}
