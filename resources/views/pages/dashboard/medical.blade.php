@extends('layout.master')

@section('content')
<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="card-title mb-0">{{ $medical_title }} — Monitoring</h4>
            <a href="{{ route('home') }}" class="btn btn-light btn-sm">Back to Dashboard</a>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead><tr><th>Employee</th><th>Employee No.</th><th>Last Completion</th><th>Next Due</th><th>Status</th><th>Days</th></tr></thead>
                <tbody>
                @forelse($medical_employees as $employee)
                    @php($record = $employee->medical_record)
                    <tr>
                        <td><a href="{{ route('hr.employee.show', $employee->id) }}">{{ $employee->firstname }} {{ $employee->lastname }}</a></td>
                        <td>{{ $employee->employee_no }}</td>
                        <td>{{ $record && $record->completed_at ? $record->completed_at->format('M d, Y') : '—' }}</td>
                        <td>{{ $record && $record->next_due_at ? $record->next_due_at->format('M d, Y') : '—' }}</td>
                        <td>
                            @if($employee->medical_status === 'incomplete') <span class="badge badge-secondary">Incomplete</span>
                            @elseif($employee->medical_status === 'overdue') <span class="badge badge-danger">Overdue</span>
                            @elseif($employee->medical_status === 'red') <span class="badge badge-danger">Due within 30 days</span>
                            @elseif($employee->medical_status === 'orange') <span class="badge badge-warning">Due within 60 days</span>
                            @else <span class="badge badge-success">Up to date</span> @endif
                        </td>
                        <td>@if($employee->medical_days_left !== null) @if($employee->medical_days_left < 0) {{ abs($employee->medical_days_left) }} days overdue @else {{ $employee->medical_days_left }} days @endif @else — @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">No active employees found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
