@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-print" title="Electrician Masterlist Report" :back-url="route('electrician.index')"
                      subtitle="Opens the list of electricians as a PDF in a new tab." />

  <div class="row justify-content-center">
    <div class="col-12 col-lg-8">
      @if ($errors->any())
        <div class="alert alert-danger">
          <ul class="mb-0">
            @foreach ($errors->all() as $errorMessage)
              <li>{{ $errorMessage }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <form action="{{ route('electricianMasterlistReportPdf') }}" method="GET" target="_blank">
        <div class="card ui-card mb-3">
          <div class="card-header ui-card-header"><i class="fas fa-filter me-2"></i>Filters</div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label for="district" class="form-label ui-label">District <span class="text-danger">*</span></label>
                <select id="district" class="form-select" name="district" required>
                  <option value="{{ \App\Http\Controllers\Electrician\ElectricianReportController::ALL_DISTRICTS }}">All districts</option>
                  @foreach ($districts as $district)
                    <option value="{{ $district->id }}">{{ $district->district_name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 col-md-6">
                <label for="application_status" class="form-label ui-label">Application Status <span class="text-danger">*</span></label>
                <select id="application_status" class="form-select" name="application_status" required>
                  @foreach (\App\Models\Electrician::STATUS_LABELS as $statusValue => $statusName)
                    <option value="{{ $statusValue }}" @selected($statusValue === \App\Models\Electrician::STATUS_APPROVED)>{{ $statusName }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6">
                <label for="date_of_application_from" class="form-label ui-label">Applied From</label>
                <input type="date" class="form-control" id="date_of_application_from" name="date_of_application_from">
              </div>
              <div class="col-6">
                <label for="date_of_application_to" class="form-label ui-label">Applied To</label>
                <input type="date" class="form-control" id="date_of_application_to" name="date_of_application_to">
              </div>
            </div>
          </div>
        </div>
        <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
          <button type="submit" class="btn ui-btn-cta"><i class="fas fa-file-pdf me-1"></i> Generate Report</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
@endsection
