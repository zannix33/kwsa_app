<?php

namespace App\Services\Billing;

class BillingContractCostCalculator
{
    /** Calculate a guard's contract cost. Optional client settings override the legacy defaults. */
    public function calculate(float $dailyPayRate, ?array $settings = null): array
    {
        if ($dailyPayRate <= 0) {
            throw new \InvalidArgumentException('The regional daily pay rate must be greater than zero.');
        }

        $averagePayMonth = $dailyPayRate * 378 / 12;
        $thirteenthMonth = $dailyPayRate * 365 / 12 / 12;
        $fiveDayIncentive = $dailyPayRate * 5 / 12;
        // Preserve the existing retirement calculation; client settings do not override it.
        $retirementDays = 22.5;
        $retirementContribution = $dailyPayRate * 22.5 / 12;
        $sssPremium = (float) ($settings['sss_premium'] ?? 2200.00);
        $philHealth = $averagePayMonth * ((float) ($settings['philhealth_rate'] ?? 2.5) / 100);
        $pagIbig = (float) ($settings['pagibig_fund'] ?? 200.00);
        $eccContribution = (float) ($settings['ecc_contribution'] ?? 30.00);
        $uniformAllowance = (float) ($settings['uniform_allowance'] ?? 100.00);

        $contractCostExcludingRetirement = $averagePayMonth + $thirteenthMonth + $fiveDayIncentive
            + $uniformAllowance + $sssPremium + $philHealth + $pagIbig + $eccContribution;

        return [
            'daily_pay_rate' => round($dailyPayRate, 2),
            'average_pay_month' => round($averagePayMonth, 2),
            'thirteenth_month_pay' => round($thirteenthMonth, 2),
            'five_day_incentive' => round($fiveDayIncentive, 2),
            'uniform_allowance' => round($uniformAllowance, 2),
            'sss_premium' => round($sssPremium, 2),
            'philhealth' => round($philHealth, 2),
            'philhealth_rate' => (float) ($settings['philhealth_rate'] ?? 2.5),
            'pagibig' => round($pagIbig, 2),
            'ecc_contribution' => round($eccContribution, 2),
            'retirement_days' => $retirementDays,
            'retirement_contribution' => round($retirementContribution, 2),
            'contract_cost_excluding_retirement' => round($contractCostExcludingRetirement, 2),
            'contract_cost_including_retirement' => round($contractCostExcludingRetirement + $retirementContribution, 2),
        ];
    }
}
