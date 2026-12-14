@extends('layouts.app')

@section('content')
<div class="container">
  <div class="card">
    <div class="card-header">
      <span class="fs-3">Create Meter Type</span>
    </div>
    <div class="card-body">
      <form action="{{ route('meter-type.store') }}" method="POST">
        @csrf
        @include('power_house.warehousing.data_management.meter_type._form')
      </form>
    </div>
  </div>
</div>
@endsection
