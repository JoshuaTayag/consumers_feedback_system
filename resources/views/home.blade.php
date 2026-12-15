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
                        @if(Auth::user()->hasRole('AGMM VERIFIER'))
                            <!-- <div class="col-lg-3 my-1">
                                <a type="button" class="btn btn-outline-warning" style="border: 3px solid black;" href="{{ route('agmmAccounts') }}">
                                    <img src="{{asset('images/icons/man.png')}}" class="img-fluid pt-2" style="max-width:40%;" alt="...">
                                    <p class="fs-5 bg-secondary pt-1 mt-2 fw-bold">AGMM VERIFIER</p>
                                </a>
                            </div> -->
                        @elseif(Auth::user()->hasRole('AGMM ALLOWANCE DISBURSER'))
                            <!-- <div class="col-lg-3 my-1">
                                <a type="button" class="btn btn-outline-warning" style="border: 3px solid black;" href="{{ route('scanAllowanceQR') }}">
                                    <img src="{{asset('images/icons/cash-payment.png')}}" class="img-fluid pt-2" style="max-width:40%;" alt="...">
                                    <p class="fs-5 bg-secondary pt-1 mt-2 fw-bold">AGMM DISBURSER</p>
                                </a>
                            </div> -->
                        @else
                            @if(Auth::user()->hasRole('Admin'))
                                <!-- <div class="col-lg-3 my-1">
                                    <a type="button" class="btn btn-outline-warning" style="border: 3px solid black;" href="{{ route('agmmAccounts') }}">
                                        <img src="{{asset('images/icons/man.png')}}" class="img-fluid pt-2" style="max-width:40%;" alt="...">
                                        <p class="fs-5 bg-secondary pt-1 mt-2 fw-bold">AGMM VERIFIER</p>
                                    </a>
                                </div>
                                <div class="col-lg-3 my-1">
                                    <a type="button" class="btn btn-outline-warning" style="border: 3px solid black;" href="{{ route('agmmStatus') }}">
                                        <img src="{{asset('images/icons/report.png')}}" class="img-fluid pt-2" style="max-width:40%;" alt="...">
                                        <p class="fs-5 bg-secondary pt-1 mt-2 fw-bold">AGMM REPORT</p>
                                    </a>
                                </div>
                                <div class="col-lg-3 my-1">
                                    <a type="button" class="btn btn-outline-warning" style="border: 3px solid black;" href="{{ route('agmmRaffle') }}">
                                        <img src="{{asset('images/icons/raffle.png')}}" class="img-fluid pt-2" style="max-width:40%;" alt="...">
                                        <p class="fs-5 bg-secondary pt-1 mt-2 fw-bold">AGMM RAFFLE</p>
                                    </a>
                                </div>
                                <div class="col-lg-3 my-1">
                                    <a type="button" class="btn btn-outline-warning" style="border: 3px solid black;" href="{{ route('scanAllowanceQR') }}">
                                        <img src="{{asset('images/icons/cash-payment.png')}}" class="img-fluid pt-2" style="max-width:40%;" alt="...">
                                        <p class="fs-5 bg-secondary pt-1 mt-2 fw-bold">AGMM DISBURSER</p>
                                    </a>
                                </div> -->
                            @endif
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
                            <div class="col-lg-3 my-1">
                                <a type="button" class="btn btn-outline-warning" style="border: 3px solid black;" href="{{ route('agmmRegistration') }}">
                                    <img src="{{asset('images/icons/website.png')}}" class="img-fluid pt-2" style="max-width:40%;" alt="...">
                                    <p class="fs-5 bg-secondary pt-1 mt-2 fw-bold">AGMA PRE-REGISTRATION</p>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>

</div>
@endsection