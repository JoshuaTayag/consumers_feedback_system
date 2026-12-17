@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            @if ($pendingNotificationCount > 0)
                <a href="{{ route('pending.index', ['status' => 0]) }}" class="btn btn-outline-warning mb-4">
                    <span><span class="badge bg-danger">{{ $pendingNotificationCount }}</span> Pending Approvals <i class="fa fa-arrow-right"></i></span>
                </a>
            @endif
            <div class="card">
                <div class="card-header">{{ __('Dashboard') }}</div>

                @if(Auth::user()->hasRole('Consumer'))
                    @include('consumer.dashboard')
                @else
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-lg-3 my-1">
                            <a type="button" class="btn btn-outline-warning" style="border: 3px solid black;" href="{{ route('membership.index') }}">
                                <img src="{{asset('images/icons/membership-card.png')}}" class="img-fluid pt-2" style="max-width:40%;" alt="...">
                                <p class="fs-5 bg-secondary pt-1 mt-2 fw-bold">MEMBERSHIP</p>
                            </a>
                        </div>
                        <div class="col-lg-3 my-1">
                            <a type="button" class="btn btn-outline-warning" style="border: 3px solid black;" href="{{ route('pre_membership_index') }}">
                                <img src="{{asset('images/icons/membership-card.png')}}" class="img-fluid pt-2" style="max-width:40%;" alt="...">
                                <p class="fs-5 bg-secondary pt-1 mt-2 fw-bold">PRE-MEMBERSHIP</p>
                            </a>
                        </div>
                        <div class="col-lg-3 my-1">
                            <a type="button" class="btn btn-outline-warning" style="border: 3px solid black;" href="{{ route('lifeline.index') }}">
                                <img src="{{asset('images/icons/lifeline.png')}}" class="img-fluid pt-2" style="max-width:40%;" alt="...">
                                <p class="fs-5 bg-secondary pt-1 mt-2 fw-bold">LIFELINE</p>
                            </a>
                        </div>
                        <div class="col-lg-3 my-1">
                            <a type="button" class="btn btn-outline-warning" style="border: 3px solid black;" href="{{ route('indexCM') }}">
                                <img src="{{asset('images/icons/meter.png')}}" class="img-fluid pt-2" style="max-width:40%;" alt="...">
                                <p class="fs-5 bg-secondary pt-1 mt-2 fw-bold">CHANGE METER</p>
                            </a>
                        </div>
                        <div class="col-lg-3 my-1">
                            <a type="button" class="btn btn-outline-warning" style="border: 3px solid black;" href="{{ route('change-meter-request-transact.create') }}">
                                <img src="{{asset('images/icons/cards.png')}}" class="img-fluid pt-2" style="max-width:40%;" alt="...">
                                <p class="fs-5 bg-secondary pt-1 mt-2 fw-bold">CM PAYMENT</p>
                            </a>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>

</div>
@endsection