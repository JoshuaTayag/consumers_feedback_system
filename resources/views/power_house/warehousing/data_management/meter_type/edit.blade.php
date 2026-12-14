@extends('layouts.app')

@section('content')
<div class="container">
  <div class="card">
    <div class="card-header">
      <span class="fs-3">Edit Meter Type</span>
    </div>
    <div class="card-body">
      <form action="{{ route('meter-type.update', $meterType) }}" method="POST">
        @csrf
        @method('PUT')
        @include('power_house.warehousing.data_management.meter_type._form')
      </form>
    </div>
  </div>
</div>
@endsection
