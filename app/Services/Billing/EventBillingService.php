<?php

namespace App\Services\Billing;

use App\Models\DailyTimeRecord;
use App\Models\EventPayRate;
use App\Models\PayrollPeriod;
use Illuminate\Support\Collection;

class EventBillingService
{
    public function build(PayrollPeriod $period): array
    {
        $dtrs = DailyTimeRecord::query()
            ->whereBetween('work_date', [$period->date_from, $period->date_to])
            ->whereNotNull('company_event_id')
            ->whereHas('companyEvent', function ($query) {
                $query->where('payment_handling', 'paid_on_day')->where('active', true);
            })
            ->with(['user', 'companyEvent.company', 'companyEvent.area', 'companyEvent.branch'])
            ->orderBy('company_event_id')->orderBy('work_date')->orderBy('user_id')
            ->get();

        $rates = EventPayRate::query()->get()->keyBy('region_type');
        $events = $dtrs->groupBy('company_event_id')->map(function (Collection $eventDtrs) use ($rates) {
            $event = $eventDtrs->first()->companyEvent;
            if (!$event || !$event->area) return null;

            // Client-defined area classification is authoritative; do not infer from geographical region.
            $regionType = $event->area->region_type ?: 'NCR';
            $rate = $rates->get($regionType);
            $billingRate = (float) ($rate->event_billing_rate ?? 0);
            $payRate = (float) ($rate->event_pay_rate ?? 0);

            $days = $eventDtrs->groupBy(fn ($dtr) => $dtr->work_date->format('Y-m-d'))
                ->map(function (Collection $dayDtrs, string $date) use ($billingRate, $payRate) {
                    $personnel = $dayDtrs->pluck('user_id')->filter()->unique()->count();
                    $amount = $personnel * $billingRate;
                    return [
                        'date' => $date,
                        'personnel_count' => $personnel,
                        'billing_rate' => $billingRate,
                        'pay_rate' => $payRate,
                        'total_amount' => $amount,
                        'personnel_names' => $dayDtrs->unique('user_id')->map(fn ($dtr) => $dtr->user->name ?? '')->filter()->values()->all(),
                    ];
                })->values();

            $totalPersonnel = $days->sum('personnel_count');
            $gross = $days->sum('total_amount');
            $ewt = round($gross * 0.02, 2);

            return [
                'event_id' => $event->id,
                'event_name' => $event->name,
                'company_name' => $event->company->name ?? '',
                'location' => $event->branch->name ?? ($event->area->name ?? ''),
                'region_type' => $regionType,
                'event_pay_rate' => $payRate,
                'event_billing_rate' => $billingRate,
                'days' => $days,
                'total_personnel_days' => $totalPersonnel,
                'gross' => $gross,
                'ewt' => $ewt,
                'net_pay' => $gross - $ewt,
            ];
        })->filter()->values();

        // Show only calendar dates that contain at least one qualifying paid-on-day event DTR.
        // Keep dates unique across events and sort chronologically.
        $eventDates = $dtrs->pluck('work_date')
            ->map(fn ($date) => \Carbon\Carbon::parse($date)->format('Y-m-d'))
            ->unique()
            ->sort()
            ->values();

        $periodCovered = $eventDates
            ->map(fn ($date) => \Carbon\Carbon::parse($date)->format('F j, Y'))
            ->implode('; ');

        return [
            'period' => $period,
            'period_dates' => $eventDates,
            'period_covered' => $periodCovered,
            'events' => $events,
            'gross' => $events->sum('gross'),
            'ewt' => $events->sum('ewt'),
            'net_pay' => $events->sum('net_pay'),
        ];
    }
}
