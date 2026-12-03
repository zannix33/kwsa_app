<?php

namespace App\Http\Controllers;

use App\Exports\EventBillingExport;
use App\Models\PayrollPeriod;
use App\Services\Billing\EventBillingService;

class EventBillingController extends Controller
{
    public function index()
    {
        $periods = PayrollPeriod::query()->orderByDesc('date_from')->get();
        return view('pages.event_billing.index', compact('periods'));
    }

    public function preview(PayrollPeriod $period, EventBillingService $service)
    {
        $data = $service->build($period);
        abort_if($data['events']->isEmpty(), 404, 'No paid-on-day event DTRs were found for this payroll period.');
        return view('pages.event_billing.preview', $data);
    }

    public function export(PayrollPeriod $period, EventBillingService $service)
    {
        $data = $service->build($period);
        abort_if($data['events']->isEmpty(), 404, 'No paid-on-day event DTRs were found for this payroll period.');
        $safe = preg_replace('/[^A-Za-z0-9_-]+/', '-', $period->name ?: ('period-' . $period->id));
        return (new EventBillingExport($data))->download('Kingwizard-Event-Billing-' . trim($safe, '-') . '.xlsx');
    }
}
