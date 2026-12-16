<?php

namespace App\Services\Billing;

use App\Models\DailyTimeRecord;
use App\Models\PayRate;
use App\Models\Region;
use App\Models\PayrollPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Builds the guard-by-guard data used by the Excel-style billing sheet.
 * This class reads attendance and effective regional daily rates only;
 * it does not create or modify payroll records.
 */
class BillingGuardDetailService
{
    /**
     * Return rows grouped as area -> branch -> guards for a closed payroll period.
     */
    public function buildForPeriod(PayrollPeriod $period): array
    {
        if (strtolower((string) $period->status) !== 'closed') {
            throw ValidationException::withMessages([
                'payroll_period_id' => 'Billing can only be prepared after the payroll period is closed.',
            ]);
        }

        $payrollIds = $period->payrolls()->pluck('id');

        $dtrs = DailyTimeRecord::query()
            ->whereNull('company_event_id')
            ->whereIn('payroll_id', $payrollIds)
            ->whereBetween('work_date', [$period->date_from, $period->date_to])
            ->with(['user.position', 'area.region', 'area.client', 'branch.area.region', 'branch.area.client', 'branch.company', 'company'])
            ->orderBy('area_id')
            ->orderBy('branch_id')
            ->orderBy('user_id')
            ->orderBy('work_date')
            ->get();

        $areas = [];
        $unassignedBranches = [];
        $unassignedPersonnel = [];

        foreach ($dtrs as $dtr) {
            $area = $dtr->area ?: optional($dtr->branch)->area;
            $branch = $dtr->branch;

            if (!$area || (strtoupper((string) ($area->region_type ?: 'NCR')) !== 'NCR' && !$area->region_id)) {
                throw ValidationException::withMessages([
                    'billing' => "DTR #{$dtr->id} has no area with a regional assignment.",
                ]);
            }

            // Branch-based personnel retain their existing company source.
            // Branchless personnel use the company explicitly saved on the DTR.
            $company = $branch ? $branch->company : $dtr->company;
            $companyId = $branch ? $branch->company_id : $dtr->company_id;

            if (empty($companyId)) {
                if ($branch) {
                    $unassignedBranches[$area->id.'|'.$branch->id] = [
                        'area_name' => $area->name,
                        'branch_name' => $branch->name,
                    ];
                } else {
                    $unassignedPersonnel[$area->id.'|'.$dtr->user_id] = [
                        'area_name' => $area->name,
                        'user_id' => $dtr->user_id,
                        'guard_name' => optional($dtr->user)->name,
                        'reason' => 'No company is assigned on the DTR.',
                    ];
                }
                continue;
            }

            if (!$dtr->user) {
                throw ValidationException::withMessages([
                    'billing' => "DTR #{$dtr->id} has no assigned guard/user.",
                ]);
            }

            $workDate = Carbon::parse($dtr->work_date)->toDateString();
            $rateRegionId = $this->billingRegionIdForArea($area);
            $rate = $this->regionalRateForDate($rateRegionId, $workDate);
            $dailyRate = (float) $rate->daily_rate;
            $hourlyRate = $dailyRate / 8;

            $areaKey = (string) $area->id;
            // A branchless employee is an individual billable post, grouped by
            // the DTR's company within the area (not by a fabricated branch).
            $branchKey = $branch
                ? 'branch:'.$branch->id
                : 'individual:'.$companyId;
            $guardKey = (string) $dtr->user_id;

            if (!isset($areas[$areaKey])) {
                $areas[$areaKey] = [
                    'area_id' => $area->id,
                    'area_name' => $area->name,
                    'client_id' => $area->client_id,
                    'client_name' => optional($area->client)->name,
                    'billing_style' => $area->client->billing_style ?? 'contract_based',
                    'client_category' => $area->client->category ?? null,
                    'agency_fee_percentage' => (float) ($area->client->agency_fee_percentage ?? 20),
                    'include_retirement_contribution' => $area->client ? (bool) $area->client->include_retirement_contribution : true,
                    'apply_overtime_rate' => $area->client ? (bool) $area->client->apply_overtime_rate : true,
                    'apply_night_diff_rate' => $area->client ? (bool) $area->client->apply_night_diff_rate : true,
                    'apply_special_holiday_premium' => $area->client ? (bool) ($area->client->apply_special_holiday_premium ?? true) : true,
                    'premium_combination_method' => $area->client->premium_combination_method ?? 'billing_formula',
                    'region_id' => $area->region_id,
                    'region_type' => $area->region_type ?: 'NCR',
                    'branches' => [],
                ];
            }

            if (!isset($areas[$areaKey]['branches'][$branchKey])) {
                $areas[$areaKey]['branches'][$branchKey] = [
                    'branch_id' => $branch?->id,
                    'branch_name' => $branch ? $branch->name : 'Individual posts',
                    'branch_sort_order' => $branch ? (int) ($branch->sort_order ?? 0) : PHP_INT_MAX,
                    'company_id' => $companyId,
                    'company_name' => optional($company)->name,
                    'is_individual_posts' => !$branch,
                    'assigned_guard_count' => $branch
                        ? (int) ($branch->assigned_guard_count ?? 1)
                        : 0,
                    'guards' => [],
                ];
            }

            if (!isset($areas[$areaKey]['branches'][$branchKey]['guards'][$guardKey])) {
                $areas[$areaKey]['branches'][$branchKey]['guards'][$guardKey] = [
                    'user_id' => $dtr->user_id,
                    'guard_name' => $dtr->user->name,
                    'position_name' => optional($dtr->user->position)->name,
                    'days' => [],
                    'regular_hours' => 0.0,
                    'regular_ot_hours' => 0.0,
                    'sunday_special_ot_hours' => 0.0,
                    'regular_holiday_ot_hours' => 0.0,
                    'regular_nd_hours' => 0.0,
                    'sunday_special_nd_hours' => 0.0,
                    'legal_holiday_nd_hours' => 0.0,
                    'late_hours' => 0.0,
                    'undertime_hours' => 0.0,
                    'regional_rates_by_date' => [],
                    'dtr_ids' => [],
                ];
            }

            $guard =& $areas[$areaKey]['branches'][$branchKey]['guards'][$guardKey];
            $dayKey = $workDate;
            $attended = $dtr->time_in && $dtr->time_out;

            // Count each attended calendar date once per guard/branch.
            if (!isset($guard['days'][$dayKey])) {
                $guard['days'][$dayKey] = [
                    'work_date' => $workDate,
                    'attended' => (bool) $attended,
                    'daily_rate' => $dailyRate,
                    'pay_rate_id' => $rate->id,
                    'regular_hours' => 0.0,
                    'overtime_hours' => 0.0,
                    'extended_hours' => 0.0,
                    'night_differential_hours' => 0.0,
                    'late_hours' => 0.0,
                    'undertime_hours' => 0.0,
                    'is_holiday' => (bool) $dtr->is_holiday,
                    'special_holiday' => (bool) $dtr->special_holiday,
                    'is_rest_day' => (bool) $dtr->is_rest_day,
                ];
            } else {
                // A duplicate DTR date must not double-count the attended day.
                $guard['days'][$dayKey]['attended'] =
                    $guard['days'][$dayKey]['attended'] || (bool) $attended;
            }

            $regularHours = (float) ($dtr->regular_hours ?? 0);
            $otHours = (float) ($dtr->overtime_hours ?? 0);
            $extendedHours = (float) ($dtr->extended_hours ?? 0);
            $ndHours = (float) ($dtr->night_differential_hours ?? 0);
            $lateHours = (float) ($dtr->late_hours ?? 0);
            $undertimeHours = (float) ($dtr->undertime_hours ?? 0);
            $isSunday = Carbon::parse($workDate)->isSunday();
            $totalOt = $otHours + $extendedHours;

            $guard['days'][$dayKey]['regular_hours'] += $regularHours;
            $guard['days'][$dayKey]['overtime_hours'] += $totalOt;
            $guard['days'][$dayKey]['extended_hours'] += $extendedHours;
            $guard['days'][$dayKey]['night_differential_hours'] += $ndHours;
            $guard['days'][$dayKey]['late_hours'] += $lateHours;
            $guard['days'][$dayKey]['undertime_hours'] += $undertimeHours;

            $guard['regular_hours'] += $regularHours;
            if ($dtr->is_holiday) {
                $guard['regular_holiday_ot_hours'] += $totalOt;
                $guard['legal_holiday_nd_hours'] += $ndHours;
            } elseif ($isSunday || $dtr->special_holiday || $dtr->is_rest_day) {
                $guard['sunday_special_ot_hours'] += $totalOt;
                $guard['sunday_special_nd_hours'] += $ndHours;
            } else {
                $guard['regular_ot_hours'] += $totalOt;
                $guard['regular_nd_hours'] += $ndHours;
            }
            $guard['late_hours'] += $lateHours;
            $guard['undertime_hours'] += $undertimeHours;
            $guard['regional_rates_by_date'][$workDate] = [
                'pay_rate_id' => $rate->id,
                'daily_rate' => round($dailyRate, 2),
                'hourly_rate' => round($hourlyRate, 6),
            ];
            $guard['dtr_ids'][] = $dtr->id;
            unset($guard);
        }


        // Company Event DTRs are a separate billing category. They may or may not
        // have payroll_id depending on the event payment handling, so do not
        // constrain this query to payroll-linked records.
        $eventDtrs = DailyTimeRecord::query()
            ->whereNotNull('company_event_id')
            ->whereBetween('work_date', [$period->date_from, $period->date_to])
            ->with(['user.position', 'companyEvent.company', 'companyEvent.area.region', 'companyEvent.branch'])
            ->orderBy('company_event_id')
            ->orderBy('user_id')
            ->orderBy('work_date')
            ->get();

        if ($dtrs->isEmpty() && $eventDtrs->isEmpty()) {
            throw ValidationException::withMessages([
                'payroll_period_id' => 'No billable daily time records were found for this period.',
            ]);
        }

        foreach ($eventDtrs as $dtr) {
            $event = $dtr->companyEvent;
            if (!$event || !$event->company || !$event->area || !$event->area->region_id) {
                throw ValidationException::withMessages([
                    'billing' => "Event DTR #{$dtr->id} is missing its event, company, area, or regional assignment.",
                ]);
            }
            if (!$dtr->user) {
                throw ValidationException::withMessages([
                    'billing' => "Event DTR #{$dtr->id} has no assigned guard/user.",
                ]);
            }

            $area = $event->area;
            $branch = $event->branch;
            $company = $event->company;
            $workDate = Carbon::parse($dtr->work_date)->toDateString();
            $rate = $this->regionalRateForDate((int) $area->region_id, $workDate);
            $eventKey = (string) $event->id;
            $guardKey = (string) $dtr->user_id;
            $areaKey = (string) $area->id;

            if (!isset($areas[$areaKey])) {
                $areas[$areaKey] = [
                    'area_id' => $area->id,
                    'area_name' => $area->name,
                    'client_id' => $area->client_id,
                    'client_name' => optional($area->client)->name,
                    'billing_style' => $area->client->billing_style ?? 'contract_based',
                    'agency_fee_percentage' => (float) ($area->client->agency_fee_percentage ?? 20),
                    'include_retirement_contribution' => $area->client ? (bool) $area->client->include_retirement_contribution : true,
                    'apply_overtime_rate' => $area->client ? (bool) $area->client->apply_overtime_rate : true,
                    'apply_night_diff_rate' => $area->client ? (bool) $area->client->apply_night_diff_rate : true,
                    'premium_combination_method' => $area->client->premium_combination_method ?? 'billing_formula',
                    'region_id' => $area->region_id,
                    'region_type' => $area->region_type ?: 'NCR',
                    'branches' => [],
                    'events' => [],
                ];
            }
            if (!isset($areas[$areaKey]['events'])) {
                $areas[$areaKey]['events'] = [];
            }
            if (!isset($areas[$areaKey]['events'][$eventKey])) {
                $areas[$areaKey]['events'][$eventKey] = [
                    'event_id' => $event->id,
                    'event_name' => $event->name,
                    'company_id' => $company->id,
                    'company_name' => $company->name,
                    'area_id' => $area->id,
                    'area_name' => $area->name,
                    'branch_id' => $branch?->id,
                    'branch_name' => $branch?->name,
                    'payment_handling' => $event->payment_handling,
                    'guards' => [],
                ];
            }
            if (!isset($areas[$areaKey]['events'][$eventKey]['guards'][$guardKey])) {
                $areas[$areaKey]['events'][$eventKey]['guards'][$guardKey] = [
                    'user_id' => $dtr->user_id,
                    'guard_name' => $dtr->user->name,
                    'position_name' => optional($dtr->user->position)->name,
                    'days' => [],
                    'dtr_ids' => [],
                ];
            }
            $guard =& $areas[$areaKey]['events'][$eventKey]['guards'][$guardKey];
            $dayKey = $workDate;
            $attended = (bool) ($dtr->time_in && $dtr->time_out);
            if (!isset($guard['days'][$dayKey])) {
                $guard['days'][$dayKey] = [
                    'work_date' => $workDate,
                    'attended' => $attended,
                    'daily_rate' => (float) $rate->daily_rate,
                    'pay_rate_id' => $rate->id,
                ];
            } else {
                $guard['days'][$dayKey]['attended'] =
                    $guard['days'][$dayKey]['attended'] || $attended;
            }
            $guard['dtr_ids'][] = $dtr->id;
            unset($guard);
        }

        // Convert keyed structures to arrays and compute rate-based amounts.
        foreach ($areas as &$areaData) {
            $areaData['branches'] = array_values($areaData['branches']);
            $areaData['events'] = array_values($areaData['events'] ?? []);
            foreach ($areaData['events'] as &$eventData) {
                $eventData['guards'] = array_values($eventData['guards']);
                foreach ($eventData['guards'] as &$eventGuard) {
                    $eventDays = array_values($eventGuard['days']);
                    $eventGuard['attended_days'] = count(array_filter($eventDays, fn ($day) => $day['attended']));
                    $eventGuard['days'] = $eventDays;
                    $eventGuard['dtr_ids'] = array_values(array_unique($eventGuard['dtr_ids']));
                }
                unset($eventGuard);
            }
            unset($eventData);
            foreach ($areaData['branches'] as &$branchData) {
                $branchData['guards'] = array_values($branchData['guards']);
                if (!empty($branchData['is_individual_posts'])) {
                    // Every active branchless employee is billed as their own post.
                    $branchData['assigned_guard_count'] = count($branchData['guards']);
                }
                foreach ($branchData['guards'] as &$guardData) {
                    $days = array_values($guardData['days']);
                    $guardData['attended_days'] = count(array_filter($days, function ($day) {
                        return $day['attended'];
                    }));
                    $guardData['days'] = $days;
                    $guardData['regular_hours'] = round($guardData['regular_hours'], 2);
                    foreach ([
                        'regular_ot_hours', 'sunday_special_ot_hours',
                        'regular_holiday_ot_hours', 'regular_nd_hours',
                        'sunday_special_nd_hours', 'legal_holiday_nd_hours',
                        'late_hours', 'undertime_hours',
                    ] as $field) {
                        $guardData[$field] = round($guardData[$field], 2);
                    }
                    $guardData['dtr_ids'] = array_values(array_unique($guardData['dtr_ids']));
                }
                unset($guardData);
            }
            unset($branchData);
        }
        unset($areaData);

        return [
            'period' => [
                'id' => $period->id,
                'name' => $period->name,
                'date_from' => Carbon::parse($period->date_from)->toDateString(),
                'date_to' => Carbon::parse($period->date_to)->toDateString(),
            ],
            'areas' => array_values($areas),
            'unassigned_branches' => array_values($unassignedBranches),
            'unassigned_personnel' => array_values($unassignedPersonnel),
        ];
    }

    /**
     * Resolve the wage-rate region from the Area's client-selected billing type.
     * NCR classification deliberately overrides the geographical region selection.
     * Provincial classification uses the Area's selected geographical region.
     */
    protected function billingRegionIdForArea($area): int
    {
        $regionType = strtoupper((string) ($area->region_type ?: 'NCR'));

        if ($regionType === 'NCR') {
            $ncrId = Region::query()->where('code', 'NCR')->value('id');
            if ($ncrId) {
                return (int) $ncrId;
            }
        }

        if (!empty($area->region_id)) {
            return (int) $area->region_id;
        }

        throw ValidationException::withMessages([
            'billing' => "Area {$area->name} must have a geographical region selected for Provincial billing, or the NCR region must be seeded for NCR billing.",
        ]);
    }

    protected function regionalRateForDate(int $regionId, string $workDate): PayRate
    {
        $rate = PayRate::query()
            ->where('region_id', $regionId)
            ->whereDate('effective_from', '<=', $workDate)
            ->where(function ($query) use ($workDate) {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $workDate);
            })
            ->orderByDesc('effective_from')
            ->first();

        if (!$rate) {
            throw ValidationException::withMessages([
                'billing' => "No regional pay rate exists for region {$regionId} on {$workDate}.",
            ]);
        }

        return $rate;
    }
}
