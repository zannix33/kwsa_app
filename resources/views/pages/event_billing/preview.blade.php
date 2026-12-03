@extends('layout.master')
@section('content')
<div class="content-wrapper">
  <div class="page-header d-flex justify-content-between align-items-center"><h3 class="page-title">Event Billing Preview</h3><div><a href="{{ route('event-billing.index') }}" class="btn btn-light">Back</a> <a href="{{ route('event-billing.export', $period) }}" class="btn btn-success">Export Excel</a></div></div>
  <div class="card"><div class="card-body">
    <div class="text-center mb-1"><h4 class="font-weight-bold mb-0">KINGWIZARD SECURITY AGENCY</h4><div>2nd Flr. Cebuana Bldg. Metropolitan Ave. cor. Don Chino Roces, Makati City</div><h5 class="font-weight-bold mt-2">STATEMENT OF SECURITY SERVICES</h5></div>
    <p><strong>Period covered:</strong> {{ $period_covered ?: 'No event dates' }}</p>
    @foreach($events as $event)
      <div class="mt-4 mb-2">
        <div><strong>Client:</strong> {{ $event['company_name'] }}</div>
        <div><strong>Location:</strong> {{ $event['location'] }}</div>
        <div><strong>Event:</strong> {{ $event['event_name'] }}</div>
        <div class="table-responsive mt-2"><table class="table table-bordered">
          <thead class="thead-light"><tr><th>Date</th><th class="text-center">No. of Security Personnel</th><th class="text-right">Rate / Day</th><th class="text-right">Total Amount</th></tr></thead>
          <tbody>
          @foreach($event['days'] as $day)
            <tr><td>{{ \Carbon\Carbon::parse($day['date'])->format('d-M-y') }}</td><td class="text-center">{{ $day['personnel_count'] }}</td><td class="text-right">₱{{ number_format($day['billing_rate'],2) }}</td><td class="text-right">₱{{ number_format($day['total_amount'],2) }}</td></tr>
          @endforeach
          <tr class="font-weight-bold"><td>TOTAL</td><td class="text-center">{{ $event['total_personnel_days'] }}</td><td></td><td class="text-right">₱{{ number_format($event['gross'],2) }}</td></tr>
          <tr><td colspan="3" class="text-right">EWT (2%)</td><td class="text-right">₱{{ number_format($event['ewt'],2) }}</td></tr>
          <tr class="font-weight-bold"><td colspan="3" class="text-right">NET PAY</td><td class="text-right">₱{{ number_format($event['net_pay'],2) }}</td></tr>
          </tbody>
        </table></div>
      </div>
    @endforeach
    <div class="row justify-content-end"><div class="col-md-4"><table class="table table-sm"><tr><th>GROSS</th><td class="text-right">₱{{ number_format($gross,2) }}</td></tr><tr><th>EWT</th><td class="text-right">₱{{ number_format($ewt,2) }}</td></tr><tr><th>NET PAY</th><td class="text-right font-weight-bold">₱{{ number_format($net_pay,2) }}</td></tr></table></div></div>
  </div></div>
</div>
@endsection
