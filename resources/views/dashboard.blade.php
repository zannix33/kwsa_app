@extends('layout.master')

@push('plugin-styles')
  <!-- {!! Html::style('/assets/plugins/plugin.css') !!} -->
@endpush

@section('content')
<div class="row">
    <div class="col-xl-4 col-lg-5 col-md-6 col-sm-12 grid-margin stretch-card">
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
</div>
@endsection

@push('plugin-scripts')
  {!! Html::script('/assets/plugins/chartjs/chart.min.js') !!}
  {!! Html::script('/assets/plugins/jquery-sparkline/jquery.sparkline.min.js') !!}
@endpush

@push('custom-scripts')
  {!! Html::script('/assets/js/dashboard.js') !!}
@endpush
