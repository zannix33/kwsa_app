@extends('layout.master')

@push('plugin-styles')
    <!-- {!! Html::style('/assets/plugins/plugin.css') !!} -->

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">



    @include('pages.dtr.partials.styles')

@endpush

@section('content')

    <div class="container-fluid">

        {{-- Display validation and save errors after redirect --}}
        @if ($errors->any())
            <div class="alert alert-danger mb-3" role="alert">
                <strong>Please correct the following:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger mb-3" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if (session('success'))
            <div class="alert alert-success mb-3" role="alert">
                {{ session('success') }}
            </div>
        @endif

        <form method="POST"
              action="{{ route('dtr.bulk.store') }}">

            @csrf

            <input type="hidden"
                   name="user_id"
                   value="{{ $user->id }}">

            <div class="card mb-3">

                <div class="card-header">
                    Manual DTR Entry
                </div>

                <div class="card-body">

                    <h5>
                        {{ $user->full_name }}
                    </h5>

                </div>

            </div>

            @include('pages.dtr.partials._default-schedule')

            @include('pages.dtr.partials.dtr-table')

            @include('pages.dtr.partials.summary')

            <div class="text-right mt-3">

                <button class="btn btn-success btn-lg">
                    Save DTR
                </button>

            </div>

        </form>

    </div>

@endsection

@include('pages.dtr.partials.scripts')
@include('pages.dtr.partials.script._assignments')

