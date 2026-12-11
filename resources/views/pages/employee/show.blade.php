@extends('layout.master')

@push('plugin-styles')
    <!-- {!! Html::style('/assets/plugins/plugin.css') !!} -->
@endpush

@section('content')
    <div class="container-fluid">

        <div class="row">

            <!-- LEFT PROFILE -->
            <div class="col-lg-4">

                <div class="card shadow-sm">

                    <div class="card-body text-center">

                        @if($employee->photo)
                            <img src="{{ asset('storage/'.$employee->photo) }}"
                                 class="rounded-circle img-thumbnail"
                                 style="width:220px;height:220px;object-fit:cover;">
                        @else
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto"
                                 style="width:220px;height:220px;font-size:72px;font-weight:bold;">
                                {{ strtoupper(substr($employee->firstname,0,1).substr($employee->lastname,0,1)) }}
                            </div>
                        @endif

                        <h3 class="mb-0">
                            {{ $employee->firstname }}
                            {{ $employee->lastname }}
                        </h3>



                        <p class="text-muted">
                            {{ @$employee->position->name }}
                        </p>

                        <hr>

                        <table class="table table-borderless table-sm">

                            <tr>
                                <th width="45%">Employee No.</th>
                                <td>{{ $employee->employee_no }}</td>
                            </tr>
                            <tr>
                                <td>Department</td>
                                <td>{{ $employee->department_type }}</td>
                            </tr>
                            <tr>
                                <th>Employment Status</th>
                                <td>{{ $employee->employment_status ?? 'Employed' }}</td>
                            </tr>

                            <tr>
                                <th>Age</th>
                                <td>{{ $employee->birthdate?->age }} years old</td>
                            </tr>

                            <tr>
                                <th>Civil Status</th>
                                <td>{{ $employee->civil_status }}</td>
                            </tr>

                            <tr>
                                <th>Religion</th>
                                <td>{{ $employee->religion }}</td>
                            </tr>

                            <tr>
                                <th>Blood Type</th>
                                <td>{{ $employee->bloodtype }}</td>
                            </tr>

                            <tr>
                                <th>Date Hired</th>
                                <td>{{ $employee->date_hired?->format('F d, Y') }}</td>
                            </tr>


                        </table>

                        <a href="{{ route('hr.employee.edit',$employee) }}"
                           class="btn btn-primary btn-block">

                            <i class="fa fa-edit"></i>
                            Edit Employee

                        </a>

                        <a href="{{ route('hr.employee.index') }}"
                           class="btn btn-secondary btn-block">

                            Back

                        </a>

                    </div>

                </div>

            </div>

            <!-- RIGHT DETAILS -->
            <div class="col-lg-8">

                <!-- PERSONAL -->
                <div class="card shadow-sm mb-4">

                    <div class="card-header bg-primary text-white">

                        <strong>Personal Information</strong>

                    </div>

                    <div class="card-body">

                        <div class="row">

                            <div class="col-md-6">

                                <table class="table table-bordered">

                                    <tr>
                                        <th>First Name</th>
                                        <td>{{ $employee->firstname }}</td>
                                    </tr>

                                    <tr>
                                        <th>Middle Name</th>
                                        <td>{{ $employee->middlename }}</td>
                                    </tr>

                                    <tr>
                                        <th>Last Name</th>
                                        <td>{{ $employee->lastname }}</td>
                                    </tr>

                                    <tr>
                                        <th>Birthdate</th>
                                        <td>{{ $employee->birthdate?->format('F d, Y') }}</td>
                                    </tr>

                                    <tr>
                                        <th>Height</th>
                                        <td>{{ $employee->height }}</td>
                                    </tr>

                                    <tr>
                                        <th>Weight</th>
                                        <td>{{ $employee->weight }}</td>
                                    </tr>

                                </table>

                            </div>

                            <div class="col-md-6">

                                <table class="table table-bordered">

                                    <tr>
                                        <th>Email</th>
                                        <td>{{ $employee->email }}</td>
                                    </tr>

                                    <tr>
                                        <th>Phone</th>
                                        <td>{{ $employee->phone }}</td>
                                    </tr>

                                    <tr>
                                        <th>Address</th>
                                        <td>{{ $employee->address }}</td>
                                    </tr>

                                    <tr>
                                        <th>City</th>
                                        <td>{{ $employee->city }}</td>
                                    </tr>

                                    <tr>
                                        <th>Province</th>
                                        <td>{{ $employee->province }}</td>
                                    </tr>

                                </table>

                            </div>

                        </div>

                    </div>

                </div>

                <!-- FAMILY -->

                <div class="card shadow-sm mb-4">

                    <div class="card-header bg-warning">
                        <h5 class="mb-0">
                            <i class="fa fa-heart"></i>
                            Spouse Information
                        </h5>
                    </div>

                    <div class="card-body">

                        @if($employee->spouse_name)

                            <table class="table table-bordered table-striped">

                                <tr>
                                    <th width="30%">Spouse Name</th>
                                    <td>{{ $employee->spouse_name }}</td>
                                </tr>

                                <tr>
                                    <th>Birthdate</th>
                                    <td>
                                        @if($employee->spouse_birthdate)
                                            {{ $employee->spouse_birthdate->format('F d, Y') }}
                                            <small class="text-muted">
                                                ({{ $employee->spouse_birthdate->age }} years old)
                                            </small>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>

                            </table>

                        @else

                            <div class="alert alert-secondary mb-0">
                                <i class="fa fa-info-circle"></i>
                                No spouse information available.
                            </div>

                        @endif

                    </div>

                </div>

                <div class="card mb-3">

                    <div class="card-header bg-info text-white">

                        <strong>Beneficiary Information</strong>

                    </div>

                    <div class="card-body">

                        <table class="table table-bordered">

                            <tr>
                                <th width="30%">Beneficiary Name</th>
                                <td>{{ $employee->beneficiary_name ?: '-' }}</td>
                            </tr>

                            <tr>
                                <th>Relationship</th>
                                <td>{{ $employee->beneficiary_relationship ?: '-' }}</td>
                            </tr>

                            <tr>
                                <th>Contact Number</th>
                                <td>{{ $employee->beneficiary_contact ?: '-' }}</td>
                            </tr>

                        </table>

                    </div>

                </div>

                <!-- GOVERNMENT IDS -->
                <div class="card shadow-sm mb-4">

                    <div class="card-header bg-info text-white">

                        <strong>Government IDs</strong>

                    </div>

                    <div class="card-body">

                        <div class="row">

                            <div class="col-md-6">

                                <table class="table table-bordered">
                                    <tr>
                                        <th>Micro Savings Account No.</th>
                                        <td>{{ $employee->micro_savings_account_no }}</td>
                                    </tr>

                                    <tr>
                                        <th>SSS</th>
                                        <td>{{ $employee->sss }}</td>
                                    </tr>

                                    <tr>
                                        <th>TIN</th>
                                        <td>{{ $employee->tin }}</td>
                                    </tr>

                                </table>

                            </div>

                            <div class="col-md-6">

                                <table class="table table-bordered">

                                    <tr>
                                        <th>Pag-IBIG</th>
                                        <td>{{ $employee->pagibig }}</td>
                                    </tr>

                                    <tr>
                                        <th>PhilHealth</th>
                                        <td>{{ $employee->philhealth }}</td>
                                    </tr>

                                </table>

                            </div>

                        </div>

                    </div>

                </div>

                <!-- EMPLOYMENT -->
                <div class="card shadow-sm">

                    <div class="card-header bg-dark text-white">

                        <strong>Employment Information</strong>

                    </div>

                    <div class="card-body">

                        <table class="table table-bordered">

                            <tr>
                                <th>LESP Number</th>
                                <td>{{ $employee->lesp_num }}</td>
                            </tr>

                            <tr>
                                <th>LESP Issued</th>
                                <td>{{ $employee->lesp_issued }}</td>
                            </tr>

                            <tr>
                                <th>LESP Expiry</th>

                                <td>
                                    {{ $employee->lesp_expiry?->format('F d, Y') }}

                                    @if($employee->lesp_expiry && $employee->lesp_expiry->isPast())
                                        <span class="badge badge-danger ml-2">
                                        Expired
                                    </span>
                                    @elseif($employee->lesp_expiry && $employee->lesp_expiry->diffInDays(now()) <= 90)
                                        <span class="badge badge-warning ml-2">
                                        Expiring Soon
                                    </span>
                                    @endif
                                </td>

                            </tr>

                            <tr>
                                <th>Date Hired</th>
                                <td>{{ $employee->date_hired?->format('F d, Y') }}</td>
                            </tr>

                            <tr>
                                <th>Years of Service</th>
                                <td>{{ $employee->date_hired?->diffInYears(now()) }} Years</td>
                            </tr>

                        </table>

                    </div>

                </div>

                @if(auth()->user()->department_type === 'Admin' && $employee->department_type === 'Operations')
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-info text-white"><strong>Medical Examination Records</strong></div>
                        <div class="card-body">
                            @php
                                $medicalTypes = [
                                    'physical' => 'Physical Examination',
                                    'neuro_psychological' => 'Neuro-Psychological Test',
                                    'drug' => 'Drug Testing',
                                ];
                                $medicalHistory = $employee->medicalExaminations()->get()->groupBy('test_type');
                            @endphp
                            <div class="alert alert-info small">Medical records and uploaded certificates are restricted to Admin/HR users. Only Operations employees are included in medical monitoring. Each new entry is retained in the employee's history.</div>
                            @foreach($medicalTypes as $type => $label)
                                <div class="border rounded p-3 mb-3">
                                    <h5>{{ $label }}</h5>
                                    @forelse($medicalHistory->get($type, collect()) as $record)
                                        <div class="border-bottom py-2">
                                            <div class="d-flex justify-content-between">
                                                <strong>{{ ucfirst($record->status) }}</strong>
                                                <small class="text-muted">Recorded {{ $record->created_at->format('M d, Y') }}</small>
                                            </div>
                                            <div class="small">Completed: {{ $record->completed_at ? $record->completed_at->format('M d, Y') : '—' }} · Next due: {{ $record->next_due_at ? $record->next_due_at->format('M d, Y') : '—' }}</div>
                                            @if($record->provider)<div class="small">Provider: {{ $record->provider }}</div>@endif
                                            @if($record->remarks)<div class="small">Remarks: {{ $record->remarks }}</div>@endif
                                            @if($record->document_path)<a class="small" href="{{ route('hr.employee.medical-examinations.document', $record->id) }}">View certificate / document</a>@endif
                                            <div class="small text-muted">Entered by: {{ optional($record->enteredBy)->name ?? 'Unavailable' }} @if($record->updatedBy) · Updated by: {{ $record->updatedBy->name }} @endif</div>
                                        </div>
                                    @empty
                                        <p class="text-muted small">No history recorded.</p>
                                    @endforelse
                                    <form method="POST" action="{{ route('hr.employee.medical-examinations.store', $employee->id) }}" enctype="multipart/form-data" class="mt-3">
                                        @csrf
                                        <input type="hidden" name="test_type" value="{{ $type }}">
                                        <div class="form-row">
                                            <div class="form-group col-md-3"><label>Status</label><select name="status" class="form-control" required><option value="completed">Completed</option><option value="pending">Pending</option></select></div>
                                            <div class="form-group col-md-3"><label>Completion Date</label><input type="date" name="completed_at" class="form-control"></div>
                                            <div class="form-group col-md-6"><label>Medical Provider / Testing Facility</label><input type="text" name="provider" class="form-control" maxlength="255"></div>
                                        </div>
                                        <div class="form-row">
                                            <div class="form-group col-md-6"><label>Certificate / Document (PDF/JPG/PNG, max 10MB)</label><input type="file" name="document" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png"></div>
                                            <div class="form-group col-md-6"><label>Remarks</label><input type="text" name="remarks" class="form-control" maxlength="5000"></div>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary">Add {{ $label }} Record</button>
                                        <small class="text-muted ml-2">Next due date is automatically set to one year after completion.</small>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

            </div>

        </div>

    </div>
@endsection
