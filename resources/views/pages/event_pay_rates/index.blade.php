@extends('layout.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-1">Event Pay Rates</h3>
            <p class="text-muted mb-0">Configure paid-on-day event pay and billing rates by the client's Area Region Type.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please correct the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Paid-on-Day Event Rate Configuration</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="thead-light">
                    <tr>
                        <th style="width:20%">Rate Type</th>
                        <th>Event Pay Rate (₱)</th>
                        <th>Event Billing Rate (₱)</th>
                        <th style="width:15%">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach(['NCR', 'Provincial'] as $type)
                        @php($rate = $rates->get($type))
                        @if($rate)
                        <tr>
                            <td class="align-middle">
                                <form id="event-rate-{{ $rate->id }}" method="POST" action="{{ route('event-pay-rates.update', $rate) }}">
                                    @csrf
                                    @method('PUT')
                                </form>
                                <strong>{{ $type }}</strong>
                            </td>
                            <td>
                                <input form="event-rate-{{ $rate->id }}" type="number" name="event_pay_rate" class="form-control" min="0.01" step="0.01" required value="{{ old('event_pay_rate', $rate->event_pay_rate) }}">
                            </td>
                            <td>
                                <input form="event-rate-{{ $rate->id }}" type="number" name="event_billing_rate" class="form-control" min="0.01" step="0.01" required value="{{ old('event_billing_rate', $rate->event_billing_rate) }}">
                            </td>
                            <td class="align-middle">
                                <button form="event-rate-{{ $rate->id }}" type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Save</button>
                            </td>
                        </tr>
                        @endif
                    @endforeach
                    </tbody>
                </table>
            </div>
            <small class="text-muted">The rate type used for an event will come from the Region Type configured on the event's assigned Area. NCR is the default Region Type for Areas.</small>
        </div>
    </div>
</div>
@endsection
