@extends('layouts.app')

@section('content')
<div class="container">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-10">
      <div class="card">
        <div class="card-header">
          <span class="mb-0 align-middle fs-4">Generate kWh Meter Request Liquidation Report</span>
        </div>
        <form action="{{ route('KwhMeterPdfReport') }}" method="GET" target="_blank">
          <div class="row g-3 p-3 align-items-end">
            <div class="col-12 col-md-6 col-lg-3">
              <label for="date_from" class="form-label">Date From</label>
              <input type="date" class="form-control" name="date_from" id="date_from" value="{{ old('date_from') }}" required>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
              <label for="date_to" class="form-label">Date To</label>
              <input type="date" class="form-control" name="date_to" id="date_to" value="{{ old('date_to') }}" required>
            </div>
            <div class="col-12 col-md-6 col-lg-3">
              <label for="requesitioner" class="form-label">Requisitioner</label>
              <select class="form-select" name="requesitioner" id="requesitioner" required>
                <option value="" disabled @selected(! old('requesitioner'))>Select Requisitioner</option>
                @foreach ($users as $userId => $userName)
                  <option value="{{ $userId }}" @selected(old('requesitioner') == $userId)>{{ $userName }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6 col-lg-3 d-flex gap-2">
              <a class="btn btn-sm btn-warning flex-fill" href="{{ route('kwh-meter-request.index') }}">Back</a>
              <button type="submit" class="btn btn-sm btn-info flex-fill">GENERATE</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
