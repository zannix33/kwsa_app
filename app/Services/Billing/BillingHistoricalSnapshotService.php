<?php

namespace App\Services\Billing;

use App\Models\Billing;
use App\Models\Company;
use Illuminate\Support\Collection;

/** Builds an Excel-preview payload exclusively from a saved billing snapshot. */
class BillingHistoricalSnapshotService
{
    public function build(Billing $billing): array
    {
        $billing->loadMissing(['company', 'payrollPeriod']);
        $snapshot = $billing->calculation_snapshot ?? [];

        abort_unless(($snapshot['snapshot_version'] ?? 0) >= 2 && isset($snapshot['guard_rows']), 409,
            'This billing predates complete historical snapshots. Its original Excel preview cannot be reconstructed reliably.');

        $branches = [];
        foreach ($snapshot['guard_rows'] as $entry) {
            $id = $entry['branch_id'] ?? 'area-personnel';
            if (!isset($branches[$id])) {
                $branches[$id] = [
                    'branch_id' => $entry['branch_id'] ?? null,
                    'branch_name' => $entry['branch_name'] ?? 'Area Personnel',
                    'company_id' => $billing->company_id,
                    'company_name' => $snapshot['company_name'] ?? optional($billing->company)->name,
                    'is_individual_posts' => ($entry['branch_id'] ?? null) === null,
                    'guards' => [],
                    'billing_totals' => [],
                ];
            }
            $branches[$id]['guards'][] = $entry['guard'];
        }

        $events = [];
        foreach (($snapshot['event_rows'] ?? []) as $entry) {
            $id = $entry['event_id'] ?? 'event-unknown';
            if (!isset($events[$id])) {
                $events[$id] = [
                    'event_id' => $entry['event_id'] ?? null,
                    'event_name' => $entry['event_name'] ?? 'Company Event',
                    'branch_id' => $entry['branch_id'] ?? null,
                    'company_id' => $billing->company_id,
                    'company_name' => $snapshot['company_name'] ?? optional($billing->company)->name,
                    'guards' => [],
                    'billing_totals' => [],
                ];
            }
            $events[$id]['guards'][] = $entry['guard'];
        }

        $totalKeys = ['guard_count', 'half_month_rate', 'additional_post_amount', 'regular_ot', 'special_ot', 'holiday_ot', 'regular_nd', 'special_nd', 'holiday_nd', 'special_holiday_premium', 'deduction_hours', 'deductions', 'before_fee', 'agency_fee', 'ewt', 'cebuana_agency_fee_deduction', 'retirement_half', 'gross', 'penalty_hours', 'penalty_amount', 'net_payable'];
        $areaTotals = array_fill_keys($totalKeys, 0.0);
        foreach ($branches as $branchData) {
            foreach ($branchData['guards'] as $guardData) {
                $calc = $guardData['billing'] ?? [];
                foreach ($totalKeys as $key) {
                    if (isset($calc[$key]) && is_numeric($calc[$key])) $areaTotals[$key] += (float) $calc[$key];
                }
            }
        }
        foreach ($events as $eventData) {
            foreach ($eventData['guards'] as $guardData) {
                $calc = $guardData['billing'] ?? [];
                foreach (['additional_post_amount', 'before_fee', 'agency_fee', 'ewt', 'net_payable'] as $key) {
                    $areaTotals[$key] += (float) ($calc[$key] ?? 0);
                }
            }
        }
        foreach ($areaTotals as $key => $value) $areaTotals[$key] = round($value, 2);

        $area = [
            'area_id' => $billing->area_id,
            'area_name' => $snapshot['area_name'] ?? optional($billing->area)->name,
            'client_id' => $billing->client_id,
            'region_type' => $snapshot['area_settings']['region_type'] ?? 'NCR',
            'billing_style' => $snapshot['area_settings']['billing_style'] ?? data_get($snapshot, 'billing_settings.billing_style', 'contract_based'),
            'agency_fee_percentage' => $snapshot['area_settings']['agency_fee_percentage'] ?? data_get($snapshot, 'billing_settings.agency_fee_percentage', 20),
            'include_retirement_contribution' => $snapshot['area_settings']['include_retirement_contribution'] ?? data_get($snapshot, 'billing_settings.include_retirement_contribution', true),
            'apply_overtime_rate' => $snapshot['area_settings']['apply_overtime_rate'] ?? data_get($snapshot, 'premium_policy.apply_overtime_rate', true),
            'apply_night_diff_rate' => $snapshot['area_settings']['apply_night_diff_rate'] ?? data_get($snapshot, 'premium_policy.apply_night_diff_rate', true),
            'apply_special_holiday_premium' => $snapshot['area_settings']['apply_special_holiday_premium'] ?? data_get($snapshot, 'premium_policy.apply_special_holiday_premium', true),
            'premium_combination_method' => $snapshot['area_settings']['premium_combination_method'] ?? data_get($snapshot, 'premium_policy.premium_combination_method', 'billing_formula'),
            'branches' => array_values($branches),
            'events' => array_values($events),
            'billing_totals' => $areaTotals,
        ];

        $period = $billing->payrollPeriod;
        $periodData = $period ? $period->toArray() : [];
        $data = [
            'period' => $periodData,
            'unassigned_branches' => $snapshot['unassigned_branches_excluded'] ?? [],
            'unassigned_personnel' => $snapshot['unassigned_personnel_excluded'] ?? [],
        ];
        $company = $billing->company;
        $companies = collect([$billing->company_id => $company])->filter();

        return [
            'data' => $data,
            'period' => $period,
            'areas' => [$area],
            'company' => $company,
            'companies' => $companies,
            'historicalBilling' => $billing,
            'isHistoricalSnapshot' => true,
        ];
    }
}
