<?php

namespace App\Services\Billing;

use App\Models\PayrollPeriod;

/** Read-only billing projection; never modifies payroll, DTR or billing records. */
class BillingExcelPreviewService
{
    private BillingGuardBillingDataService $source;

    public function __construct(BillingGuardBillingDataService $source)
    {
        $this->source = $source;
    }

    public function build(PayrollPeriod $period): array
    {
        $data = $this->source->buildForPeriod($period); // validates closed period
        $data['areas'] = array_map(function ($area) {
            $area['branches'] = array_values(array_filter($area['branches'], function ($branch) {
                return !empty($branch['company_id']) && !empty($branch['guards']);
            }));
            // Keep branch-assigned groups first and branchless area personnel last.
            usort($area['branches'], function ($a, $b) {
                // Company groups first; branches retain their saved order within each area/company.
                $aIndividual = (int) !empty($a['is_individual_posts']);
                $bIndividual = (int) !empty($b['is_individual_posts']);
                if ($aIndividual !== $bIndividual) return $aIndividual <=> $bIndividual;
                $company = strcasecmp((string) ($a['company_name'] ?? ''), (string) ($b['company_name'] ?? ''));
                if ($company !== 0) return $company;
                $order = (int) ($a['branch_sort_order'] ?? PHP_INT_MAX) <=> (int) ($b['branch_sort_order'] ?? PHP_INT_MAX);
                if ($order !== 0) return $order;
                return (int) ($a['branch_id'] ?? 0) <=> (int) ($b['branch_id'] ?? 0);
            });
            return $area;
        }, $data['areas']);
        foreach ($data['areas'] as &$area) {
            $area['branches'] = array_values($area['branches'] ?? []);
            $area['events'] = ($area['billing_style'] ?? 'contract_based') === 'simple'
                ? [] // Company Events continue through the Contract-Based/Event Billing flow.
                : array_values($area['events'] ?? []);
            $area['billing_totals'] = array_replace($this->zeroTotals(), $area['billing_totals'] ?? []);
            foreach ($area['branches'] as &$branch) {
                $branch['guards'] = array_values($branch['guards'] ?? []);
                $branch['billing_totals'] = array_replace($this->zeroTotals(), $branch['billing_totals'] ?? []);
                $branch['assigned_guard_count'] = max(1, (int) ($branch['assigned_guard_count'] ?? 1));

                // Retirement eligibility is ranked once across the entire payroll period
                // for this branch, not recalculated day by day.
                usort($branch['guards'], function ($a, $b) {
                    // Area Supervisors, Security Officers and Roving Guards belong at the end.
                    $specialPositions = ['Area Supervisor', 'Security Officer', 'Roving Guard'];
                    $aSpecial = in_array($a['position_name'] ?? '', $specialPositions, true) ? 1 : 0;
                    $bSpecial = in_array($b['position_name'] ?? '', $specialPositions, true) ? 1 : 0;
                    if ($aSpecial !== $bSpecial) return $aSpecial <=> $bSpecial;
                    $days = (int) ($b['attended_days'] ?? 0) <=> (int) ($a['attended_days'] ?? 0);
                    if ($days !== 0) return $days;
                    $names = strcasecmp((string) ($a['guard_name'] ?? ''), (string) ($b['guard_name'] ?? ''));
                    return $names !== 0 ? $names : ((int) ($a['user_id'] ?? 0) <=> (int) ($b['user_id'] ?? 0));
                });

                $eligiblePostCount = 0;
                foreach ($branch['guards'] as &$rankedGuard) {
                    $eligible = (int) ($rankedGuard['attended_days'] ?? 0) > 0
                        && (!empty($branch['is_individual_posts'])
                            || $eligiblePostCount < $branch['assigned_guard_count']);
                    $rankedGuard['is_contracted_post'] = $eligible;
                    $rankedGuard['is_additional_post'] = false;
                    $rankedGuard['retirement_rank'] = $eligible ? ++$eligiblePostCount : null;
                }
                unset($rankedGuard);

                // One additional-post guard is allowed per branch only when at
                // least two guards worked and combined attendance exceeds 15 days.
                $guardsOnDuty = count(array_filter($branch['guards'], fn ($g) => (int) ($g['attended_days'] ?? 0) > 0));
                $totalAttendedDays = array_sum(array_map(fn ($g) => (int) ($g['attended_days'] ?? 0), $branch['guards']));
                $additionalPostEligible = empty($branch['is_individual_posts'])
                    && $guardsOnDuty >= 2 && $totalAttendedDays > 15;
                if ($additionalPostEligible) {
                    foreach ($branch['guards'] as &$candidateGuard) {
                        if (!(bool) ($candidateGuard['is_contracted_post'] ?? false)
                            && (int) ($candidateGuard['attended_days'] ?? 0) > 0) {
                            $candidateGuard['is_additional_post'] = true;
                            break; // guards are already ranked; exactly one extra guard
                        }
                    }
                    unset($candidateGuard);
                }

                foreach ($branch['guards'] as &$guard) {
                    $daily = (float) $guard['billing_daily_rate'];
                    $monthly = (float) $guard['contract_cost']['contract_cost_excluding_retirement'];
                    $retirement = (float) $guard['contract_cost']['retirement_contribution'];
                    $isContractedPost = (bool) ($guard['is_contracted_post'] ?? false);
                    $isSimpleBilling = ($area['billing_style'] ?? 'contract_based') === 'simple';
                    $halfMonth = (!$isSimpleBilling && $isContractedPost) ? $monthly / 2 : 0.0;
                    $isAdditionalPost = (bool) ($guard['is_additional_post'] ?? false);
                    // Only days beyond the 15-day contracted allowance are billed as additional post.
                    // The extra-post row must never receive its full attendance count.
                    $additionalPostDays = $isAdditionalPost
                        ? min((float) ($guard['attended_days'] ?? 0), max(0, $totalAttendedDays - 15))
                        : 0.0;
                    $additionalPostDailyRate = $monthly * 12 / 365; // workbook's additional-post daily rate
                    $applyOvertimePremium = (bool) ($area['apply_overtime_rate'] ?? true);
                    $applyNightDiffPremium = (bool) ($area['apply_night_diff_rate'] ?? true);
                    $isIndividualSimpleClient = ($area['billing_style'] ?? 'contract_based') === 'simple'
                        && ($area['client_category'] ?? null) === 'individual';
                    $regularOtMultiplier = $applyOvertimePremium ? ($isIndividualSimpleClient ? 1.00 : 1.25) : 1.0;
                    $specialOtMultiplier = $applyOvertimePremium ? ($isIndividualSimpleClient ? 1.30 : 1.69) : 1.0;
                    $holidayOtMultiplier = $applyOvertimePremium ? ($isIndividualSimpleClient ? 2.00 : 2.60) : 1.0;

                    if ($isIndividualSimpleClient) {
                        // For Individual clients using Simple Style, calculate each day's OT
                        // against that date's effective regional PayRate, not a period average.
                        $regularOt = 0.0;
                        $specialOt = 0.0;
                        $holidayOt = 0.0;
                        foreach (($guard['days'] ?? []) as $day) {
                            $dayRate = (float) ($day['daily_rate'] ?? $daily);
                            $dayHourlyRate = $dayRate / 8;
                            $dayOtHours = (float) ($day['overtime_hours'] ?? 0);
                            if ($dayOtHours <= 0) continue;
                            if (!empty($day['is_holiday'])) {
                                $holidayOt += $dayOtHours * $dayHourlyRate * $holidayOtMultiplier;
                            } elseif (!empty($day['special_holiday'])
                                || (\Illuminate\Support\Carbon::parse($day['work_date'])->isSunday()
                                    && !empty($area['apply_special_holiday_premium']))) {
                                $specialOt += $dayOtHours * $dayHourlyRate * $specialOtMultiplier;
                            } else {
                                $regularOt += $dayOtHours * $dayHourlyRate * $regularOtMultiplier;
                            }
                        }
                    } else {
                        $regularOt = (float) $guard['regular_ot_hours'] * ($daily / 8 * $regularOtMultiplier);
                        $specialOt = (float) $guard['sunday_special_ot_hours'] * ($daily / 8 * $specialOtMultiplier);
                        $holidayOt = (float) $guard['regular_holiday_ot_hours'] * ($daily / 8 * $holidayOtMultiplier);
                    }
                    $regularNd = $applyNightDiffPremium ? (float) $guard['regular_nd_hours'] * ($daily / 8 * $regularOtMultiplier * .10) : 0;
                    $specialNd = $applyNightDiffPremium ? (float) $guard['sunday_special_nd_hours'] * ($daily / 8 * $specialOtMultiplier * .10) : 0;
                    $holidayNd = $applyNightDiffPremium ? (float) $guard['legal_holiday_nd_hours'] * ($daily / 8 * $holidayOtMultiplier * .10) : 0;
                    $simpleNdDays = 0;
                    $simpleNdAmount = 0.0;
                    if ($isSimpleBilling && $applyNightDiffPremium) {
                        // Recorded DTR ND time identifies qualifying attended days.
                        // When Simple Style Contract Cost Configuration is enabled, use
                        // the client-entered monthly ND cost divided by 30 as the daily
                        // ND billing amount. Otherwise retain the existing three-hour
                        // calculation as the legacy fallback.
                        $simpleConfig = $guard['simple_contribution_configuration'] ?? null;
                        $useConfiguredNd = !empty($simpleConfig['enabled']);
                        $configuredDailyNd = $useConfiguredNd
                            ? ((float) ($simpleConfig['night_differential_monthly'] ?? 0) / 30)
                            : null;

                        foreach (($guard['days'] ?? []) as $ndDay) {
                            $ndHours = (float) ($ndDay['night_differential_hours'] ?? 0);
                            if ($ndHours <= 0 || empty($ndDay['attended'])) continue;
                            $simpleNdDays++;
                            if ($useConfiguredNd) {
                                $simpleNdAmount += $configuredDailyNd;
                            } else {
                                $dayRate = (float) ($ndDay['daily_rate'] ?? $daily);
                                $simpleNdAmount += ($dayRate / 8) * .10 * 3;
                            }
                        }
                        $regularNd = round($simpleNdAmount, 2);
                        $specialNd = 0.0;
                        $holidayNd = 0.0;
                    }
                    // Simple Style settings are client-specific; Contract-Based keeps its original rules.
                    $isCebuanaBilling = ($area['billing_style'] ?? 'contract_based') === 'cebuana';
                    $includeRetirement = !$isSimpleBilling || (bool) ($area['include_retirement_contribution'] ?? true);
                    $agencyFeeRate = max(0, min(100, (float) ($area['agency_fee_percentage'] ?? 20))) / 100;
                    // Deductions follow the applicable post basis: retirement is included only when enabled.
                    $deductionHourly = ($monthly + (($isContractedPost && $includeRetirement) ? $retirement : 0.0) + $monthly * .20) * 12 / 365 / 8;
                    $deductionHours = (float) $guard['late_hours'] + (float) $guard['undertime_hours'];
                    $deductions = $deductionHours * $deductionHourly;
                    // Additional posts are billed at the daily additional-post rate
                    // for the guard's attended days in this 15-day payroll period.
                    $penaltyHours = 0.0;
                    $additionalPostAmount = $additionalPostDays * $additionalPostDailyRate;
                    $allowances = $isSimpleBilling ? (float) ($guard['billing_allowance_total'] ?? 0) : 0.0;
                    $simpleBreakdown = null;
                    $simpleDayPay = 0.0;
                    if ($isSimpleBilling) {
                        $simpleBreakdown = [
                            'regular_days' => 0, 'regular_pay' => 0.0,
                            'legal_holiday_days' => 0, 'legal_holiday_pay' => 0.0,
                            'special_holiday_days' => 0, 'special_holiday_pay' => 0.0,
                            'sunday_special_days' => 0, 'sunday_special_pay' => 0.0,
                            'regular_ot_hours' => 0.0, 'regular_ot_amount' => 0.0,
                            'legal_holiday_ot_hours' => 0.0, 'legal_holiday_ot_amount' => 0.0,
                            'special_holiday_ot_hours' => 0.0, 'special_holiday_ot_amount' => 0.0,
                            'sunday_special_ot_hours' => 0.0, 'sunday_special_ot_amount' => 0.0,
                            'night_differential_days' => 0, 'night_differential_amount' => 0.0,
                        ];

                        foreach (($guard['days'] ?? []) as $day) {
                            if (empty($day['attended'])) continue;

                            $dayRate = (float) ($day['daily_rate'] ?? $daily);
                            $dayDate = (string) ($day['work_date'] ?? '');
                            $isSundayWod = $dayDate !== ''
                                && \Illuminate\Support\Carbon::parse($dayDate)->isSunday()
                                && !empty($area['apply_special_holiday_premium']);

                            // Classification precedence: legal holiday, actual special holiday,
                            // Sunday WOD under the client's setting, then regular day.
                            if (!empty($day['is_holiday'])) {
                                $category = 'legal_holiday';
                                $dayPay = $dayRate * 2.0;
                            } elseif (!empty($day['special_holiday'])) {
                                $category = 'special_holiday';
                                $dayPay = $dayRate * 1.30;
                            } elseif ($isSundayWod) {
                                $category = 'sunday_special';
                                $dayPay = $dayRate * 1.30;
                            } else {
                                $category = 'regular';
                                $dayPay = $dayRate;
                            }

                            $simpleBreakdown[$category.'_days']++;
                            $simpleBreakdown[$category.'_pay'] += $dayPay;
                            $simpleDayPay += $dayPay;

                            $hours = (float) ($day['overtime_hours'] ?? 0);
                            if ($hours > 0) {
                                $hourly = $dayRate / 8;
                                if ($category === 'legal_holiday') {
                                    $simpleBreakdown['legal_holiday_ot_hours'] += $hours;
                                    $simpleBreakdown['legal_holiday_ot_amount'] += $hours * $hourly * $holidayOtMultiplier;
                                } elseif ($category === 'special_holiday') {
                                    $simpleBreakdown['special_holiday_ot_hours'] += $hours;
                                    $simpleBreakdown['special_holiday_ot_amount'] += $hours * $hourly * $specialOtMultiplier;
                                } elseif ($category === 'sunday_special') {
                                    $simpleBreakdown['sunday_special_ot_hours'] += $hours;
                                    $simpleBreakdown['sunday_special_ot_amount'] += $hours * $hourly * $specialOtMultiplier;
                                } else {
                                    $simpleBreakdown['regular_ot_hours'] += $hours;
                                    $simpleBreakdown['regular_ot_amount'] += $hours * $hourly * $regularOtMultiplier;
                                }
                            }
                        }

                        $simpleBreakdown['night_differential_days'] = $simpleNdDays;
                        $simpleBreakdown['night_differential_amount'] = round($simpleNdAmount, 2);
                        foreach ($simpleBreakdown as $key => $value) {
                            if (str_ends_with($key, '_pay') || str_ends_with($key, '_amount') || str_ends_with($key, '_hours')) {
                                $simpleBreakdown[$key] = round((float) $value, 2);
                            }
                        }
                        $simpleDayPay = round($simpleDayPay, 2);
                    }

                    $beforeFee = $halfMonth + $simpleDayPay + $additionalPostAmount + $regularOt + $specialOt + $holidayOt
                        + $regularNd + $specialNd + $holidayNd + $allowances - $deductions;
                    if ($isSimpleBilling) {
                        $beforeFee = round($beforeFee, 2);
                    }
                    $cost = $guard['contract_cost'];
                    $benefitComponents = [
                        'average_pay_month' => ($isContractedPost && !$isSimpleBilling) ? round((float) $cost['average_pay_month'] / 2, 2) : 0.0,
                        'thirteenth_month_pay' => $isContractedPost ? round((float) $cost['thirteenth_month_pay'] / 2, 2) : 0.0,
                        'five_day_incentive' => $isContractedPost ? round((float) $cost['five_day_incentive'] / 2, 2) : 0.0,
                        'uniform_allowance' => $isContractedPost ? round((float) $cost['uniform_allowance'] / 2, 2) : 0.0,
                        'sss_premium' => $isContractedPost ? round((float) $cost['sss_premium'] / 2, 2) : 0.0,
                        'philhealth' => $isContractedPost ? round((float) $cost['philhealth'] / 2, 2) : 0.0,
                        'pagibig' => $isContractedPost ? round((float) $cost['pagibig'] / 2, 2) : 0.0,
                        'ecc_contribution' => $isContractedPost ? round((float) $cost['ecc_contribution'] / 2, 2) : 0.0,
                        'retirement_contribution' => ($isContractedPost && $includeRetirement) ? round((float) $cost['retirement_contribution'] / 2, 2) : 0.0,
                    ];
                    if ($isSimpleBilling) {
                        // Simple Style uses its own monthly contribution amounts when
                        // Contract Cost Configuration is enabled. Convert monthly
                        // amounts to a per-attended-day basis; PhilHealth uses the
                        // Simple Style monthly amount, never the percentage setting.
                        $simpleConfig = $guard['simple_contribution_configuration'] ?? null;
                        if (!empty($simpleConfig['enabled'])) {
                            $attendedDays = array_values(array_filter(
                                $guard['days'] ?? [],
                                fn ($day) => !empty($day['attended'])
                            ));

                            $dailyThirteenth = 0.0;
                            $dailyFiveDay = 0.0;
                            $dailyRetirement = 0.0;
                            foreach ($attendedDays as $attendedDay) {
                                $attendedRate = (float) ($attendedDay['daily_rate'] ?? $daily);
                                $dailyThirteenth += ($attendedRate * 365 / 12 / 12 / 30);
                                $dailyFiveDay += ($attendedRate * 5 / 12 / 30);
                                $dailyRetirement += ($attendedRate * 22.5 / 12 / 30);
                            }

                            $attendedCount = count($attendedDays);
                            $benefitComponents['thirteenth_month_pay'] = round($dailyThirteenth, 2);
                            $benefitComponents['five_day_incentive'] = round($dailyFiveDay, 2);
                            $benefitComponents['uniform_allowance'] = round(
                                ((float) ($simpleConfig['uniform_monthly'] ?? 0) / 30) * $attendedCount, 2
                            );
                            $benefitComponents['sss_premium'] = round(
                                ((float) ($simpleConfig['sss_monthly'] ?? 0) / 30) * $attendedCount, 2
                            );
                            $benefitComponents['philhealth'] = round(
                                ((float) ($simpleConfig['philhealth_monthly'] ?? 0) / 30) * $attendedCount, 2
                            );
                            $benefitComponents['pagibig'] = round(
                                ((float) ($simpleConfig['pagibig_monthly'] ?? 0) / 30) * $attendedCount, 2
                            );
                            $benefitComponents['ecc_contribution'] = round(
                                ((float) ($simpleConfig['ecc_monthly'] ?? 0) / 30) * $attendedCount, 2
                            );
                            $benefitComponents['retirement_contribution'] = $includeRetirement
                                ? round($dailyRetirement, 2)
                                : 0.0;
                        }

                        // Reconcile cent-level component rounding so the Simple Style
                        // line items add up exactly to the stored subtotal.
                        $lineSubtotal = array_sum($benefitComponents)
                            + round($simpleDayPay, 2)
                            + round($additionalPostAmount, 2)
                            + round($regularOt, 2) + round($specialOt, 2) + round($holidayOt, 2)
                            + round($regularNd, 2) + round($specialNd, 2) + round($holidayNd, 2)
                            + round($allowances, 2) - round($deductions, 2);
                        $benefitComponents['average_pay_month'] = round(
                            $benefitComponents['average_pay_month'] + round($beforeFee - $lineSubtotal, 2),
                            2
                        );
                    }
                    // Simple Style agency fee is charged on eligible billable amounts.
                    // Uniform and statutory contributions (SSS, PhilHealth, Pag-IBIG,
                    // ECC) are excluded; 13th month, 5-day incentive and retirement remain included.
                    $simpleAgencyFeeBase = $beforeFee;
                    if ($isSimpleBilling) {
                        $simpleAgencyFeeBase += (float) $benefitComponents['thirteenth_month_pay']
                            + (float) $benefitComponents['five_day_incentive']
                            + (float) $benefitComponents['retirement_contribution'];
                    }
                    $fee = ($isSimpleBilling ? $simpleAgencyFeeBase * $agencyFeeRate : $beforeFee * 0.20);
                    if ($isSimpleBilling) {
                        $fee = round($fee, 2);
                    }
                    // Simple Style Billing intentionally excludes EWT for now.
                    $ewt = $isSimpleBilling ? 0.0 : $fee * .02;
                    $retirementHalf = ($isContractedPost && $includeRetirement) ? $retirement / 2 : 0.0;
                    if ($isSimpleBilling) {
                        // Simple Style Gross Billing must include every benefit amount
                        // displayed in the billing breakdown. The retirement contribution
                        // is already one of those components, so do not add retirementHalf
                        // again as a separate amount. average_pay_month is an internal
                        // balancing field and is intentionally excluded from this sum.
                        $simpleBenefitTotal = 0.0;
                        foreach ([
                            'thirteenth_month_pay',
                            'five_day_incentive',
                            'uniform_allowance',
                            'sss_premium',
                            'philhealth',
                            'pagibig',
                            'ecc_contribution',
                            'retirement_contribution',
                        ] as $benefitKey) {
                            $simpleBenefitTotal += (float) ($benefitComponents[$benefitKey] ?? 0);
                        }
                        $gross = $beforeFee + $simpleBenefitTotal + $fee - $ewt;
                    } else {
                        $gross = $beforeFee + $fee - $ewt + $retirementHalf;
                    }
                    $penaltyAmount = $penaltyHours * 200;
                    $cebuanaAgencyFeeDeduction = $isCebuanaBilling ? round($fee * 0.05, 2) : 0.0;
                    $net = $gross - $penaltyAmount - $cebuanaAgencyFeeDeduction;
                    if ($isSimpleBilling) {
                        $gross = round($gross, 2);
                        $penaltyAmount = round($penaltyAmount, 2);
                        $net = round($gross - $penaltyAmount, 2);
                    }
                    $guard['billing'] = [
                        'billing_style' => $area['billing_style'] ?? 'contract_based',
                        'agency_fee_percentage' => $isSimpleBilling ? round($agencyFeeRate * 100, 2) : 20.00,
                        'include_retirement_contribution' => $includeRetirement,
                        'premium_policy' => [
                            'client_id' => $area['client_id'] ?? null,
                            'apply_overtime_rate' => $applyOvertimePremium,
                            'apply_night_diff_rate' => $applyNightDiffPremium,
                            'premium_combination_method' => $area['premium_combination_method'] ?? 'billing_formula',
                        ],
                        'guard_count' => $isContractedPost ? 1 : 0,
                        'is_contracted_post' => $isContractedPost,
                        'is_additional_post' => $isAdditionalPost,
                        'retirement_rank' => $guard['retirement_rank'] ?? null,
                        'half_month_rate' => round($halfMonth, 2),
                        'benefit_components' => $benefitComponents,
                        'allowances' => round($allowances, 2),
                        'allowance_items' => $isSimpleBilling ? ($guard['billing_allowances'] ?? []) : [],
                        'simple_breakdown' => $simpleBreakdown,
                        'additional_post_days' => $additionalPostDays,
                        'additional_post_daily_rate' => round($additionalPostDailyRate, 2),
                        'additional_post_amount' => round($additionalPostAmount, 2),
                        'regular_ot' => round($regularOt, 2),
                        'special_ot' => round($specialOt, 2),
                        'holiday_ot' => round($holidayOt, 2),
                        'regular_nd' => round($regularNd, 2),
                        'special_nd' => round($specialNd, 2),
                        'holiday_nd' => round($holidayNd, 2),
                        'night_differential_days' => $isSimpleBilling ? $simpleNdDays : null,
                        'night_differential_amount' => $isSimpleBilling ? round($simpleNdAmount, 2) : null,
                        'agency_fee_base' => $isSimpleBilling ? round($simpleAgencyFeeBase, 2) : round($beforeFee, 2),
                        'deduction_hours' => round($deductionHours, 2),
                        'deductions' => round($deductions, 2),
                        'before_fee' => round($beforeFee, 2),
                        'agency_fee' => round($fee, 2),
                        'vat' => 0.0,
                        'ewt' => round($ewt, 2),
                        'cebuana_agency_fee_deduction' => $cebuanaAgencyFeeDeduction,
                        'retirement_half' => round($retirementHalf, 2),
                        'gross' => round($gross, 2),
                        'penalty_hours' => $penaltyHours,
                        'penalty_amount' => round($penaltyAmount, 2),
                        'net_payable' => round($net, 2),
                    ];
                    foreach ($guard['billing'] as $key => $value) {
                        if (!isset($area['billing_totals'][$key]) || !is_numeric($value)) continue;
                        $area['billing_totals'][$key] += $value;
                        $branch['billing_totals'][$key] = (float) ($branch['billing_totals'][$key] ?? 0) + (float) $value;
                    }
                }
                foreach ($branch['billing_totals'] as $key => $value) {
                    if ($key !== 'guard_count') {
                        $branch['billing_totals'][$key] = round((float) $value, 2);
                    }
                }
            }
            // Company Events remain a separate billing category. Each guard is
            // charged for every attended event date at the existing additional-post rate.
            foreach (($area['events'] ?? []) as &$event) {
                $event['guards'] = array_values($event['guards'] ?? []);
                $event['billing_totals'] = array_replace($this->zeroTotals(), $event['billing_totals'] ?? []);
                foreach ($event['guards'] as &$eventGuard) {
                    $attendedRates = [];
                    foreach ($eventGuard['days'] as $eventDay) {
                        if (!empty($eventDay['attended'])) {
                            $attendedRates[] = (float) $eventDay['daily_rate'];
                        }
                    }
                    if (!$attendedRates || (int) ($eventGuard['attended_days'] ?? 0) < 1) {
                        $eventGuard['billing'] = [
                            'category' => 'company_event',
                            'event_id' => $event['event_id'],
                            'event_name' => $event['event_name'],
                            'attended_days' => 0,
                            'additional_post_daily_rate' => 0,
                            'additional_post_amount' => 0,
                            'before_fee' => 0,
                            'agency_fee' => 0,
                            'ewt' => 0,
                            'retirement_half' => 0,
                            'net_payable' => 0,
                            'dtr_ids' => $eventGuard['dtr_ids'],
                        ];
                        continue;
                    }

                    $averageDailyRate = array_sum($attendedRates) / count($attendedRates);
                    $monthlyContractCost = (new BillingContractCostCalculator())->calculate($averageDailyRate)['contract_cost_excluding_retirement'];
                    $additionalPostDailyRate = $monthlyContractCost * 12 / 365;
                    $attendedDays = (int) $eventGuard['attended_days'];
                    $baseAmount = $attendedDays * $additionalPostDailyRate;
                    $agencyFee = $baseAmount * .20;
                    $ewt = $agencyFee * .02;
                    $net = $baseAmount + $agencyFee - $ewt;

                    $eventGuard['billing'] = [
                        'category' => 'company_event',
                        'event_id' => $event['event_id'],
                        'event_name' => $event['event_name'],
                        'payment_handling' => $event['payment_handling'],
                        'attended_days' => $attendedDays,
                        'additional_post_daily_rate' => round($additionalPostDailyRate, 2),
                        'additional_post_amount' => round($baseAmount, 2),
                        'before_fee' => round($baseAmount, 2),
                        'agency_fee' => round($agencyFee, 2),
                        'ewt' => round($ewt, 2),
                        'cebuana_agency_fee_deduction' => $cebuanaAgencyFeeDeduction,
                        'retirement_half' => 0,
                        'net_payable' => round($net, 2),
                        'dtr_ids' => $eventGuard['dtr_ids'],
                    ];

                    foreach (['additional_post_amount', 'before_fee', 'agency_fee', 'ewt', 'net_payable'] as $key) {
                        $event['billing_totals'][$key] += $eventGuard['billing'][$key];
                        $area['billing_totals'][$key] += $eventGuard['billing'][$key];
                    }
                }
                unset($eventGuard);
                foreach ($event['billing_totals'] as $key => $value) {
                    if ($key !== 'guard_count') $event['billing_totals'][$key] = round((float) $value, 2);
                }
            }
            unset($event);

            foreach ($area['billing_totals'] as $key => $value) {
                if ($key !== 'guard_count') {
                    $area['billing_totals'][$key] = round((float) $value, 2);
                }
            }
        }
        unset($area, $branch, $guard);

        // Split each area by company while keeping events in their own collection.
        $companyAreas = [];
        foreach ($data['areas'] as $area) {
            $companyBuckets = [];
            foreach ($area['branches'] as $branch) {
                $key = (string) ($branch['company_id'] ?? '');
                $companyBuckets[$key]['branches'][] = $branch;
                $companyBuckets[$key]['company_name'] = $branch['company_name'] ?? null;
            }
            foreach (($area['events'] ?? []) as $event) {
                $key = (string) ($event['company_id'] ?? '');
                $companyBuckets[$key]['events'][] = $event;
                $companyBuckets[$key]['company_name'] = $event['company_name'] ?? null;
            }

            foreach ($companyBuckets as $companyId => $bucket) {
                $companyArea = $area;
                $companyArea['branches'] = array_values($bucket['branches'] ?? []);
                $companyArea['events'] = array_values($bucket['events'] ?? []);
                $companyArea['company_id'] = $companyId !== '' ? (int) $companyId : null;
                $companyArea['company_name'] = $bucket['company_name'] ?? null;
                $companyArea['billing_totals'] = $this->zeroTotals();
                foreach ($companyArea['branches'] as $companyBranch) {
                    foreach (($companyBranch['billing_totals'] ?? $this->zeroTotals()) as $key => $value) {
                        if (isset($companyArea['billing_totals'][$key]) && is_numeric($value)) {
                            $companyArea['billing_totals'][$key] += $value;
                        }
                    }
                }
                foreach ($companyArea['events'] as $companyEvent) {
                    foreach (($companyEvent['billing_totals'] ?? $this->zeroTotals()) as $key => $value) {
                        if (isset($companyArea['billing_totals'][$key]) && is_numeric($value)) {
                            $companyArea['billing_totals'][$key] += $value;
                        }
                    }
                }
                foreach ($companyArea['billing_totals'] as $key => $value) {
                    if ($key !== 'guard_count') $companyArea['billing_totals'][$key] = round((float) $value, 2);
                }
                $companyAreas[] = $companyArea;
            }
        }
        $data['areas'] = $companyAreas;

        return $data;
    }

    private function zeroTotals(): array
    {
        return array_fill_keys([
            'guard_count', 'half_month_rate', 'additional_post_amount', 'regular_ot',
            'special_ot', 'holiday_ot', 'regular_nd', 'special_nd', 'holiday_nd',
            'deduction_hours', 'deductions', 'before_fee', 'agency_fee', 'vat', 'ewt', 'cebuana_agency_fee_deduction', 'retirement_half',
            'gross', 'penalty_amount', 'net_payable',
        ], 0);
    }
}
