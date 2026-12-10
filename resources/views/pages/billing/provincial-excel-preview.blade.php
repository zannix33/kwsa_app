@extends('layout.master')

@section('content')
@php
    $categories = [
        'branch' => 'Branch Guards',
        'Area Supervisor' => 'Area Supervisors',
        'Security Officer' => 'Security Officers',
        'Roving Guard' => 'Roving Guards',
    ];
    $money = fn ($value) => number_format((float) $value, 2);
@endphp

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="mb-1">Provincial Billing Preview</h3>
            <p class="text-muted mb-0">Separate personnel worksheets with one shared billing calculation and summary.</p>
        </div>
        <a class="btn btn-success"
           href="{{ route('billing.excel-export', ['period' => $period->id, 'area_id' => request('area_id'), 'company_id' => request('company_id')]) }}">
            <i class="fa fa-file-excel"></i> Export Provincial Workbook
        </a>
    </div>

    @foreach($areas as $areaIndex => $area)
        @php
            $flatRows = [];
            foreach (($area['branches'] ?? []) as $branch) {
                foreach (($branch['guards'] ?? []) as $guard) {
                    $flatRows[] = ['branch' => $branch, 'guard' => $guard];
                }
            }
            $areaTotal = $area['billing_totals'] ?? [];
            $tabBase = 'prov-area-' . $areaIndex;
        @endphp

        <div class="card mb-4">
            <div class="card-header">
                <strong>{{ $area['area_name'] }}</strong>
                <span class="text-muted ml-2">{{ $area['company_name'] ?? '' }}</span>
                <span class="badge badge-info ml-2">Provincial</span>
            </div>
            <div class="card-body">
                <ul class="nav nav-tabs" role="tablist">
                    @foreach($categories as $category => $label)
                        <li class="nav-item">
                            <a class="nav-link {{ $loop->first ? 'active' : '' }}"
                               data-toggle="tab"
                               href="#{{ $tabBase }}-{{ $loop->index }}"
                               role="tab">{{ $label }}</a>
                        </li>
                    @endforeach
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#{{ $tabBase }}-summary" role="tab">Billing Summary</a>
                    </li>
                </ul>

                <div class="tab-content border border-top-0 p-3">
                    @foreach($categories as $category => $label)
                        @php
                            $categoryRows = collect($flatRows)->filter(function ($item) use ($category) {
                                $position = trim((string) ($item['guard']['position_name'] ?? ''));
                                return $category === 'branch'
                                    ? !in_array($position, ['Area Supervisor', 'Security Officer', 'Roving Guard'], true)
                                    : $position === $category;
                            })->values();
                        @endphp
                        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}"
                             id="{{ $tabBase }}-{{ $loop->index }}" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-striped">
                                    <thead class="thead-light">
                                    <tr>
                                        <th>Branch / Post</th><th>Personnel</th><th>Position</th><th>Days</th>
                                        <th>Daily Rate</th><th>Half-Month Rate</th><th>Additional Post</th>
                                        <th>Regular OT</th><th>Special OT</th><th>Holiday OT</th>
                                        <th>Regular ND</th><th>Special ND</th><th>Holiday ND</th>
                                        <th>Deductions</th><th>Before Fee</th><th>Agency Fee</th>
                                        <th>EWT</th><th>Retirement</th><th>Gross</th><th>Penalty</th><th>Net Payable</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($categoryRows as $item)
                                        @php
                                            $branch = $item['branch'];
                                            $guard = $item['guard'];
                                            $bill = $guard['billing'] ?? [];
                                        @endphp
                                        <tr>
                                            <td>{{ !empty($branch['is_individual_posts']) ? 'INDIVIDUAL POSTS' : ($branch['branch_name'] ?? '') }}</td>
                                            <td>{{ $guard['guard_name'] ?? '' }}</td>
                                            <td>{{ $guard['position_name'] ?? '' }}</td>
                                            <td class="text-right">{{ number_format((float)($guard['attended_days'] ?? 0), 2) }}</td>
                                            <td class="text-right">{{ $money($guard['billing_daily_rate'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['half_month_rate'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['additional_post_amount'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['regular_ot'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['special_ot'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['holiday_ot'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['regular_nd'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['special_nd'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['holiday_nd'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['deductions'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['before_fee'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['agency_fee'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['ewt'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['retirement_half'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['gross'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['penalty_amount'] ?? 0) }}</td>
                                            <td class="text-right">{{ $money($bill['net_payable'] ?? 0) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="21" class="text-center text-muted">No personnel in this category.</td></tr>
                                    @endforelse
                                    </tbody>
                                    <tfoot class="font-weight-bold">
                                    <tr>
                                        <td colspan="14">CATEGORY TOTAL ({{ $categoryRows->count() }} personnel)</td>
                                        <td class="text-right">{{ $money($categoryRows->sum(fn($item) => (float) data_get($item, 'guard.billing.before_fee', 0))) }}</td>
                                        <td class="text-right">{{ $money($categoryRows->sum(fn($item) => (float) data_get($item, 'guard.billing.agency_fee', 0))) }}</td>
                                        <td class="text-right">{{ $money($categoryRows->sum(fn($item) => (float) data_get($item, 'guard.billing.ewt', 0))) }}</td>
                                        <td class="text-right">{{ $money($categoryRows->sum(fn($item) => (float) data_get($item, 'guard.billing.retirement_half', 0))) }}</td>
                                        <td class="text-right">{{ $money($categoryRows->sum(fn($item) => (float) data_get($item, 'guard.billing.gross', 0))) }}</td>
                                        <td class="text-right">{{ $money($categoryRows->sum(fn($item) => (float) data_get($item, 'guard.billing.penalty_amount', 0))) }}</td>
                                        <td class="text-right">{{ $money($categoryRows->sum(fn($item) => (float) data_get($item, 'guard.billing.net_payable', 0))) }}</td>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    @endforeach

                    <div class="tab-pane fade" id="{{ $tabBase }}-summary" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="thead-light">
                                <tr><th>Billing Summary</th><th class="text-right">Amount</th></tr>
                                </thead>
                                <tbody>
                                <tr><th>Personnel Count</th><td class="text-right">{{ count($flatRows) }}</td></tr>
                                <tr><th>Before Agency Fee</th><td class="text-right">{{ $money($areaTotal['before_fee'] ?? 0) }}</td></tr>
                                <tr><th>Agency Fee</th><td class="text-right">{{ $money($areaTotal['agency_fee'] ?? 0) }}</td></tr>
                                <tr><th>Withholding Tax (EWT)</th><td class="text-right">{{ $money($areaTotal['ewt'] ?? 0) }}</td></tr>
                                <tr><th>Retirement Contribution</th><td class="text-right">{{ $money($areaTotal['retirement_half'] ?? 0) }}</td></tr>
                                <tr><th>Gross</th><td class="text-right">{{ $money($areaTotal['gross'] ?? 0) }}</td></tr>
                                <tr><th>Penalty</th><td class="text-right">{{ $money($areaTotal['penalty_amount'] ?? 0) }}</td></tr>
                                <tr class="table-primary"><th>NET PAYABLE</th><th class="text-right">{{ $money($areaTotal['net_payable'] ?? 0) }}</th></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
