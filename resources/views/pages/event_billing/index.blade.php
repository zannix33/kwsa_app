@extends('layout.master')
@section('content')
<div class="content-wrapper">
  <div class="page-header"><h3 class="page-title">Event Billing</h3></div>
  <div class="card"><div class="card-body">
    <p class="text-muted">Separate billing statements for Company Events marked <strong>Paid on the day</strong>. Regular branch billing is not included here.</p>
    <div class="table-responsive"><table class="table table-bordered table-striped">
      <thead><tr><th>Payroll Period</th><th>Date From</th><th>Date To</th><th>Action</th></tr></thead>
      <tbody>
      @forelse($periods as $period)
        <tr><td>{{ $period->name }}</td><td>{{ \Carbon\Carbon::parse($period->date_from)->format('M d, Y') }}</td><td>{{ \Carbon\Carbon::parse($period->date_to)->format('M d, Y') }}</td><td><a class="btn btn-sm btn-primary" href="{{ route('event-billing.preview', $period) }}">Preview Event Billing</a></td></tr>
      @empty<tr><td colspan="4" class="text-center">No payroll periods found.</td></tr>@endforelse
      </tbody>
    </table></div>
  </div></div>
</div>
@endsection
