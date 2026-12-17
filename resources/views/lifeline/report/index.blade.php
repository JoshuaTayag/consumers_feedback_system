@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-chart-bar" title="Lifeline Report" :back-url="route('lifeline.index')"
                      subtitle="Number of registered and delisted marginalized end-users, 4Ps and non-4Ps." />

  @if ($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0">
        @foreach ($errors->all() as $errorMessage)
          <li>{{ $errorMessage }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form action="{{ route('lifeline.generate.report') }}" method="GET" target="_blank">
    <div class="card ui-card mb-3">
      <div class="card-header ui-card-header"><i class="fas fa-filter me-2"></i>Filters</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-6 col-md-3">
            <label for="date_from" class="form-label ui-label">Period From <span class="text-danger">*</span></label>
            <input type="date" class="form-control" id="date_from" name="date_from" value="{{ old('date_from') }}" required>
          </div>
          <div class="col-6 col-md-3">
            <label for="date_to" class="form-label ui-label">Period To <span class="text-danger">*</span></label>
            <input type="date" class="form-control" id="date_to" name="date_to" value="{{ old('date_to') }}" required>
          </div>
          <div class="col-12 col-md-6">
            <label for="status_type" class="form-label ui-label">Status</label>
            <select id="status_type" class="form-select" name="status_type">
              <option value="">All</option>
              <option value="{{ \App\Models\Lifeline::STATUS_APPROVED }}">Active (approved)</option>
              <option value="{{ \App\Models\Lifeline::STATUS_UNTAGGED }}">Delisted (un-tagged)</option>
            </select>
          </div>
          <div class="col-12 col-md-6">
            <label for="district" class="form-label ui-label">District</label>
            <select id="district" class="form-select" name="district">
              <option value="">All districts</option>
              @foreach ($districts as $district)
                <option value="{{ $district->id }}">{{ $district->district_name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-12 col-md-6">
            <label for="municipality" class="form-label ui-label">Municipality</label>
            <select id="municipality" class="form-select" name="municipality">
              <option value="">All municipalities</option>
            </select>
          </div>
        </div>
      </div>
    </div>
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-print me-1"></i> Generate Report</button>
    </div>
  </form>
</div>
@endsection

@section('script')
<script>
  $(function () {
    $('#district').on('change', function () {
      const $municipality = $('#municipality').html('<option value="">All municipalities</option>');
      if (! this.value) {
        return;
      }
      $.post("{{ url('api/fetch-municipalities') }}", { district_id: this.value, _token: '{{ csrf_token() }}' }, function (response) {
        $.each(response.municipalities, function (index, municipality) {
          $municipality.append($('<option>').val(municipality.id).text(municipality.municipality_name));
        });
      });
    });
  });
</script>
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
@endsection
