@extends('layout.master')

@push('plugin-styles')
    <!-- {!! Html::style('/assets/plugins/plugin.css') !!} -->
@endpush

@section('content')

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">

                <div class="card shadow">
                    <div class="card-header">
                        <h4>Create Client Group</h4>
                    </div>

                    <div class="card-body">

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('clients.store') }}" method="POST">
                        @csrf

                        <!-- Company Name -->
                            <div class="form-group">
                                <label for="name">Client Name</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="name"
                                    name="name"
                                    value="{{ old('name') }}"
                                    required>
                            </div>

                            <!-- Category -->
                            <div class="form-group">
                                <label for="category">Category</label>
                                <select class="form-control" id="category" name="category" required>
                                    <option value="">-- Select Category --</option>
                                    <option value="company" {{ old('category') == 'company' ? 'selected' : '' }}>
                                        Company
                                    </option>
                                    <option value="property" {{ old('category') == 'property' ? 'selected' : '' }}>
                                        Property
                                    </option>
                                    <option value="individual" {{ old('category') == 'individual' ? 'selected' : '' }}>
                                        Individual
                                    </option>
                                </select>
                            </div>

                            <!-- Age Limit -->
                            <div class="form-group">
                                <label for="age_limit">Age Limit</label>
                                <input
                                    type="number"
                                    class="form-control"
                                    id="age_limit"
                                    name="age_limit"
                                    value="{{ old('age_limit') }}"
                                    min="0">
                                <small class="form-text text-muted">
                                    Leave blank if there is no age restriction.
                                </small>
                            </div>

                            <!-- Active Status -->
                            <div class="form-group">
                                <label for="active">Status</label>
                                <select class="form-control" id="active" name="active" required>
                                    <option value="1" {{ old('active') == '1' ? 'selected' : '' }}>
                                        Active
                                    </option>
                                    <option value="0" {{ old('active') == '0' ? 'selected' : '' }}>
                                        Inactive
                                    </option>
                                </select>
                            </div>


                    <hr>
                    <h5>Billing Style</h5>
                    <p class="text-muted">Choose the billing calculation and presentation used for this client. Existing Contract-Based Billing remains unchanged.</p>
                    <div class="form-group">
                        <label for="billing_style">Billing Style</label>
                        <select class="form-control" id="billing_style" name="billing_style" required>
                            <option value="contract_based" {{ old('billing_style', 'contract_based') == 'contract_based' ? 'selected' : '' }}>Contract-Based Billing</option>
                            <option value="simple" {{ old('billing_style', 'contract_based') == 'simple' ? 'selected' : '' }}>Simple Style Billing</option>
                            <option value="cebuana" {{ old('billing_style', 'contract_based') == 'cebuana' ? 'selected' : '' }}>Cebuana Type Billing</option>
                        </select>
                        <small class="form-text text-muted">Company Events continue through the existing Contract-Based/Event Billing process and are not a selectable billing style.</small>
                    </div>
                    <div class="form-group">
                        <label for="agency_fee_percentage">Agency Fee (%)</label>
                        <input type="number" class="form-control" id="agency_fee_percentage" name="agency_fee_percentage"
                               min="0" max="100" step="0.01" value="{{ old('agency_fee_percentage', 20) }}" required>
                        <small class="form-text text-muted">Used by Simple Style Billing. Set the percentage agreed with this client.</small>
                    </div>
                    <div class="form-group">
                        <label for="include_retirement_contribution">Include Retirement Contribution</label>
                        <select class="form-control" id="include_retirement_contribution" name="include_retirement_contribution" required>
                            <option value="1" {{ old('include_retirement_contribution', '1') == '1' ? 'selected' : '' }}>Yes</option>
                            <option value="0" {{ old('include_retirement_contribution', '1') == '0' ? 'selected' : '' }}>No</option>
                        </select>
                        <small class="form-text text-muted">This setting applies to Simple Style Billing only.</small>
                    </div>

                    <hr>
                    <h5>Overtime & Night Differential Premiums</h5>
                    <p class="text-muted">Disabling a premium does not remove recorded DTR hours. Hours remain payable at the base rate.</p>
                    <div class="form-group">
                        <label for="apply_overtime_rate">Apply Overtime Premium</label>
                        <select class="form-control" id="apply_overtime_rate" name="apply_overtime_rate" required>
                            <option value="1" {{ old('apply_overtime_rate', '1') == '1' ? 'selected' : '' }}>Enabled</option>
                            <option value="0" {{ old('apply_overtime_rate', '1') == '0' ? 'selected' : '' }}>Disabled — base hourly rate</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="apply_night_diff_rate">Apply Night Differential Premium</label>
                        <select class="form-control" id="apply_night_diff_rate" name="apply_night_diff_rate" required>
                            <option value="1" {{ old('apply_night_diff_rate', '1') == '1' ? 'selected' : '' }}>Enabled</option>
                            <option value="0" {{ old('apply_night_diff_rate', '1') == '0' ? 'selected' : '' }}>Disabled — no additional ND premium</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="apply_special_holiday_premium">Apply Special Holiday Pay (30%)</label>
                        <select class="form-control" id="apply_special_holiday_premium" name="apply_special_holiday_premium" required>
                            <option value="1" {{ old('apply_special_holiday_premium', '1') == '1' ? 'selected' : '' }}>Enabled — include 30% premium, including Sunday special holidays</option>
                            <option value="0" {{ old('apply_special_holiday_premium', '1') == '0' ? 'selected' : '' }}>Disabled — pay normal rate only</option>
                        </select>
                        <small class="form-text text-muted">Applies to payroll and regular client billing. Normal daily pay remains payable when disabled.</small>
                    </div>
                    <input type="hidden" name="premium_combination_method" value="billing_formula">
                            <div class="text-right">
                                <a href="{{ route('clients.index') }}" class="btn btn-secondary">
                                    Cancel
                                </a>

                                <button type="submit" class="btn btn-primary">
                                    Save Client
                                </button>
                            </div>

                        </form>

                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection


