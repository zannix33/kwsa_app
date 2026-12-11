@extends('layout.master')

@section('content')
<div class="row">
    <div class="col-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="card-title mb-0">Upcoming Birthdays — Next 30 Days</h4>
                    <a href="{{ route('home') }}" class="btn btn-light btn-sm">Back to Dashboard</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Employee</th><th>Employee No.</th><th>Birthday</th><th>Turning</th><th>Days Left</th><th>Position</th><th>Branch / Area</th></tr></thead>
                        <tbody>
                        @forelse($birthdays as $employee)
                            @php
                                $assignment = $employee->branches->pluck('name')->filter()->implode(', ');
                                if (!$assignment) $assignment = $employee->areas->pluck('name')->filter()->implode(', ');
                                if (!$assignment && $employee->area) $assignment = $employee->area->name;
                            @endphp
                            <tr>
                                <td><a href="{{ route('hr.employee.show', $employee->id) }}">{{ $employee->full_name }}</a></td>
                                <td>{{ $employee->employee_no ?: '—' }}</td>
                                <td>{{ $employee->next_birthday->format('M d, Y') }}</td>
                                <td>{{ $employee->age_turning }}</td>
                                <td>{{ $employee->days_until_birthday }}</td>
                                <td>{{ optional($employee->position)->name ?: '—' }}</td>
                                <td>{{ $assignment ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No upcoming birthdays in the next 30 days.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
