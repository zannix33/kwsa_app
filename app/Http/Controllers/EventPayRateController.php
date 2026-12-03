<?php

namespace App\Http\Controllers;

use App\Models\EventPayRate;
use Illuminate\Http\Request;

class EventPayRateController extends Controller
{
    public function index()
    {
        $rates = EventPayRate::orderByRaw("CASE WHEN region_type = 'NCR' THEN 0 ELSE 1 END")
            ->get()
            ->keyBy('region_type');

        return view('pages.event_pay_rates.index', compact('rates'));
    }

    public function update(Request $request, EventPayRate $eventPayRate)
    {
        $validated = $request->validate([
            'event_pay_rate' => 'required|numeric|min:0.01|max:9999999999.99',
            'event_billing_rate' => 'required|numeric|min:0.01|max:9999999999.99',
        ]);

        $eventPayRate->update($validated);

        return redirect()->route('event-pay-rates.index')
            ->with('success', $eventPayRate->region_type . ' event rates saved successfully.');
    }
}
