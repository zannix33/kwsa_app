<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Simple Style Billing — {{ $period['name'] ?? 'Payroll period' }}</title>
<style>
*{box-sizing:border-box}body{font-family:Arial,Helvetica,sans-serif;color:#222;margin:18px;font-size:12px}.toolbar{margin-bottom:16px}.toolbar a{display:inline-block;padding:9px 14px;background:#1769aa;color:#fff;text-decoration:none;border-radius:4px;font-weight:bold}.sheet{margin:0 auto 30px;page-break-after:always}.sheet:last-child{page-break-after:auto}.heading{text-align:center;font-size:20px;font-weight:bold;margin-bottom:12px}.details,.billing,.summary{width:100%;border-collapse:collapse;margin-bottom:12px}.details td,.billing th,.billing td,.summary td{border:1px solid #777;padding:6px}.details .label,.billing th{background:#edf1f5;font-weight:bold}.billing th{text-align:center}.billing td.num,.summary td:last-child{text-align:right}.billing td.left{text-align:left}.billing tr.total td{font-weight:bold;background:#e4ebf2}.summary{width:360px;margin-left:auto}.summary td:last-child{font-weight:bold;text-align:right}.muted{color:#666;font-size:11px}@media print{.toolbar{display:none}.sheet{page-break-after:always}}
</style>
</head>
<body>
@if(!empty($isHistoricalSnapshot))
<div class="toolbar"><strong>Historical billing snapshot</strong> — {{ $historicalBilling->invoice_number ?: 'Draft #'.$historicalBilling->id }}. Saved calculation values are shown; current client settings are not used.</div>
@endif
<div class="toolbar"><a href="{{ !empty($isHistoricalSnapshot) ? route('billing.historical-excel-export', $historicalBilling) : route('billing.excel-export', array_merge(['period' => $period->id], request()->query())) }}">Export Simple Billing to Excel</a></div>
@foreach($areas as $area)
    @php
        $company = $companies->get($area['company_id'] ?? null);
        $rows = collect($area['branches'] ?? [])->flatMap(function($branch) {
            return collect($branch['guards'] ?? [])->map(fn($guard) => ['branch' => $branch, 'guard' => $guard]);
        });
        $totals = $area['billing_totals'] ?? [];
        $money = fn($v) => number_format((float)$v, 2);
        $sum = fn($key) => $rows->sum(fn($row) => (float)($row['guard']['billing'][$key] ?? 0));
        $previousBranchLabel = null;
    @endphp
    <section class="sheet">
        <div class="heading">KINGWIZARD SECURITY AGENCY — SIMPLE STYLE BILLING</div>
        <table class="details">
            <tr><td class="label">Client</td><td>{{ $area['client_name'] ?? '' }}</td><td class="label">Company</td><td>{{ $company->name ?? ($area['company_name'] ?? '') }}</td></tr>
            <tr><td class="label">Area</td><td>{{ $area['area_name'] ?? '' }}</td><td class="label">Payroll Period</td><td>{{ date('M d, Y', strtotime($period['date_from'])) }} – {{ date('M d, Y', strtotime($period['date_to'])) }}</td></tr>
            <tr><td class="label">Agency Fee</td><td>{{ number_format((float)($area['agency_fee_percentage'] ?? 0), 2) }}%</td><td class="label">Retirement Contribution</td><td>{{ !empty($area['include_retirement_contribution']) ? 'Included' : 'Excluded' }}</td></tr>
        </table>
        <table class="billing">
            <thead><tr>
                <th>Branch</th><th>Guard</th><th>Days</th><th>Daily Rate</th>
                <th>Basic Pay (Days × PayRate)</th><th>13th Month</th><th>5-Day Incentive</th><th>Uniform</th>
                <th>SSS</th><th>PhilHealth</th><th>HDMF</th><th>ECC</th><th>Retirement</th>
                <th>Additional Post</th><th>Regular OT</th><th>Sunday / Special OT</th><th>Legal Holiday OT</th><th>Regular ND</th><th>Sunday / Special ND</th><th>Holiday ND</th>
                <th>Special Holiday Premium</th><th>Late / Undertime</th><th>Allowances</th><th>Subtotal</th><th>Agency Fee</th><th>Gross Billing</th><th>Penalties</th><th>Net Payable</th>
            </tr></thead>
            <tbody>
            @foreach($rows as $row)
                @php
                    $branch = $row['branch']; $guard = $row['guard']; $v = $guard['billing'] ?? [];
                    $b = $v['benefit_components'] ?? [];
                    $branchLabel = !empty($branch['is_individual_posts']) ? 'INDIVIDUAL POSTS' : ($branch['branch_name'] ?? '');
                    $showBranchLabel = $branchLabel !== $previousBranchLabel;
                    $previousBranchLabel = $branchLabel;
                @endphp
                <tr>
                    <td class="left">{{ $showBranchLabel ? $branchLabel : '' }}</td><td class="left">{{ $guard['guard_name'] ?? '' }}</td>
                    <td class="num">{{ number_format((float)($guard['attended_days'] ?? 0), 0) }}</td><td class="num">{{ $money($guard['billing_daily_rate'] ?? 0) }}</td>
                    <td class="num">{{ $money($b['average_pay_month'] ?? 0) }}</td><td class="num">{{ $money($b['thirteenth_month_pay'] ?? 0) }}</td>
                    <td class="num">{{ $money($b['five_day_incentive'] ?? 0) }}</td><td class="num">{{ $money($b['uniform_allowance'] ?? 0) }}</td>
                    <td class="num">{{ $money($b['sss_premium'] ?? 0) }}</td><td class="num">{{ $money($b['philhealth'] ?? 0) }}</td>
                    <td class="num">{{ $money($b['pagibig'] ?? 0) }}</td><td class="num">{{ $money($b['ecc_contribution'] ?? 0) }}</td>
                    <td class="num">{{ $money($b['retirement_contribution'] ?? 0) }}</td><td class="num">{{ $money($v['additional_post_amount'] ?? 0) }}</td>
                    <td class="num">{{ $money($v['regular_ot'] ?? 0) }}</td><td class="num">{{ $money($v['special_ot'] ?? 0) }}</td><td class="num">{{ $money($v['holiday_ot'] ?? 0) }}</td><td class="num">{{ $money($v['regular_nd'] ?? 0) }}</td><td class="num">{{ $money($v['special_nd'] ?? 0) }}</td><td class="num">{{ $money($v['holiday_nd'] ?? 0) }}</td><td class="num">{{ $money($v['special_holiday_premium'] ?? 0) }}</td><td class="num">{{ $money($v['deductions'] ?? 0) }}</td>
                    <td class="num">{{ $money($v['allowances'] ?? 0) }}</td><td class="num">{{ $money($v['before_fee'] ?? 0) }}</td>
                    <td class="num">{{ $money($v['agency_fee'] ?? 0) }}</td><td class="num">{{ $money($v['gross'] ?? 0) }}</td><td class="num">{{ $money($v['penalty_amount'] ?? 0) }}</td><td class="num">{{ $money($v['net_payable'] ?? 0) }}</td>
                </tr>
            @endforeach
            <tr class="total"><td colspan="23">TOTAL</td><td class="num">{{ $money($totals['before_fee'] ?? 0) }}</td><td class="num">{{ $money($totals['agency_fee'] ?? 0) }}</td><td class="num">{{ $money($totals['gross'] ?? 0) }}</td><td class="num">{{ $money($totals['penalty_amount'] ?? 0) }}</td><td class="num">{{ $money($totals['net_payable'] ?? 0) }}</td></tr>
            </tbody>
        </table>
        <table class="summary">
            <tr><td>Subtotal</td><td>{{ $money($totals['before_fee'] ?? 0) }}</td></tr>
            <tr><td>Agency Fee ({{ number_format((float)($area['agency_fee_percentage'] ?? 0), 2) }}%)</td><td>{{ $money($totals['agency_fee'] ?? 0) }}</td></tr>
            <tr><td>Retirement Contribution</td><td>{{ $money($totals['retirement_half'] ?? 0) }}</td></tr>
            <tr><td>Gross Billing</td><td>{{ $money($totals['gross'] ?? 0) }}</td></tr>
            <tr><td>Penalties</td><td>{{ $money($totals['penalty_amount'] ?? 0) }}</td></tr>
            <tr><td>Net Payable</td><td>{{ $money($totals['net_payable'] ?? 0) }}</td></tr>
        </table>
        <p class="muted">Simple Style Billing excludes EWT. Company Events remain under the existing Contract-Based/Event Billing process.</p>
    </section>
@endforeach
</body>
</html>
