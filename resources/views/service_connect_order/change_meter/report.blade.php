@extends('layouts.app')

@section('content')
<div class="container">
  <div class="row justify-content-center">
      <div class="col-lg-12">
          <div class="card">
            <div class="card-header">
              <div class="row align-items-center">
                  <div class="col-12 col-lg-6">
                      <span class="mb-0 align-middle fs-3">Generate Change Meter Report</span>
                  </div>
                  <div class="col-12 col-lg-6 text-lg-end mt-2 mt-lg-0">
                    <a class="btn btn-sm btn-primary" href="{{ route('indexCM') }}"> Back </a>
                  </div>
              </div>
            </div>
            <form action="{{ route('generateReport') }}" method="GET">
              <div class="row g-3 p-3">
                <div class="col-12 col-md-6 col-lg-3">
                  {{ Form::label('date_from', 'Date From;') }}
                  {{ Form::date('date_from', null, array('class' => 'form-control', 'required')) }}
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                  {{ Form::label('date_to', 'Date To;') }}
                  {{ Form::date('date_to', null, array('class' => 'form-control', 'required')) }}
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                  <label for="app_status" class="form-label mb-1">Application Status</label>
                  <select id="app_status" class="form-control" name="app_status">
                    <option value="0" id="">All</option>
                    <option value="1" id="">UNACTED</option>
                    <option value="2" id="">ACTED - COMPLETED</option>
                    <option value="3" id="">ACTED - NOT COMPLETED</option>
                    <option value="4" id="">DISPATCHED</option>
                  </select>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                  <div class="mb-2">
                      <label for="contractor_id" class="form-label mb-1">Contractor</label>
                      <select id="contractor_id" class="form-control" name="contractor_id" value="{{ old('contractor_id')}}">
                        <option value="">ALL</option>
                        @foreach ($contractors as $id => $contractor)          
                          <option value="{{ $id }}" id="">{{ $contractor }}</option>
                        @endforeach
                      </select>
                  </div>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                  <div class="mb-2">
                      <label for="damage_cause" class="form-label mb-1">Damage Cause</label>
                      <select id="damage_cause" class="form-control" name="damage_cause" value="{{ old('damage_cause')}}">
                        <option value="">ALL</option>
                        @foreach ($damageCauses as $id => $damageCauseName)          
                          <option value="{{ $id }}" id="">{{ $damageCauseName }}</option>
                        @endforeach
                      </select>
                  </div>
                </div>
              

                <div class="col-12 col-md-6 col-lg-3">
                  <div class="mb-2">
                      <label for="area" class="form-label mb-1">Area</label>
                      <select id="area" class="form-control" name="area" value="{{ old('area')}}">
                        <option value="">ALL</option>
                        @foreach ($areas as $area)
                          <option value="{{ $area->id }}">{{ $area->name }}</option>
                        @endforeach
                      </select>
                  </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                  <div class="mb-2">
                    <label for="municipality" class="form-label mb-1">Municipality</label>
                    <select id="municipality" class="form-control" name="municipality" >
                      <option value="" id="">ALL</option>
                      @foreach ($municipalities as $municipality)                        
                          <option value="{{ $municipality->id }}" id="{{ $municipality->id }}">{{$municipality->municipality_name}}</option>
                      @endforeach 
                    </select>
                  </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                  <div class="mb-2">
                    <label for="barangay" class="form-label mb-1">Barangay</label>
                    <select id="barangay" class="form-control" name="barangay">
                      <option value="" id="">ALL</option>
                    </select>
                  </div>
                </div>


                <div class="col-lg-12 text-end pt-2 gap-2">
                  <button type="submit" class="btn btn-sm btn-info"><i class="fa fa-search"></i> GENERATE</button>
                  <button type="button" class="btn btn-sm btn-info" onclick="clearSearch()"><i class="fa fa-eraser"></i> Clear</button>
                </div>
              </div>
            </form>
            <div class="card-body">
              <div class="row">
             
              </div>
            </div>
          </div>
      </div>
  </div>
</div>
@endsection
@section('script')
<script>
  $('#municipality').on('change', function () {
      var id = $(this).children(":selected").attr("id");
      $("#barangay").html('');
      console.log(id);
      $.ajax({
          url: "{{url('api/fetch-barangays')}}",
          type: "POST",
          data: {
              municipality_id: id,
              _token: '{{csrf_token()}}'
          },
          dataType: 'json',
          success: function (res) {
              $('#barangay').html('<option value="">ALL</option>');
              $.each(res.barangays, function (key, value) {
                    $("#barangay").append('<option value="' + value
                        .id + '" id="'+ value.id +'">' + value.barangay_name + '</option>');
              });
          }
      });
  });
</script>
@endsection