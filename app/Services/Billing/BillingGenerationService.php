<?php

namespace App\Services\Billing;

use App\Models\Billing;
use App\Models\BillingItem;
use App\Models\PayrollPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Generates one bill per company + area + payroll period.
 * Branch identity is retained on each billing item, not on the bill header.
 */
class BillingGenerationService
{
    public function __construct(private BillingExcelPreviewService $preview) {}

    public function generate(PayrollPeriod $period, int $clientId): array
    {
        if (strtolower(trim((string) $period->status)) !== 'closed') {
            throw ValidationException::withMessages(['billing' => 'Billing can only be generated for a Closed payroll period.']);
        }

        $data = $this->preview->build($period);
        $areas = array_values(array_filter(
            $data['areas'],
            fn ($area) => (int) ($area['client_id'] ?? 0) === $clientId
        ));
        $unassigned = $data['unassigned_branches'] ?? [];
        $unassignedPersonnel = $data['unassigned_personnel'] ?? [];
        $groups = [];

        foreach ($areas as $area) {
            foreach ($area['branches'] as $branch) {
                if (empty($branch['company_id'])) {
                    continue;
                }

                // A bill represents the company across every branch in this area.
                $key = $area['area_id'] . '|' . $branch['company_id'];
                if (!isset($groups[$key])) {
                    $groups[$key] = [
                        'area' => $area,
                        'company_id' => $branch['company_id'],
                        'company_name' => $branch['company_name'],
                        'branches' => [],
                        'events' => [],
                    ];
                }
                $groups[$key]['branches'][] = $branch;
            }
            // Company Events stay on the existing Contract-Based/Event Billing path.
            if (($area['billing_style'] ?? 'contract_based') !== 'simple') {
                foreach (($area['events'] ?? []) as $event) {
                    if (empty($event['company_id']) || empty($event['guards'])) {
                        continue;
                    }
                    $key = $area['area_id'] . '|' . $event['company_id'];
                    if (!isset($groups[$key])) {
                        $groups[$key] = [
                            'area' => $area,
                            'company_id' => $event['company_id'],
                            'company_name' => $event['company_name'],
                            'branches' => [],
                            'events' => [],
                        ];
                    }
                    $groups[$key]['events'][] = $event;
                }
            }
        }

        if (empty($groups)) {
            throw ValidationException::withMessages([
                'billing' => 'No billable branch or area-personnel DTRs were found for this client and payroll period.',
            ]);
        }

        return DB::transaction(function () use ($groups, $period, $unassigned, $unassignedPersonnel) {
            $created = collect();
            $updated = collect();
            $skipped = collect();

            foreach ($groups as $group) {
                $branchIds = collect($group['branches'])->pluck('branch_id')->filter()->unique()->values();

                // Lock all records for this company/area/period, including legacy branch-level bills.
                $existingBills = Billing::where('area_id', $group['area']['area_id'])
                    ->where('company_id', $group['company_id'])
                    ->where('payroll_period_id', $period->id)
                    ->lockForUpdate()
                    ->orderByRaw('branch_id IS NOT NULL')
                    ->orderBy('id')
                    ->get();

                $protected = $existingBills->first(
                    fn ($bill) => strtolower(trim((string) $bill->status)) !== 'draft'
                );

                if ($protected) {
                    $skipped->push([
                        'billing_id' => $protected->id,
                        'area_name' => $group['area']['area_name'],
                        'company_name' => $group['company_name'],
                        'status' => $protected->status,
                        'reason' => 'A non-draft bill exists for this company, area and period; the group was left unchanged.',
                    ]);
                    continue;
                }

                $rows = collect($group['branches'])->flatMap(function ($branch) {
                    return collect($branch['guards'])->map(function ($guard) use ($branch) {
                        $guard['_branch_id'] = $branch['branch_id'];
                        $guard['_branch_name'] = $branch['branch_name'] ?? '';
                        return $guard;
                    });
                })->values();

                $eventRows = collect($group['events'] ?? [])->flatMap(function ($event) {
                    return collect($event['guards'])->map(function ($guard) use ($event) {
                        $guard['_event_id'] = $event['event_id'];
                        $guard['_event_name'] = $event['event_name'];
                        $guard['_event_branch_id'] = $event['branch_id'] ?? null;
                        return $guard;
                    });
                })->values();

                $sum = fn ($key) => round(
                    $rows->sum(fn ($guard) => (float) ($guard['billing'][$key] ?? 0))
                    + $eventRows->sum(fn ($guard) => (float) ($guard['billing'][$key] ?? 0)),
                    2
                );

                $snapshot = [
                    'source' => 'excel_preview',
                    'company_id' => $group['company_id'],
                    'company_name' => $group['company_name'],
                    'area_id' => $group['area']['area_id'],
                    'area_name' => $group['area']['area_name'],
                    'period_id' => $period->id,
                    'snapshot_version' => 2,
                    'generated_at' => now()->toIso8601String(),
                    'area_settings' => [
                        'region_type' => $group['area']['region_type'] ?? 'NCR',
                        'billing_style' => $group['area']['billing_style'] ?? 'contract_based',
                        'agency_fee_percentage' => (float) ($group['area']['agency_fee_percentage'] ?? 20),
                        'include_retirement_contribution' => (bool) ($group['area']['include_retirement_contribution'] ?? true),
                        'apply_overtime_rate' => $group['area']['apply_overtime_rate'] ?? true,
                        'apply_night_diff_rate' => $group['area']['apply_night_diff_rate'] ?? true,
                        'apply_special_holiday_premium' => $group['area']['apply_special_holiday_premium'] ?? true,
                        'premium_combination_method' => $group['area']['premium_combination_method'] ?? 'billing_formula',
                    ],
                    // Full per-guard source rows make future historical previews/exports
                    // independent of current client settings, PayRates and calculator code.
                    'guard_rows' => $rows->map(function ($guard) {
                        return [
                            'branch_id' => $guard['_branch_id'] ?? null,
                            'branch_name' => $guard['_branch_name'] ?? null,
                            'guard' => $guard,
                        ];
                    })->values()->all(),
                    'event_rows' => $eventRows->map(function ($guard) {
                        return [
                            'event_id' => $guard['_event_id'] ?? null,
                            'event_name' => $guard['_event_name'] ?? null,
                            'branch_id' => $guard['_event_branch_id'] ?? null,
                            'guard' => $guard,
                        ];
                    })->values()->all(),
                    'branch_ids' => $branchIds->all(),
                    'branch_names' => collect($group['branches'])->pluck('branch_name')->values()->all(),
                    'guard_count' => $rows->count(),
                    'company_events' => collect($group['events'] ?? [])->map(fn ($event) => [
                        'event_id' => $event['event_id'],
                        'event_name' => $event['event_name'],
                        'branch_id' => $event['branch_id'] ?? null,
                        'guard_count' => count($event['guards'] ?? []),
                        'billing_totals' => $event['billing_totals'] ?? [],
                    ])->values()->all(),
                    'unassigned_branches_excluded' => $unassigned,
                    'unassigned_personnel_excluded' => $unassignedPersonnel,
                    'area_personnel_count' => (int) collect($group['branches'])->filter(fn ($b) => !empty($b['is_area_personnel']))->sum(fn ($b) => count($b['guards'] ?? [])),
                    'billing_settings' => [
                        'billing_style' => $group['area']['billing_style'] ?? 'contract_based',
                        'agency_fee_percentage' => (float) ($group['area']['agency_fee_percentage'] ?? 20),
                        'include_retirement_contribution' => (bool) ($group['area']['include_retirement_contribution'] ?? true),
                        'contract_cost_configuration' => collect($rows)->map(function ($guard) { return $guard['contract_cost_configuration'] ?? null; })->filter()->unique()->values()->all(),
                        'simple_contribution_configuration' => collect($rows)->map(function ($guard) { return $guard['simple_contribution_configuration'] ?? null; })->filter()->unique()->values()->all(),
                        'ewt_enabled' => ($group['area']['billing_style'] ?? 'contract_based') !== 'simple',
                    'events_use_contract_based' => true,
                    ],
                    'premium_policy' => [
                        'client_id' => $group['area']['client_id'] ?? null,
                        'apply_overtime_rate' => $group['area']['apply_overtime_rate'] ?? true,
                        'apply_night_diff_rate' => $group['area']['apply_night_diff_rate'] ?? true,
                        'premium_combination_method' => $group['area']['premium_combination_method'] ?? 'billing_formula',
                    ],
                ];

                // Prefer an existing area-level bill; otherwise retain the oldest draft
                // so invoice number, dates and notes remain stable during reprocessing.
                $billing = $existingBills->first();
                if ($billing) {
                    foreach ($existingBills->skip(1) as $duplicate) {
                        // The records are all drafts (protected records were handled above).
                        $duplicate->items()->delete();
                        $duplicate->delete();
                    }
                }

                $attributes = [
                    'client_id' => $group['area']['client_id'],
                    'company_id' => $group['company_id'],
                    'area_id' => $group['area']['area_id'],
                    'branch_id' => null,
                    'payroll_period_id' => $period->id,
                    'subtotal' => $sum('before_fee'),
                    'agency_fee_amount' => $sum('agency_fee'),
                    'retirement_fund_amount' => $sum('retirement_half'),
                    'penalties_amount' => $sum('penalty_amount'),
                    'ewt_amount' => $sum('ewt'),
                    'vat_amount' => $sum('vat'),
                    'total_amount' => $sum('net_payable'),
                    'tax_type' => $billing?->tax_type ?? 'non_vat',
                    'calculation_snapshot' => $snapshot,
                ];

                if ($billing) {
                    $billing->fill($attributes);
                    $billing->save();
                    $billing->items()->delete();
                    $updated->push($billing);
                } else {
                    $billing = Billing::create($attributes + ['status' => 'draft']);
                    $created->push($billing);
                }

                foreach ($rows as $guard) {
                    $v = $guard['billing'];
                    $branchId = $guard['_branch_id'];
                    $isSimpleBilling = ($v['billing_style'] ?? 'contract_based') === 'simple';
                    $benefits = $v['benefit_components'] ?? [];
                    $items = $isSimpleBilling ? [
                        ['BASIC_PAY', 'Basic pay (attended days × regional PayRate)', 'days', (float) ($v['simple_basic_days'] ?? $guard['attended_days'] ?? 0), $benefits['average_pay_month'] ?? 0],
                        ['THIRTEENTH_MONTH', '13th month pay provision', 'amount', 1, $benefits['thirteenth_month_pay'] ?? 0],
                        ['FIVE_DAY_INCENTIVE', 'Five-day incentive provision', 'amount', 1, $benefits['five_day_incentive'] ?? 0],
                        ['UNIFORM_ALLOWANCE', 'Uniform allowance', 'amount', 1, $benefits['uniform_allowance'] ?? 0],
                        ['SSS_PREMIUM', 'SSS contribution', 'amount', 1, $benefits['sss_premium'] ?? 0],
                        ['PHILHEALTH', 'PhilHealth contribution', 'amount', 1, $benefits['philhealth'] ?? 0],
                        ['HDMF', 'HDMF / Pag-IBIG contribution', 'amount', 1, $benefits['pagibig'] ?? 0],
                        ['ECC', 'ECC contribution', 'amount', 1, $benefits['ecc_contribution'] ?? 0],
                    ] : [
                        ['BASE_CONTRACT', 'Half-month contract base', 'guards', 1, $v['half_month_rate']],
                    ];
                    $items = array_merge($items, [
                        ['ADDITIONAL_POST', 'Additional post', 'amount', 1, $v['additional_post_amount'] ?? 0],
                        ['REGULAR_OT', 'Regular overtime', 'amount', 1, $v['regular_ot']],
                        ['SPECIAL_OT', 'Sunday / special overtime', 'amount', 1, $v['special_ot']],
                        ['HOLIDAY_OT', 'Legal holiday overtime', 'amount', 1, $v['holiday_ot']],
                        ['REGULAR_ND', 'Regular night differential', 'amount', 1, $v['regular_nd']],
                        ['SPECIAL_ND', 'Sunday / special night differential', 'amount', 1, $v['special_nd']],
                        ['HOLIDAY_ND', 'Legal holiday night differential', 'amount', 1, $v['holiday_nd']],
                        ['LATE_UNDERTIME', 'Late / undertime deduction', 'amount', 1, -$v['deductions']],
                        ['AGENCY_FEE', 'Agency fee ('.number_format((float) ($v['agency_fee_percentage'] ?? 20), 2).'%)', 'amount', 1, $v['agency_fee']],
                        ['EWT', 'Expanded withholding tax (2% of agency fee)', 'amount', 1, -$v['ewt']],
                        ['CEBUANA_AGENCY_FEE_DEDUCTION', 'Cebuana deduction (5% of agency fee)', 'amount', 1, -($v['cebuana_agency_fee_deduction'] ?? 0)],
                        ['RETIREMENT_FUND', 'Retirement fund (half month)', 'amount', 1, $v['retirement_half']],
                        ['PENALTY', 'Penalty', 'amount', 1, -$v['penalty_amount']],
                    ]);

                    foreach ($items as [$code, $description, $unit, $qty, $amount]) {
                        if (abs((float) $amount) < 0.005) {
                            continue;
                        }
                        BillingItem::create([
                            'billing_id' => $billing->id,
                            'branch_id' => $branchId,
                            'user_id' => $guard['user_id'],
                            'code' => $code,
                            'type' => $amount < 0 ? 'deduction' : 'charge',
                            'description' => $description,
                            'quantity' => $qty,
                            'unit' => $unit,
                            'rate' => $amount,
                            'amount' => round($amount, 2),
                            'payroll_item_id' => null,
                            'calculation_details' => $v,
                        ]);
                    }
                    foreach (($v['allowance_items'] ?? []) as $allowanceItem) {
                        $allowanceAmount = (float) ($allowanceItem['amount'] ?? 0);
                        if (abs($allowanceAmount) < 0.005) continue;
                        BillingItem::create([
                            'billing_id' => $billing->id,
                            'branch_id' => $branchId,
                            'user_id' => $guard['user_id'],
                            'payroll_item_id' => $allowanceItem['payroll_item_id'] ?? null,
                            'code' => $allowanceItem['code'] ?? 'SIMPLE_ALLOWANCE',
                            'type' => 'charge',
                            'description' => $allowanceItem['description'] ?? 'Allowance',
                            'quantity' => 1,
                            'unit' => 'amount',
                            'rate' => $allowanceAmount,
                            'amount' => round($allowanceAmount, 2),
                            'calculation_details' => $allowanceItem,
                        ]);
                    }
                }

                // Company Events are distinct billing items, but use the same
                // Additional Post daily rate. No retirement or contracted-post
                // charge is generated for event attendance.
                foreach ($eventRows as $eventGuard) {
                    // Preview normally supplies this calculation. Rebuild it defensively
                    // if an event guard reaches generation without the derived billing array.
                    $v = $eventGuard['billing'] ?? null;
                    if (!is_array($v)) {
                        $attendedRates = [];
                        foreach (($eventGuard['days'] ?? []) as $eventDay) {
                            if (!empty($eventDay['attended'])) {
                                $attendedRates[] = (float) ($eventDay['daily_rate'] ?? 0);
                            }
                        }

                        $attendedDays = (int) ($eventGuard['attended_days'] ?? count($attendedRates));
                        $dailyRate = 0.0;
                        $baseAmount = 0.0;
                        $fee = 0.0;
                        $ewt = 0.0;

                        if ($attendedDays > 0 && $attendedRates) {
                            $averageDailyRate = array_sum($attendedRates) / count($attendedRates);
                            $contractCost = (new BillingContractCostCalculator())->calculate($averageDailyRate);
                            $dailyRate = (float) $contractCost['contract_cost_excluding_retirement'] * 12 / 365;
                            $baseAmount = $attendedDays * $dailyRate;
                            $fee = $baseAmount * 0.20;
                            $ewt = $fee * 0.02;
                        }

                        $v = [
                            'category' => 'company_event',
                            'event_id' => $eventGuard['_event_id'] ?? null,
                            'event_name' => $eventGuard['_event_name'] ?? 'Company Event',
                            'attended_days' => $attendedDays,
                            'additional_post_daily_rate' => round($dailyRate, 2),
                            'additional_post_amount' => round($baseAmount, 2),
                            'before_fee' => round($baseAmount, 2),
                            'agency_fee' => round($fee, 2),
                            'ewt' => round($ewt, 2),
                            'retirement_half' => 0,
                            'net_payable' => round($baseAmount + $fee - $ewt, 2),
                            'dtr_ids' => $eventGuard['dtr_ids'] ?? [],
                        ];
                    }
                    $base = (float) ($v['additional_post_amount'] ?? 0);
                    $fee = (float) ($v['agency_fee'] ?? 0);
                    $ewt = (float) ($v['ewt'] ?? 0);
                    $details = $v + [
                        'event_id' => $eventGuard['_event_id'],
                        'event_name' => $eventGuard['_event_name'],
                        'category' => 'company_event',
                        'dtr_ids' => $v['dtr_ids'] ?? [],
                    ];
                    $eventItems = [
                        ['COMPANY_EVENT', 'Company Event: '.$eventGuard['_event_name'], 'days', (float) ($v['attended_days'] ?? 0), (float) ($v['additional_post_daily_rate'] ?? 0), $base],
                        ['COMPANY_EVENT_AGENCY_FEE', 'Company Event agency fee (20%)', 'amount', 1, $fee, $fee],
                        ['COMPANY_EVENT_EWT', 'Company Event EWT (2% of agency fee)', 'amount', 1, -$ewt, -$ewt],
                    ];
                    foreach ($eventItems as [$code, $description, $unit, $quantity, $rate, $amount]) {
                        if (abs((float) $amount) < 0.005) continue;
                        BillingItem::create([
                            'billing_id' => $billing->id,
                            'branch_id' => $eventGuard['_event_branch_id'],
                            'user_id' => $eventGuard['user_id'],
                            'code' => $code,
                            'type' => $amount < 0 ? 'deduction' : 'charge',
                            'description' => $description,
                            'quantity' => $quantity,
                            'unit' => $unit,
                            'rate' => $rate,
                            'amount' => round($amount, 2),
                            'calculation_details' => $details,
                        ]);
                    }
                }
            }

            return [
                'billings' => $created,
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
                'unassigned_branches' => $unassigned,
                'unassigned_personnel' => $unassignedPersonnel,
            ];
        });
    }
}
