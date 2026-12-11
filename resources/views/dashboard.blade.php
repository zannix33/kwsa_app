@extends('layout.master')

@push('plugin-styles')
@endpush

@section('content')
<div class="row">
    <div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 grid-margin stretch-card">
        <div class="card w-100">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="card-title mb-0">LESP Expiry Monitoring</h4>
                    <a href="{{ route('dashboard.lesp-expiry') }}" class="small">View all</a>
                </div>
                <div class="d-flex mb-3">
                    <div class="bg-light rounded p-2 mr-2 flex-fill">
                        <div class="h4 mb-0">{{ $lesp_expiry_count }}</div>
                        <small class="text-muted">Within 2 months / expired</small>
                    </div>
                    <div class="bg-light rounded p-2 flex-fill">
                        <div class="h4 mb-0 text-danger">{{ $lesp_final_month_count }}</div>
                        <small class="text-muted">Final month / expired</small>
                    </div>
                </div>
                @forelse($lesp_expiry as $lesp)
                    @php
                        $daysLeft = now()->startOfDay()->diffInDays($lesp->lesp_expiry, false);
                        $isExpired = $lesp->lesp_expiry->lt(today());
                        $isFinalMonth = !$isExpired && $daysLeft <= 30;
                    @endphp
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <div class="pr-2">
                            <a href="{{ route('hr.employee.show', $lesp->id) }}" class="font-weight-bold">
                                {{ $lesp->firstname }} {{ $lesp->lastname }}
                            </a>
                            <div class="small text-muted">LESP {{ $lesp->lesp_num }} · {{ $lesp->lesp_expiry->format('M d, Y') }}</div>
                        </div>
                        <div class="text-right">
                            @if($isExpired)
                                <span class="badge badge-danger">Expired</span>
                                <div class="small text-danger">{{ abs($daysLeft) }} days ago</div>
                            @elseif($isFinalMonth)
                                <span class="badge badge-danger">Final month</span>
                                <div class="small text-danger">{{ $daysLeft }} days left</div>
                            @else
                                <span class="badge badge-warning">Expiring soon</span>
                                <div class="small text-muted">{{ $daysLeft }} days left</div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No LESP licenses expiring within the next two months.</p>
                @endforelse
                @if($lesp_expiry_count > 5)
                    <div class="pt-2 text-center"><a href="{{ route('dashboard.lesp-expiry') }}" class="small">View all {{ $lesp_expiry_count }} records</a></div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 grid-margin stretch-card">
        <div class="card w-100">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="card-title mb-0">Upcoming Birthdays</h4>
                    <a href="{{ route('dashboard.birthdays') }}" class="small">View all</a>
                </div>
                <div class="bg-light rounded p-2 mb-2">
                    <div class="h4 mb-0">{{ $birthday_count }}</div>
                    <small class="text-muted">Birthdays in the next 30 days</small>
                </div>
                @forelse($upcoming_birthdays as $employee)
                    @php
                        $assignment = $employee->branches->pluck('name')->filter()->implode(', ');
                        if (!$assignment) $assignment = $employee->areas->pluck('name')->filter()->implode(', ');
                        if (!$assignment && $employee->area) $assignment = $employee->area->name;
                    @endphp
                    <div class="border-bottom py-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="{{ route('hr.employee.show', $employee->id) }}" class="font-weight-bold">
                                {{ $employee->firstname }} {{ $employee->lastname }}
                            </a>
                            <span class="badge badge-info">{{ $employee->next_birthday->format('M d') }}</span>
                        </div>
                        <div class="small text-muted">
                            Turning {{ $employee->age_turning }} · In {{ $employee->days_until_birthday }} days
                            @if($assignment) · {{ $assignment }} @endif
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No employee birthdays in the next 30 days.</p>
                @endforelse
                @if($birthday_count > 5)
                    <div class="pt-2 text-center"><a href="{{ route('dashboard.birthdays') }}" class="small">View all {{ $birthday_count }} birthdays</a></div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 grid-margin stretch-card">
        <div class="card w-100">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="card-title mb-0">Retirement Monitoring</h4>
                    <a href="{{ route('dashboard.retirement') }}" class="small">View all</a>
                </div>
                <div class="bg-light rounded p-2 mb-2">
                    <div class="h4 mb-0 text-warning">{{ $retirement_count }}</div>
                    <small class="text-muted">Active employees aged 59 and above</small>
                </div>
                @forelse($retirement_employees as $employee)
                    @php
                        $assignment = $employee->branches->pluck('name')->filter()->implode(', ');
                        if (!$assignment) $assignment = $employee->areas->pluck('name')->filter()->implode(', ');
                        if (!$assignment && $employee->area) $assignment = $employee->area->name;
                    @endphp
                    <div class="border-bottom py-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="{{ route('hr.employee.show', $employee->id) }}" class="font-weight-bold">
                                {{ $employee->firstname }} {{ $employee->lastname }}
                            </a>
                            @if($employee->current_age >= 60)
                                <span class="badge badge-danger">{{ $employee->current_age }} years</span>
                            @else
                                <span class="badge badge-warning">{{ $employee->current_age }} years</span>
                            @endif
                        </div>
                        <div class="small text-muted">
                            60th birthday: {{ $employee->sixtieth_birthday->format('M d, Y') }}
                            @if($assignment) · {{ $assignment }} @endif
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No active employees aged 59 or above.</p>
                @endforelse
                @if($retirement_count > 5)
                    <div class="pt-2 text-center"><a href="{{ route('dashboard.retirement') }}" class="small">View all {{ $retirement_count }} employees</a></div>
                @endif
            </div>
        </div>
    </div>
    @php
        $medicalLabels = [
            'physical' => 'Physical Examination',
            'neuro_psychological' => 'Neuro-Psychological Test',
            'drug' => 'Drug Testing',
        ];
    @endphp
    @foreach($medicalLabels as $type => $label)
        @php($widget = $medicalWidgets[$type])
        <div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 grid-margin stretch-card">
            <div class="card w-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="card-title mb-0">{{ $label }}</h4>
                        <a href="{{ route('dashboard.medical', $type) }}" class="small">View all</a>
                    </div>
                    <div class="d-flex mb-2">
                        <div class="bg-light rounded p-2 mr-2 flex-fill"><div class="h4 mb-0 text-warning">{{ $widget['count'] }}</div><small class="text-muted">Due soon</small></div>
                        <div class="bg-light rounded p-2 mr-2 flex-fill"><div class="h4 mb-0 text-danger">{{ $widget['overdue'] }}</div><small class="text-muted">Overdue</small></div>
                        <div class="bg-light rounded p-2 flex-fill"><div class="h4 mb-0">{{ $widget['incomplete'] }}</div><small class="text-muted">Incomplete</small></div>
                    </div>
                    @forelse($widget['employees'] as $medicalEmployee)
                        <div class="border-bottom py-2 d-flex justify-content-between align-items-center">
                            <div class="pr-2">
                                <a href="{{ route('hr.employee.show', $medicalEmployee->id) }}" class="font-weight-bold">{{ $medicalEmployee->firstname }} {{ $medicalEmployee->lastname }}</a>
                                <div class="small text-muted">
                                    @if($medicalEmployee->medical_record && $medicalEmployee->medical_record->next_due_at)
                                        Due {{ $medicalEmployee->medical_record->next_due_at->format('M d, Y') }}
                                    @else No completed record @endif
                                </div>
                            </div>
                            @if($medicalEmployee->medical_status === 'incomplete') <span class="badge badge-secondary">Incomplete</span>
                            @elseif($medicalEmployee->medical_status === 'overdue') <span class="badge badge-danger">Overdue</span>
                            @elseif($medicalEmployee->medical_status === 'red') <span class="badge badge-danger">≤30 days</span>
                            @elseif($medicalEmployee->medical_status === 'orange') <span class="badge badge-warning">≤60 days</span>
                            @else <span class="badge badge-success">Current</span> @endif
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No active employees to monitor.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endforeach

</div>
@endsection

@push('plugin-scripts')
  {!! Html::script('/assets/plugins/chartjs/chart.min.js') !!}
  {!! Html::script('/assets/plugins/jquery-sparkline/jquery.sparkline.min.js') !!}
@endpush

@push('custom-scripts')
  {!! Html::script('/assets/js/dashboard.js') !!}
@endpush
