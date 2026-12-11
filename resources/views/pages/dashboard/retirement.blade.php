@extends('layout.master')

@section('content')
<div class="row">
    <div class="col-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="card-title mb-0">Retirement Monitoring — Age 59 and Above</h4>
                    <a href="{{ route('home') }}" class="btn btn-light btn-sm">Back to Dashboard</a>
                </div>
                <p class="text-muted small">Employees remain on this list while their employment status is Employed or Temporary. Resigned and Terminated employees are excluded.</p>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Employee</th><th>Employee No.</th><th>Age</th><th>Date of Birth</th><th>60th Birthday</th><th>Position</th><th>Employment Status</th><th>Branch / Area</th></tr></thead>
                        <tbody>
                        @forelse($retirement_employees as $employee)
                            @php
                                $assignment = $employee->branches->pluck('name')->filter()->implode(', ');
                                if (!$assignment) $assignment = $employee->areas->pluck('name')->filter()->implode(', ');
                                if (!$assignment && $employee->area) $assignment = $employee->area->name;
                            @endphp
                            <tr>
                                <td><a href="{{ route('hr.employee.show', $employee->id) }}">{{ $employee->full_name }}</a></td>
                                <td>{{ $employee->employee_no ?: '—' }}</td>
                                <td>
                                    @if($employee->current_age >= 60)
                                        <span class="badge badge-danger">{{ $employee->current_age }}</span>
                                    @else
                                        <span class="badge badge-warning">{{ $employee->current_age }}</span>
                                    @endif
                                </td>
                                <td>{{ optional($employee->birthdate)->format('M d, Y') }}</td>
                                <td>{{ $employee->sixtieth_birthday->format('M d, Y') }}</td>
                                <td>{{ optional($employee->position)->name ?: '—' }}</td>
                                <td>{{ $employee->employment_status }}</td>
                                <td>{{ $assignment ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">No active employees aged 59 or above.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
