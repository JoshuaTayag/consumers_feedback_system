@extends('layouts.app')


@section('content')
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-6">
        <div class="card">
          <div class="card-header">
            <div class="row align-items-center">
              <div class="col-12 col-md-6">
                <span class="mb-0 align-middle fs-3">Edit Barangay</span>
              </div>
              <div class="col-12 col-md-6 text-md-end mt-2 mt-md-0">
                <a class="btn btn-primary" href="{{ route('barangays.index') }}"> Back </a>
              </div>
            </div>
          </div>
          <div class="card-body">
            {!! Form::open(['route' => ['barangays.update', $barangay->id], 'method' => 'PUT']) !!}
            <div class="row g-2 align-items-end">
              <div class="col-12 col-md-12">
                <div class="form-group">
                  <strong>Municipality</strong>
                  {!! Form::select(
                      'municipality_id',
                      $municipalities->pluck('municipality_name', 'id'),
                      $barangay->municipality_id,
                      ['placeholder' => '-- Choose --', 'class' => 'form-control', 'required'],
                  ) !!}
                </div>
              </div>
              <div class="col-12 col-md-12">
                <div class="form-group">
                  <strong>Barangay</strong>
                  {!! Form::text(
                      'barangay_name',
                      $barangay->barangay_name,
                      ['placeholder' => 'Enter Barangay Name', 'class' => 'form-control', 'required']
                  ) !!}
                </div>
              </div>
              <div class="col-12 col-md-12 text-md-start">
                <div class="form-group mb-0">
                  <strong class="d-block">&nbsp;</strong>
                  <button type="submit" class="btn btn-primary">Submit</button>
                </div>
              </div>
            </div>
            {!! Form::close() !!}
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
