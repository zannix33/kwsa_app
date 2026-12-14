<?php

namespace App\Services\Payroll;

use App\Models\User;
use App\Models\PayRate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class PayrollCalculationService
{
    public function calculate(User $user, Collection $dtrs): array
    {
        $daysWorked = 0;

        $regularHours = 0;
        $overtimeHours = 0;
        $specialOvertimeHours = 0;
        $regularHolidayOvertimeHours = 0;
        $nightDiffHours = 0;

        $lateMinutes = 0;
        $undertimeMinutes = 0;

        $basicPay = 0;
        $regularOvertimePay = 0;
        $specialOvertimePay = 0;
        $regularHolidayOvertimePay = 0;
        $nightDiffPay = 0;
        $holidayPay = 0;
        $spHolidayPay = 0;

        $lateDeduction = 0;
        $undertimeDeduction = 0;

        // Used for reporting only. Do not use these averages
        // to reconstruct earnings when rates vary by work date.
        $dailyRateTotal = 0;
        $hourlyRateTotal = 0;
        $rateCount = 0;


        // Group calculations by the actual effective pay rate.
        $rateBreakdown = [];

        foreach ($dtrs as $dtr) {
            /*
             * Resolve area.
             * Prefer the DTR's direct area assignment.
             * Otherwise use the branch's area.
             */
            $area = $dtr->area;

            if (!$area && $dtr->branch) {
                $area = $dtr->branch->area;
            }

            if (!$area || !$area->region_id) {
                throw ValidationException::withMessages([
                    'payroll' =>
                        "DTR ID {$dtr->id} has no area or regional assignment.",
                ]);
            }

            if (!$dtr->work_date) {
                throw ValidationException::withMessages([
                    'payroll' =>
                        "DTR ID {$dtr->id} has no work date.",
                ]);
            }

            $workDate = Carbon::parse($dtr->work_date)->toDateString();

            /*
             * Find the regional rate effective on this DTR's date.
             */
            $payRate = PayRate::where('region_id', $area->region_id)
                ->whereDate('effective_from', '<=', $workDate)
                ->where(function ($query) use ($workDate) {
                    $query->whereNull('effective_to')
                        ->orWhereDate('effective_to', '>=', $workDate);
                })
                ->orderByDesc('effective_from')
                ->first();

            if (!$payRate) {
                throw ValidationException::withMessages([
                    'payroll' =>
                        "No regional pay rate exists for area "
                        . "{$area->name} on {$workDate}.",
                ]);
            }

            $dailyRate = (float) $payRate->daily_rate;
            $hourlyRate = $dailyRate / 8;
            $client = $area->client;
            $applyOvertimePremium = $client ? (bool) $client->apply_overtime_rate : true;
            $applyNightDiffPremium = $client ? (bool) $client->apply_night_diff_rate : true;
            $applySpecialHolidayPremium = $client ? (bool) ($client->apply_special_holiday_premium ?? true) : true;
            // Revised overtime multipliers are restricted to Individual clients
            // using Simple Style Billing. All other client/billing styles retain
            // the existing overtime calculation.
            $isIndividualSimpleClient = $client
                && ($client->category ?? null) === 'individual'
                && ($client->billing_style ?? null) === 'simple';
            $regularOvertimeMultiplier = $applyOvertimePremium
                ? ($isIndividualSimpleClient ? 1.00 : 1.25) : 1.00;
            $specialOvertimeMultiplier = $applyOvertimePremium
                ? ($isIndividualSimpleClient ? 1.30 : 1.69) : 1.00;
            $legalHolidayOvertimeMultiplier = $applyOvertimePremium
                ? ($isIndividualSimpleClient ? 2.00 : 2.60) : 1.00;

            $dailyRateTotal += $dailyRate;
            $hourlyRateTotal += $hourlyRate;
            $rateCount++;

            /*
             * Attendance fields.
             */
            if ($dtr->time_in && $dtr->time_out) {
                $daysWorked++;
            }

            $dtrRegularHours = (float) ($dtr->regular_hours ?? 0);
            $dtrOvertimeHours = (float) ($dtr->overtime_hours ?? 0);
            $dtrExtendedHours = (float) ($dtr->extended_hours ?? 0);
            $dtrNightDiffHours =
                (float) ($dtr->night_differential_hours ?? 0);

            // Support either minute fields or existing hour fields.
            $dtrLateMinutes = $dtr->late_minutes !== null
                ? (float) $dtr->late_minutes
                : ((float) ($dtr->late_hours ?? 0) * 60);

            $dtrUndertimeMinutes = $dtr->undertime_minutes !== null
                ? (float) $dtr->undertime_minutes
                : ((float) ($dtr->undertime_hours ?? 0) * 60);

            $nightDiffHours += $dtrNightDiffHours;
            $lateMinutes += $dtrLateMinutes;
            $undertimeMinutes += $dtrUndertimeMinutes;

            /*
             * Holiday pay.
             *
             * A regular holiday takes precedence if both flags
             * are accidentally set on the same DTR.
             */
            $holidayHours = 0.0;
            $specialHolidayHours = 0.0;
            $specialHolidayAmount = 0.0;

            if ($dtr->is_holiday) {
                $holidayHours = min(8, $dtrRegularHours);

                $holidayAmount =
                    $holidayHours * $hourlyRate * 2;

                $holidayPay += $holidayAmount;
                $dtrRegularHours -= $holidayHours;
            } elseif ($dtr->special_holiday) {
                $specialHolidayHours = min(8, $dtrRegularHours);

                $specialHolidayAmount =
                    $specialHolidayHours * $hourlyRate * ($applySpecialHolidayPremium ? 1.30 : 1.00);

                $spHolidayPay += $specialHolidayAmount;
                $dtrRegularHours -= $specialHolidayHours;
            }

            $dtrRegularHours = max(0, $dtrRegularHours);

            $regularHours += $dtrRegularHours;

            $dtrBasicPay = $dtrRegularHours * $hourlyRate;
            $basicPay += $dtrBasicPay;

            /*
             * Overtime and extended hours.
             */
            $totalOvertimeHours =
                $dtrOvertimeHours + $dtrExtendedHours;

            $isSunday = Carbon::parse($workDate)->isSunday();

            $dtrRegularOvertimePay = 0;
            $dtrSpecialOvertimePay = 0;
            $dtrRegularHolidayOvertimePay = 0;

            if ($totalOvertimeHours > 0) {
                // Regular/legal holiday overtime takes precedence, even if it is Sunday.
                if ($dtr->is_holiday) {
                    $regularHolidayOvertimeHours += $totalOvertimeHours;
                    $dtrRegularHolidayOvertimePay =
                        $totalOvertimeHours * $hourlyRate * $legalHolidayOvertimeMultiplier;
                    $regularHolidayOvertimePay += $dtrRegularHolidayOvertimePay;
                } elseif ($dtr->special_holiday || ($isSunday && $applySpecialHolidayPremium)) {
                    $specialOvertimeHours += $totalOvertimeHours;

                    $dtrSpecialOvertimePay =
                        $totalOvertimeHours * $hourlyRate * $specialOvertimeMultiplier;

                    $specialOvertimePay += $dtrSpecialOvertimePay;
                } else {
                    $overtimeHours += $totalOvertimeHours;

                    $dtrRegularOvertimePay =
                        $totalOvertimeHours * $hourlyRate * $regularOvertimeMultiplier;

                    $regularOvertimePay += $dtrRegularOvertimePay;
                }
            }

            /*
             * Night differential and attendance deductions.
             */
            // Billing formula: ND is 10% of the applicable OT-adjusted
            // hourly rate. If OT premium is disabled, the ND basis is base rate.
            $nightDiffMultiplier = $dtr->is_holiday
                ? ($applyOvertimePremium ? 2.60 : 1.0)
                : (($isSunday || $dtr->special_holiday)
                    ? ($applyOvertimePremium ? 1.69 : 1.0)
                    : ($applyOvertimePremium ? 1.25 : 1.0));
            $dtrNightDiffPay = $applyNightDiffPremium
                ? $dtrNightDiffHours * $hourlyRate * $nightDiffMultiplier * 0.10
                : 0;

            $nightDiffPay += $dtrNightDiffPay;

            $dtrLateDeduction =
                ($hourlyRate / 60) * $dtrLateMinutes;

            $dtrUndertimeDeduction =
                ($hourlyRate / 60) * $dtrUndertimeMinutes;

            $lateDeduction += $dtrLateDeduction;
            $undertimeDeduction += $dtrUndertimeDeduction;

            /*
             * Rate-specific breakdown.
             * Use the effective rate ID as the grouping key.
             */
            $key = implode('|', [(string) $payRate->id, (string) ($area->client_id ?? 0), (int) $applyOvertimePremium, (int) $applyNightDiffPremium, (int) $applySpecialHolidayPremium]);

            if (!isset($rateBreakdown[$key])) {
                $rateBreakdown[$key] = [
                    'pay_rate_id' => $payRate->id,
                    'client_id' => $area->client_id,
                    'apply_overtime_rate' => $applyOvertimePremium,
                    'apply_night_diff_rate' => $applyNightDiffPremium,
                    'apply_special_holiday_premium' => $applySpecialHolidayPremium,
                    'region_id' => $area->region_id,
                    'daily_rate' => $dailyRate,
                    'hourly_rate' => round($hourlyRate, 6),
                    'days_worked' => 0,
                    'regular_hours' => 0,
                    'overtime_hours' => 0,
                    'special_overtime_hours' => 0,
                    'regular_holiday_overtime_hours' => 0,
                    'night_diff_hours' => 0,
                    'basic_pay' => 0,
                    'regular_overtime_pay' => 0,
                    'special_overtime_pay' => 0,
                    'regular_holiday_overtime_pay' => 0,
                    'night_diff_pay' => 0,
                    'regular_overtime_rate_total' => 0,
                    'special_overtime_rate_total' => 0,
                    'regular_holiday_overtime_rate_total' => 0,
                    'night_diff_rate_total' => 0,
                    'holiday_pay' => 0,
                    'regular_holiday_hours' => 0,
                    'special_holiday_hours' => 0,
                    'sp_holiday_pay' => 0,
                    'late_minutes' => 0,
                    'undertime_minutes' => 0,
                    'late_deduction' => 0,
                    'undertime_deduction' => 0,
                ];
            }

            $rateBreakdown[$key]['days_worked'] +=
                ($dtr->time_in && $dtr->time_out) ? 1 : 0;

            $rateBreakdown[$key]['regular_hours'] += $dtrRegularHours;
            $rateBreakdown[$key]['overtime_hours'] +=
                ($dtrRegularOvertimePay > 0) ? $totalOvertimeHours : 0;
            $rateBreakdown[$key]['special_overtime_hours'] +=
                ($dtrSpecialOvertimePay > 0) ? $totalOvertimeHours : 0;
            $rateBreakdown[$key]['regular_holiday_overtime_hours'] +=
                ($dtrRegularHolidayOvertimePay > 0) ? $totalOvertimeHours : 0;
            $rateBreakdown[$key]['night_diff_hours'] += $dtrNightDiffHours;

            $rateBreakdown[$key]['basic_pay'] += $dtrBasicPay;
            $rateBreakdown[$key]['regular_overtime_pay'] += $dtrRegularOvertimePay;
            $rateBreakdown[$key]['special_overtime_pay'] += $dtrSpecialOvertimePay;
            $rateBreakdown[$key]['regular_holiday_overtime_pay'] +=
                $dtrRegularHolidayOvertimePay;
            $rateBreakdown[$key]['night_diff_pay'] += $dtrNightDiffPay;
            $rateBreakdown[$key]['regular_overtime_rate_total'] += $dtrRegularOvertimePay;
            $rateBreakdown[$key]['special_overtime_rate_total'] += $dtrSpecialOvertimePay;
            $rateBreakdown[$key]['regular_holiday_overtime_rate_total'] += $dtrRegularHolidayOvertimePay;
            $rateBreakdown[$key]['night_diff_rate_total'] += $dtrNightDiffPay;
            $rateBreakdown[$key]['holiday_pay'] +=
                $dtr->is_holiday ? $holidayAmount : 0;
            $rateBreakdown[$key]['regular_holiday_hours'] +=
                $dtr->is_holiday ? $holidayHours : 0;
            $rateBreakdown[$key]['special_holiday_hours'] +=
                (!$dtr->is_holiday && $dtr->special_holiday)
                    ? $specialHolidayHours
                    : 0;
            $rateBreakdown[$key]['sp_holiday_pay'] +=
                (!$dtr->is_holiday && $dtr->special_holiday)
                    ? $specialHolidayAmount
                    : 0;

            $rateBreakdown[$key]['late_minutes'] += $dtrLateMinutes;
            $rateBreakdown[$key]['undertime_minutes'] += $dtrUndertimeMinutes;
            $rateBreakdown[$key]['late_deduction'] += $dtrLateDeduction;
            $rateBreakdown[$key]['undertime_deduction'] += $dtrUndertimeDeduction;
        }

        $overallPay =
            $basicPay
            + $regularOvertimePay
            + $specialOvertimePay
            + $regularHolidayOvertimePay
            + $nightDiffPay
            + $holidayPay
            + $spHolidayPay;

        // Effective item rates are weighted averages, preserving mixed day classifications.
        foreach ($rateBreakdown as &$rateRow) {
            $rateRow['regular_overtime_rate'] = $rateRow['overtime_hours'] > 0 ? $rateRow['regular_overtime_rate_total'] / $rateRow['overtime_hours'] : 0;
            $rateRow['special_overtime_rate'] = $rateRow['special_overtime_hours'] > 0 ? $rateRow['special_overtime_rate_total'] / $rateRow['special_overtime_hours'] : 0;
            $rateRow['regular_holiday_overtime_rate'] = $rateRow['regular_holiday_overtime_hours'] > 0 ? $rateRow['regular_holiday_overtime_rate_total'] / $rateRow['regular_holiday_overtime_hours'] : 0;
            $rateRow['night_diff_rate'] = $rateRow['night_diff_hours'] > 0 ? $rateRow['night_diff_rate_total'] / $rateRow['night_diff_hours'] : 0;
            unset($rateRow['regular_overtime_rate_total'], $rateRow['special_overtime_rate_total'], $rateRow['regular_holiday_overtime_rate_total'], $rateRow['night_diff_rate_total']);
        }
        unset($rateRow);

        // Round the breakdown before returning it.
        foreach ($rateBreakdown as &$breakdown) {
            foreach ([
                         'regular_hours',
                         'overtime_hours',
                         'special_overtime_hours',
                         'regular_holiday_overtime_hours',
                         'regular_holiday_hours',
                         'night_diff_hours',
                         'late_minutes',
                         'undertime_minutes',
                     ] as $field) {
                $breakdown[$field] = round($breakdown[$field], 2);
            }

            foreach ([
                         'basic_pay',
                         'regular_overtime_pay',
                         'special_overtime_pay',
                         'regular_holiday_overtime_pay',
                         'night_diff_pay',
                         'holiday_pay',
                         'sp_holiday_pay',
                         'late_deduction',
                         'undertime_deduction',
                         'regular_overtime_rate', 'special_overtime_rate',
                         'regular_holiday_overtime_rate', 'night_diff_rate',
                     ] as $field) {
                $breakdown[$field] = round($breakdown[$field], 2);
            }
        }
        unset($breakdown);

        return [
            'earnings' => [
                'basic_pay' => round($basicPay, 2),
                'regular_overtime_pay' => round($regularOvertimePay, 2),
                'night_diff_pay' => round($nightDiffPay, 2),
                'holiday_pay' => round($holidayPay, 2),
                'sp_holiday_pay' => round($spHolidayPay, 2),
                'special_overtime_pay' => round($specialOvertimePay, 2),
                'regular_holiday_overtime_pay' => round($regularHolidayOvertimePay, 2),
                'overall_pay' => round($overallPay, 2),
            ],

            'deductions' => [
                'late' => round($lateDeduction, 2),
                'CB' => 75.00,
                'undertime' => round($undertimeDeduction, 2),
            ],

            'metrics' => [
                'days_worked' => $daysWorked,
                'regular_hours' => round($regularHours, 2),
                'overtime_hours' => round($overtimeHours, 2),
                'special_overtime_hours' => round($specialOvertimeHours, 2),
                'regular_holiday_overtime_hours' => round($regularHolidayOvertimeHours, 2),
                'night_diff_hours' => round($nightDiffHours, 2),
                'late_minutes' => round($lateMinutes, 2),
                'undertime_minutes' => round($undertimeMinutes, 2),

                // Reporting averages only; do not use these averages
                // to reconstruct pay items for mixed-rate periods.
                'daily_rate' => $rateCount
                    ? round($dailyRateTotal / $rateCount, 2)
                    : 0,

                'hourly_rate' => $rateCount
                    ? round($hourlyRateTotal / $rateCount, 2)
                    : 0,
            ],

            'rate_breakdown' => array_values($rateBreakdown),
        ];
    }
}
