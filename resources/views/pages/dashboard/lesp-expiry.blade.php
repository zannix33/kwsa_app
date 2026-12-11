@extends('layout.master')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>LESP Expiry Monitoring</h3>
        <a href="{{ route('home') }}" class="btn btn-light btn-sm">Back to Dashboard</a>
    </div>
    <div class="card"><div class="card-body">
        <div class="table-responsive"><table class="table table-hover">
            <thead><tr><th>Guard</th><th>Employee No.</th><th>LESP Number</th><th>Expiration Date</th><th>Remaining</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($lesp_expiry as $guard)
                @php
                    $daysLeft = now()->startOfDay()->diffInDays($guard->lesp_expiry, false);
                    $expired = $guard->lesp_expiry->lt(today());
                    $finalMonth = !$expired && $daysLeft <= 30;
                @endphp
                <tr>
                    <td><a href="{{ route('hr.employee.show', $guard->id) }}">{{ $guard->firstname }} {{ $guard->lastname }}</a></td>
                    <td>{{ $guard->employee_no }}</td><td>{{ $guard->lesp_num }}</td>
                    <td>{{ $guard->lesp_expiry->format('M d, Y') }}</td>
                    <td>{{ $expired ? abs($daysLeft).' days overdue' : $daysLeft.' days' }}</td>
                    <td>
                        @if($expired)<span class="badge badge-danger">Expired</span>
                        @elseif($finalMonth)<span class="badge badge-danger">Final month</span>
                        @else<span class="badge badge-warning">Expiring soon</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted">No LESP licenses expiring within the next two months.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div></div>
</div>
@endsection
