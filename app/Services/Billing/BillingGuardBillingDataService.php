<?php

namespace App\Services\Billing;

use App\Models\PayrollPeriod;
use App\Models\Client;
use App\Models\Payroll;

/**
 * Combines guard-level attendance/rate details with contract-cost components.
 * Read-only with respect to payroll and DTR records.
 */
class BillingGuardBillingDataService
{
    protected BillingGuardDetailService $details;
    protected BillingContractCostCalculator $costs;

    public function __construct(
        BillingGuardDetailService $details,
        BillingContractCostCalculator $costs
    ) {
        $this->details = $details;
        $this->costs = $costs;
    }

    /** Return area -> branch -> guard rows with regional rate and cost columns. */
    public function buildForPeriod(PayrollPeriod $period): array
    {
        $result = $this->details->buildForPeriod($period);
        $clientIds = collect($result['areas'])->pluck('client_id')->filter()->unique();
        $clients = Client::whereIn('id', $clientIds)->get()->keyBy('id');

        // Simple Style Billing can pass through period allowances/reimbursements
        // already recorded in payroll. Allocate a user's period items across
        // their billable area/company assignments by attended-day share so an
        // employee working for multiple companies is not billed the full item twice.
        $payrolls = Payroll::with('items')
            ->where('payroll_period_id', $period->id)
            ->get()
            ->keyBy('user_id');
        $attendanceByUser = [];
        foreach ($result['areas'] as $areaData) {
            foreach (($areaData['branches'] ?? []) as $branchData) {
                foreach (($branchData['guards'] ?? []) as $guardData) {
                    $userId = (int) ($guardData['user_id'] ?? 0);
                    $attendanceByUser[$userId] = ($attendanceByUser[$userId] ?? 0) + (int) ($guardData['attended_days'] ?? 0);
                }
            }
        }

        foreach ($result['areas'] as &$areaData) {
            foreach (($areaData['branches'] ?? []) as &$branchData) {
                foreach (($branchData['guards'] ?? []) as &$guardData) {
                    $userId = (int) ($guardData['user_id'] ?? 0);
                    $payroll = $payrolls->get($userId);
                    $allowanceItems = $payroll ? $payroll->items->filter(function ($item) {
                        $code = strtoupper((string) $item->code);
                        return $item->type === 'earning'
                            && strpos($code, 'ALLOWANCE-') === 0;
                    }) : collect();
                    $totalAttendance = max(1, (int) ($attendanceByUser[$userId] ?? 0));
                    $share = (int) ($guardData['attended_days'] ?? 0) / $totalAttendance;
                    $guardData['billing_allowances'] = $allowanceItems->map(function ($item) use ($share) {
                        return [
                            'payroll_item_id' => $item->id,
                            'code' => $item->code,
                            'description' => $item->description,
                            'amount' => round((float) $item->amount * $share, 2),
                        ];
                    })->values()->all();
                    $guardData['billing_allowance_total'] = round(collect($guardData['billing_allowances'])->sum('amount'), 2);
                }
                unset($guardData);
            }
            unset($branchData);
        }
        unset($areaData);

        foreach ($result['areas'] as &$area) {
            $area['totals'] = [
                'guard_count' => 0,
                'attended_guard_days' => 0,
                'contract_cost_excluding_retirement' => 0.0,
                'retirement_contribution' => 0.0,
                'contract_cost_including_retirement' => 0.0,
            ];

            foreach ($area['branches'] as &$branch) {
                $branch['totals'] = [
                    'guard_count' => 0,
                    'attended_guard_days' => 0,
                    'contract_cost_excluding_retirement' => 0.0,
                    'retirement_contribution' => 0.0,
                    'contract_cost_including_retirement' => 0.0,
                ];

                foreach ($branch['guards'] as &$guard) {
                    // If regional rates changed during the period, retain the
                    // daily rates in detail and use the attended-day-weighted
                    // average for this period's per-guard cost schedule.
                    $rateByDate = [];
                    foreach ($guard['days'] as $day) {
                        if (!empty($day['attended'])) {
                            $rateByDate[$day['work_date']] = (float) $day['daily_rate'];
                        }
                    }
                    if (!$rateByDate) {
                        foreach ($guard['regional_rates_by_date'] as $rate) {
                            $rateByDate[] = (float) $rate['daily_rate'];
                        }
                    }
                    if (!$rateByDate) {
                        throw new \InvalidArgumentException('No regional daily rate is available for guard ID '.$guard['user_id'].'.');
                    }

                    $dailyRate = array_sum($rateByDate) / count($rateByDate);
                    $client = $clients->get($area['client_id'] ?? null);
                    $regionPrefix = strtoupper((string) ($area['region_type'] ?? 'NCR')) === 'PROVINCIAL' ? 'provincial' : 'ncr';
                    $settings = null;
                    // Client-specific contract-cost settings apply to both
                    // Contract-Based and Cebuana billing. Cebuana uses the same
                    // half-month contract base; only its fee/deduction treatment differs.
                    $billingStyle = $area['billing_style'] ?? 'contract_based';
                    if ($client && $client->contract_cost_config_enabled
                        && in_array($billingStyle, ['contract_based', 'cebuana'], true)) {
                        $settings = [
                            'sss_premium' => $client->{$regionPrefix.'_sss_premium'},
                            'ecc_contribution' => $client->{$regionPrefix.'_ecc_contribution'},
                            'philhealth_rate' => $client->{$regionPrefix.'_philhealth_rate'},
                            'pagibig_fund' => $client->{$regionPrefix.'_pagibig_fund'},
                            'uniform_allowance' => $client->{$regionPrefix.'_uniform_allowance'},
                        ];
                    }
                    $guard['contract_cost'] = $this->costs->calculate($dailyRate, $settings);
                    $guard['contract_cost_configuration'] = [
                        'enabled' => (bool) ($client && $client->contract_cost_config_enabled),
                        'region_type' => $regionPrefix,
                        'settings' => $settings,
                    ];
                    $guard['simple_contribution_configuration'] = ($client && ($area['billing_style'] ?? 'contract_based') === 'simple') ? [
                        'client_id' => (int) $client->id,
                        'enabled' => (bool) $client->contract_cost_config_enabled,
                        'region_type' => $regionPrefix,
                        'sss_monthly' => (float) ($client->{$regionPrefix.'_sss_premium'} ?? 0),
                        // Simple Style has its own monthly PhilHealth amount; do not use the percentage field.
                        'philhealth_monthly' => (float) ($client->{$regionPrefix.'_philhealth_monthly'} ?? 0),
                        'pagibig_monthly' => (float) ($client->{$regionPrefix.'_pagibig_fund'} ?? 0),
                        'ecc_monthly' => (float) ($client->{$regionPrefix.'_ecc_contribution'} ?? 0),
                        'uniform_monthly' => (float) ($client->{$regionPrefix.'_uniform_allowance'} ?? 0),
                        'night_differential_monthly' => (float) ($client->{$regionPrefix.'_night_differential_monthly'} ?? 0),
                    ] : null;
                    $guard['billing_daily_rate'] = round($dailyRate, 2);
                    $guard['billing_hourly_rate'] = round($dailyRate / 8, 6);

                    $area['totals']['guard_count']++;
                    $branch['totals']['guard_count']++;
                    $area['totals']['attended_guard_days'] += (int) $guard['attended_days'];
                    $branch['totals']['attended_guard_days'] += (int) $guard['attended_days'];
                    foreach (['contract_cost_excluding_retirement', 'retirement_contribution', 'contract_cost_including_retirement'] as $key) {
                        $amount = (float) $guard['contract_cost'][$key];
                        $area['totals'][$key] += $amount;
                        $branch['totals'][$key] += $amount;
                    }
                }
                unset($guard);
                foreach (['contract_cost_excluding_retirement', 'retirement_contribution', 'contract_cost_including_retirement'] as $key) {
                    $branch['totals'][$key] = round($branch['totals'][$key], 2);
                }
            }
            unset($branch);
            foreach (['contract_cost_excluding_retirement', 'retirement_contribution', 'contract_cost_including_retirement'] as $key) {
                $area['totals'][$key] = round($area['totals'][$key], 2);
            }
        }
        unset($area);

        return $result;
    }
}
