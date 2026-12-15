@extends('layouts.app')

@section('content')
<div class="container">
  <div class="row justify-content-center">
    <div class="col-12">
      <div class="card">
        <div class="card-header">
          <span class="mb-0 align-middle fs-4">Create kWh Meter Request</span>
        </div>
        <div class="card-body">
          <form action="{{ route('kwh-meter-request.store') }}" method="POST">
            @csrf
            @include('power_house.warehousing.kwh_meter_request._form')
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
  @stack('kwh-meter-request-form-script')
@endsection
