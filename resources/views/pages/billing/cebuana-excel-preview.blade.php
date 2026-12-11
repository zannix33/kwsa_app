<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Cebuana Billing worksheet — {{ $period['name'] ?? 'Payroll period' }}</title>
<style>
*{box-sizing:border-box}body{font-family:Arial,Helvetica,sans-serif;color:#111;margin:12px;font-size:10px;background:#f4f6f8}.no-print{margin-bottom:12px}.no-print button{padding:8px 14px;cursor:pointer}
.sheet{width:100%;margin:0 auto 24px;page-break-after:always;break-after:page;background:#fff;padding:12px;overflow:hidden}.sheet:last-child{page-break-after:auto;break-after:auto}.sheet-title{font-size:17px;font-weight:700;text-align:center;padding:7px;border:1px solid #111;background:#fff}
.info{width:100%;max-width:1100px;border-collapse:collapse;table-layout:fixed;margin:0 auto 10px}.info td{border:1px solid #888;padding:4px 6px;height:23px;vertical-align:middle}.info .label{font-weight:700;background:#f1f1f1}.info .section{font-weight:700;text-align:center;background:#e8edf3}.info .value{font-weight:600}
.sheet-scroll{width:100%;overflow-x:auto;border:1px solid #9aa3ad;background:#fff}.billing{width:2860px;min-width:2860px;border-collapse:collapse;table-layout:fixed;font-size:9px}.billing th,.billing td{border:1px solid #555;padding:4px 3px;vertical-align:middle;overflow-wrap:anywhere;line-height:1.15}.billing th{text-align:center;font-weight:700;background:#e8edf3}.billing td{text-align:right;height:25px;white-space:nowrap}.billing td.left{text-align:left;white-space:normal}.billing .subhead th{background:#f4f6f8;font-weight:600}.billing .rate-row td{background:#fafafa;font-weight:600;height:28px}.billing .branch-heading td{background:#f1f1f1;font-weight:700;text-align:left}.billing .area-total td{background:#dce5ef;font-weight:700;border-top:2px solid #222}.billing .accounting-head,.billing .agency-head{background:#dce5ef}.billing .spacer{background:#fff;border-left:0;border-right:0}.summary{width:420px;margin:10px 0 0 auto;border-collapse:collapse}.summary td{border:1px solid #777;padding:5px 8px}.summary td:last-child{text-align:right;font-weight:700}.note{font-size:9px;margin-top:8px}
@media print{body{margin:0;background:#fff}.no-print{display:none}.sheet{padding:0;margin:0;overflow:visible;page-break-after:always;break-after:page}.sheet-scroll{overflow:visible;border:0}.billing{width:100%;min-width:0;table-layout:fixed;font-size:5.7px}.billing th,.billing td{padding:2px 1px;line-height:1.02;white-space:normal}.info{font-size:8px}.info td{padding:2px 3px;height:18px}.summary{font-size:8px}@page{size:A3 landscape;margin:5mm}}
</style>
</head>
<body>
@if(!empty($isHistoricalSnapshot))
<div class="no-print" style="padding:10px 14px;margin-bottom:12px;background:#eef5ff;border:1px solid #9bbce8;border-radius:4px">
    <strong>Historical billing snapshot</strong> — {{ $historicalBilling->invoice_number ?: 'Draft #'.$historicalBilling->id }}.
    This preview uses the saved calculation values from billing generation and does not read current client settings or PayRates.
</div>
@endif
<div class="no-print" style="display:flex;gap:10px;margin-bottom:12px">
    @if(!($isExcelExport ?? false))
        <a href="{{ !empty($isHistoricalSnapshot) ? route('billing.historical-excel-export', $historicalBilling) : route('billing.excel-export', array_merge(['period' => $period->id], request()->query())) }}"
           style="display:inline-block;padding:9px 16px;background:#1769aa;color:#fff;text-decoration:none;border-radius:4px;font-weight:700">
            Export as Excel
        </a>
    @endif
</div>
@if(!empty($data['unassigned_personnel']))
<p class="note"><strong>Excluded — branchless DTRs without a company:</strong>
@foreach($data['unassigned_personnel'] as $person){{ $person['area_name'] }} / {{ $person['guard_name'] ?? ('User #'.$person['user_id']) }}@if(!$loop->last); @endif @endforeach</p>
@endif
@if(!empty($data['unassigned_branches']))
<p class="note"><strong>Excluded — branches without an assigned company:</strong>
@foreach($data['unassigned_branches'] as $b){{ $b['area_name'] }} / {{ $b['branch_name'] }}@if(!$loop->last); @endif @endforeach</p>
@endif

@foreach($areas as $area)
    @php
        $firstBranch = $area['branches'][0] ?? [];
        $firstEvent = $area['events'][0] ?? [];
        $areaCompany = $companies->get($firstBranch['company_id'] ?? ($firstEvent['company_id'] ?? null));
        $guardsForHeader = collect($area['branches'] ?? [])->flatMap(fn($branch) => $branch['guards'] ?? []);
        $dailyRate = (float)($guardsForHeader->first()['billing_daily_rate'] ?? 0);
        $monthlyRate = (float)($guardsForHeader->first()['contract_cost']['contract_cost_excluding_retirement'] ?? 0);
        $govAmount = (float)($guardsForHeader->first()['contract_cost']['retirement_contribution'] ?? 0);
        $adminHeader = $monthlyRate * .20;
        $monthlyAfterAdmin = $monthlyRate + $govAmount + $adminHeader;
        $areaSum = $area['billing_totals'] ?? [];
        $money = fn($value) => number_format((float)$value, 2);
        $hours = fn($value) => number_format((float)$value, 2);
    @endphp
    <section class="sheet">
        <div class="sheet-title">KINGWIZARD SECURITY AGENCY</div>
        <table class="info">
            <colgroup>
                <col style="width:15.3%">
                <col style="width:16.3%">
                <col style="width:25.3%">
                <col style="width:25.6%">
                <col style="width:17.5%">
            </colgroup>
            <tr>
                <td class="label">Company:</td>
                <td class="value">{{ $areaCompany->name ?? ($firstBranch['company_name'] ?? ($firstEvent['company_name'] ?? '')) }}</td>
                <td colspan="3"></td>
            </tr>
            <tr>
                <td class="label">NON VAT Registration Number:</td>
                <td class="value">{{ $areaCompany->vat_registration_number ?? '' }}</td>
                <td class="section" colspan="2">PER CONTRACT:</td>
                <td></td>
            </tr>
            <tr>
                <td class="label">Statement of Account Number:</td>
                <td class="value">{{ $areaCompany->account_number ?? '' }}</td>
                <td class="label">Daily Minimum Wage</td>
                <td class="value">{{ $money($dailyRate) }}</td>
                <td></td>
            </tr>
            <tr>
                <td class="label">Period Covered:</td>
                <td class="value">{{ date('F d', strtotime($period['date_from'])) }} - {{ date('d, Y', strtotime($period['date_to'])) }}</td>
                <td class="label">Monthly Rate for Guard</td>
                <td class="value">{{ $money($monthlyRate) }}</td>
                <td></td>
            </tr>
            <tr>
                <td class="label">Area:</td>
                <td class="value">{{ $area['area_name'] }}</td>
                <td class="label">Retirement fund</td>
                <td class="value">{{ $money($govAmount) }}</td>
                <td></td>
            </tr>
            <tr>
                <td class="label">Particulars:</td>
                <td class="value">REG/OT</td>
                <td class="label">Admin Fee</td>
                <td class="value">{{ $money($adminHeader) }}</td>
                <td></td>
            </tr>
            <tr>
                <td colspan="2"></td>
                <td class="label">Monthly Rate after Admin Fee</td>
                <td class="value">{{ $money($monthlyAfterAdmin) }}</td>
                <td>(non VAT)</td>
            </tr>
        </table>

        <div class="sheet-scroll"><table class="billing">
<colgroup><col style="width:150px"><col style="width:120px"><col style="width:45px"><col style="width:90px"><col style="width:48px"><col style="width:90px"><col style="width:55px"><col style="width:90px"><col style="width:55px"><col style="width:90px"><col style="width:48px"><col style="width:90px"><col style="width:48px"><col style="width:90px"><col style="width:48px"><col style="width:90px"><col style="width:48px"><col style="width:90px"><col style="width:48px"><col style="width:90px"><col style="width:75px"><col style="width:90px"><col style="width:65px"><col style="width:80px"><col style="width:90px"><col style="width:65px"><col style="width:70px"><col style="width:85px"><col style="width:30px"><col style="width:12px"><col style="width:90px"><col style="width:90px"><col style="width:90px"><col style="width:90px"><col style="width:90px"><col style="width:12px"><col style="width:90px"><col style="width:90px"><col style="width:90px"><col style="width:90px"><col style="width:90px"><col style="width:90px"><col style="width:12px"></colgroup>
            <thead>
<tr>
<th rowspan="3">Branch Name</th><th rowspan="3">GUARD NAME</th><th rowspan="3"># guards</th><th rowspan="2">Rate</th><th colspan="2">Additional Posts</th><th colspan="2">REG. O.T</th><th colspan="2">Sun Spcl OT</th><th colspan="2">Legal or Reg Holiday OT</th><th colspan="6">Night Shift Differential — 10%</th><th colspan="2">LESS: Absences/Late</th><th rowspan="3">GRAND TOTAL<br>(before Admin Fee and VAT)</th><th rowspan="3">ADMIN FEE</th><th rowspan="3">EWT</th><th rowspan="3">5% Agency Fee Deduction</th><th rowspan="3">Add: Amt to Gov't in Favor to Guard</th><th rowspan="3">GRAND TOTAL<br>(after Admin Fee and VAT)</th><th colspan="2">Less: Penalty Charges</th><th rowspan="3">NET PAYABLE AMOUNT</th><th rowspan="3" class="spacer"></th><th colspan="5" class="agency-head">SECURITY AGENCY USE</th><th rowspan="3" class="spacer"></th><th colspan="6" class="accounting-head">ACCOUNTING USE</th><th rowspan="3" class="spacer"></th>
</tr>
<tr class="subhead">
<th># Days</th><th>Rate/day</th><th>Hours</th><th>Rate × 125%</th><th>Hours</th><th>Rate × 169%</th><th>Hours</th><th>Rate × 260%</th><th>Hours</th><th>Regular ND × 10%</th><th>Hours</th><th>Special ND × 10%</th><th>Hours</th><th>Holiday ND × 10%</th><th>Hours</th><th>Rate/hour</th><th># hours</th><th>Amount/hour</th><th>Salaries</th><th>Agency Fee</th><th>VAT</th><th>EWT</th><th>Billing Amount</th><th>60091</th><th>60095</th><th>60092</th><th>20202</th><th>A/P Vendor</th><th>Cost Center</th>
</tr>
<tr class="rate-row">
<td>{{ $money($monthlyRate / 2) }}</td><td></td><td>{{ $money($monthlyRate * 12 / 365) }}</td><td></td><td>{{ $money($dailyRate / 8 * 1.25) }}</td><td></td><td>{{ $money($dailyRate / 8 * 1.69) }}</td><td></td><td>{{ $money($dailyRate / 8 * 2.60) }}</td><td></td><td>{{ $money($dailyRate / 8 * 1.25 * .10) }}</td><td></td><td>{{ $money($dailyRate / 8 * 1.69 * .10) }}</td><td></td><td>{{ $money($dailyRate / 8 * 2.60 * .10) }}</td><td></td><td>{{ $money($monthlyAfterAdmin * 12 / 365 / 8) }}</td><td> </td><td>200.00</td>
<td></td><td></td><td></td><td></td><td></td><td></td>
<td></td><td></td><td></td><td></td><td></td>
</tr>
</thead>
            <tbody>
            @foreach($area['branches'] as $branch)
                @php
                    $guards = $branch['guards'];
                @endphp
                @if(!empty($branch['is_individual_posts']) && $loop->first === false && !empty($branch['guards']))
                    <tr class="personnel-separator"><td colspan="43" style="border-top:2px solid #222;padding:0;height:0;line-height:0"></td></tr>
                @endif
                @foreach($guards as $guard)
                    @php
                        $v = $guard['billing'];
                        $daily = (float)$guard['billing_daily_rate'];
                        $additionalDays = (float)($v['additional_post_days'] ?? 0);
                        $deductionHours = (float)($guard['late_hours'] ?? 0) + (float)($guard['undertime_hours'] ?? 0);
                        $penaltyHours = (float)($v['penalty_hours'] ?? 0);
                        $penaltyRate = 200.00;
                        $accountingBase = (float)$v['half_month_rate'] + (float)($v['additional_post_amount'] ?? 0) - (float)$v['deductions'] - (float)($v['penalty_amount'] ?? 0) + (float)$v['retirement_half'];
                        $accountingOt = (float)$v['regular_ot'] + (float)$v['special_ot'] + (float)$v['holiday_ot'] + (float)$v['regular_nd'] + (float)$v['special_nd'] + (float)$v['holiday_nd'];
                    @endphp
                    <tr>
                        <td class="left">{{ $loop->first ? ($branch['is_individual_posts'] ?? false ? 'INDIVIDUAL POSTS' : $branch['branch_name']) : '' }}</td><td class="left">{{ $guard['guard_name'] }}</td><td>{{ (float)($v['guard_count'] ?? 1) > 0 ? number_format((float)$v['guard_count'],0) : '' }}</td>
                        <td>{{ $money($v['half_month_rate']) }}</td><td>{{ $hours($additionalDays) }}</td><td>{{ $money($v['additional_post_amount'] ?? 0) }}</td>
                        <td>{{ $hours($guard['regular_ot_hours']) }}</td><td>{{ $money($v['regular_ot']) }}</td><td>{{ $hours($guard['sunday_special_ot_hours']) }}</td><td>{{ $money($v['special_ot']) }}</td><td>{{ $hours($guard['regular_holiday_ot_hours']) }}</td><td>{{ $money($v['holiday_ot']) }}</td>
                        <td>{{ $hours($guard['regular_nd_hours']) }}</td><td>{{ $money($v['regular_nd']) }}</td><td>{{ $hours($guard['sunday_special_nd_hours']) }}</td><td>{{ $money($v['special_nd']) }}</td><td>{{ $hours($guard['legal_holiday_nd_hours']) }}</td><td>{{ $money($v['holiday_nd']) }}</td>
                        <td>{{ $hours($deductionHours) }}</td><td>{{ $money($v['deductions']) }}</td><td>{{ $money($v['before_fee']) }}<small class="text-muted d-block">Special holiday premium: {{ $money($v['special_holiday_premium'] ?? 0) }}</small></td><td>{{ $money($v['agency_fee']) }}</td><td>{{ $money($v['ewt']) }}</td><td>{{ $money($v['cebuana_agency_fee_deduction'] ?? 0) }}</td><td>{{ $money($v['retirement_half']) }}</td><td>{{ $money($v['gross']) }}</td><td>{{ $hours($penaltyHours) }}</td><td>{{ $money($penaltyRate) }}</td><td>{{ $money($v['net_payable']) }}</td><td class="spacer"></td>
                        <td>{{ $money((float)$v['before_fee'] - (float)($v['cebuana_agency_fee_deduction'] ?? 0) + (float)($v['retirement_half'] ?? 0)) }}</td><td>{{ $money($v['agency_fee']) }}</td><td>{{ $money($v['vat'] ?? 0) }}</td><td>{{ $money(-1 * (float)$v['ewt']) }}</td><td>{{ $money((float)$v['before_fee'] - (float)($v['cebuana_agency_fee_deduction'] ?? 0) + (float)($v['retirement_half'] ?? 0) + (float)$v['agency_fee'] + (float)($v['vat'] ?? 0) - (float)$v['ewt']) }}</td><td class="spacer"></td>
                        <td>{{ $money($accountingBase - (float)($v['cebuana_agency_fee_deduction'] ?? 0)) }}</td><td>{{ $money($accountingOt) }}</td><td>{{ $money((float)$v['agency_fee'] + (float)($v['vat'] ?? 0)) }}</td><td>{{ $money(-1 * (float)$v['ewt']) }}</td><td></td><td></td><td class="spacer"></td>
                    </tr>
                @endforeach

            @endforeach
            @if(!empty($area['events']))
                <tr class="branch-heading"><td colspan="43">COMPANY EVENTS — SEPARATE BILLING CATEGORY</td></tr>
                @foreach($area['events'] as $event)
                    @foreach(($event['guards'] ?? []) as $eventGuard)
                        @php $eventBilling = $eventGuard['billing'] ?? []; @endphp
                        <tr>
                            <td class="left">EVENT: {{ $event['event_name'] ?? 'Company Event' }}</td>
                            <td class="left">{{ $eventGuard['guard_name'] ?? '' }}</td>
                            <td></td><td></td>
                            <td>{{ $hours($eventBilling['attended_days'] ?? $eventGuard['attended_days'] ?? 0) }}</td>
                            <td>{{ $money($eventBilling['additional_post_amount'] ?? 0) }}</td>
                            @for($eventCol = 0; $eventCol < 14; $eventCol++)<td></td>@endfor
                            <td>{{ $money($eventBilling['before_fee'] ?? 0) }}</td><td>{{ $money($eventBilling['agency_fee'] ?? 0) }}</td><td>{{ $money($eventBilling['vat'] ?? 0) }}</td><td>{{ $money(-1 * (float)($eventBilling['ewt'] ?? 0)) }}</td><td></td><td>{{ $money($eventBilling['before_fee'] ?? 0) + (float)($eventBilling['agency_fee'] ?? 0) + (float)($eventBilling['vat'] ?? 0) - (float)($eventBilling['ewt'] ?? 0) }}</td><td>{{ $hours($eventBilling['penalty_hours'] ?? 0) }}</td><td>{{ $money(200) }}</td><td>{{ $money($eventBilling['net_payable'] ?? 0) }}</td><td class="spacer"></td>
                            @for($eventCol = 0; $eventCol < 5; $eventCol++)<td></td>@endfor<td class="spacer"></td>@for($eventCol = 0; $eventCol < 6; $eventCol++)<td></td>@endfor<td class="spacer"></td>
                        </tr>
                    @endforeach
                @endforeach
            @endif
            <tr class="area-total">
                <td class="left">AREA {{ $area['area_name'] }} TOTAL — ALL BRANCHES</td><td></td><td>{{ number_format((float)$areaSum['guard_count'],0) }}</td><td>{{ $money($areaSum['half_month_rate']) }}</td><td></td><td></td>
                <td></td><td>{{ $money($areaSum['regular_ot']) }}</td><td></td><td>{{ $money($areaSum['special_ot']) }}</td><td></td><td>{{ $money($areaSum['holiday_ot']) }}</td>
                <td></td><td>{{ $money($areaSum['regular_nd']) }}</td><td></td><td>{{ $money($areaSum['special_nd']) }}</td><td></td><td>{{ $money($areaSum['holiday_nd']) }}</td>
                <td>{{ $hours($areaSum['deduction_hours']) }}</td><td>{{ $money($areaSum['deductions']) }}</td><td>{{ $money($areaSum['before_fee']) }}</td><td>{{ $money($areaSum['agency_fee']) }}</td><td>{{ $money($areaSum['ewt']) }}</td><td>{{ $money($areaSum['cebuana_agency_fee_deduction'] ?? 0) }}</td><td>{{ $money($areaSum['retirement_half']) }}</td><td>{{ $money($areaSum['gross']) }}</td><td>{{ $hours($areaSum['penalty_hours'] ?? 0) }}</td><td>{{ $money(200) }}</td><td>{{ $money($areaSum['net_payable']) }}</td><td class="spacer"></td>
                <td>{{ $money($areaSum['before_fee'] - ($areaSum['cebuana_agency_fee_deduction'] ?? 0) + $areaSum['retirement_half']) }}</td><td>{{ $money($areaSum['agency_fee']) }}</td><td>{{ $money($areaSum['vat'] ?? 0) }}</td><td>{{ $money(-1 * $areaSum['ewt']) }}</td><td>{{ $money($areaSum['before_fee'] - ($areaSum['cebuana_agency_fee_deduction'] ?? 0) + $areaSum['retirement_half'] + $areaSum['agency_fee'] + ($areaSum['vat'] ?? 0) - $areaSum['ewt']) }}</td><td class="spacer"></td>
                <td>{{ $money($areaSum['half_month_rate'] + $areaSum['additional_post_amount'] - $areaSum['deductions'] - $areaSum['penalty_amount'] + $areaSum['retirement_half'] - ($areaSum['cebuana_agency_fee_deduction'] ?? 0)) }}</td><td>{{ $money($areaSum['regular_ot'] + $areaSum['special_ot'] + $areaSum['holiday_ot'] + $areaSum['regular_nd'] + $areaSum['special_nd'] + $areaSum['holiday_nd']) }}</td><td>{{ $money($areaSum['agency_fee'] + ($areaSum['vat'] ?? 0)) }}</td><td>{{ $money(-1 * $areaSum['ewt']) }}</td><td></td><td></td><td class="spacer"></td>
            </tr>
            </tbody>
        </table></div>
        <table class="summary">
            <tr><td>GROSS</td><td>{{ $money($areaSum['gross']) }}</td></tr>
            <tr><td>EWT</td><td>{{ $money($areaSum['ewt']) }}</td></tr>
            <tr><td>NET PAYABLE</td><td>{{ $money($areaSum['net_payable']) }}</td></tr>
        </table>
        <p class="note">Branches and individual posts in this area are listed continuously on this worksheet. Group names appear only on the first guard row, with one overall area total at the end.</p>
    </section>
@endforeach
</body>
</html>
