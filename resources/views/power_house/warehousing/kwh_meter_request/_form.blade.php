{{-- Shared by create and edit. $kwhMeterRequest is null on create. --}}
@php
    $kwhMeterRequest = $kwhMeterRequest ?? null;
    $isTsdUser = auth()->user()->hasRole('TSD');
    $tsdMaxMetersPerRequest = (int) config('kwh_meter_request.tsd_limits.max_meters_per_request');
    $tsdMaxOpenRequests = (int) config('kwh_meter_request.tsd_limits.max_open_requests');
@endphp

@if ($isTsdUser)
  <div class="alert alert-info">
    <strong>Note:</strong> TSD staff can request at most {{ $tsdMaxMetersPerRequest }} meters per request and have at most {{ $tsdMaxOpenRequests }} unliquidated requests.
  </div>
@endif

<div class="row g-3">
  <div class="col-12 col-md-6 col-lg-3">
    <label for="user_id" class="form-label mb-1">Requested By</label>
    <select class="form-select @error('user_id') is-invalid @enderror" id="user_id" name="user_id" required>
      <option value="">Select User</option>
      @foreach ($users as $userId => $userName)
        <option value="{{ $userId }}" @selected(old('user_id', $kwhMeterRequest?->user_id) == $userId)>{{ $userName }}</option>
      @endforeach
    </select>
    @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-12 col-md-6 col-lg-3">
    <label for="meter_code_id" class="form-label mb-1">Meter Type</label>
    <select id="meter_code_id" class="form-select @error('meter_code_id') is-invalid @enderror" name="meter_code_id" required>
      <option value="">Select Meter Type</option>
      @foreach ($meterTypes as $meterType)
        @php($availableCount = max(0, (int) $meterType->available_count))
        <option value="{{ $meterType->id }}"
                data-available-count="{{ $availableCount }}"
                @selected(old('meter_code_id', $kwhMeterRequest?->meter_code_id) == $meterType->id)
                @disabled($availableCount <= 0 && $kwhMeterRequest?->meter_code_id != $meterType->id)>
          {{ $meterType->meter_code }} - {{ $meterType->meter_description }}
          (Available: {{ $availableCount }}){{ $availableCount <= 0 ? ' - OUT OF STOCK' : '' }}
        </option>
      @endforeach
    </select>
    @error('meter_code_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-12 col-md-6 col-lg-3">
    <label for="quantity" class="form-label mb-1">Quantity</label>
    <input type="number" class="form-control @error('quantity') is-invalid @enderror" id="quantity" name="quantity" min="1"
           value="{{ old('quantity', $kwhMeterRequest?->quantity) }}" required>
    @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-12 col-md-6 col-lg-3">
    <label for="approved_by" class="form-label mb-1">Approved By</label>
    <select class="form-select @error('approved_by') is-invalid @enderror" id="approved_by" name="approved_by" required>
      <option value="">Select User</option>
      @foreach ($users as $userId => $userName)
        <option value="{{ $userId }}" @selected(old('approved_by', $kwhMeterRequest?->approved_by) == $userId)>{{ $userName }}</option>
      @endforeach
    </select>
    @error('approved_by') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-12">
    <label for="purpose" class="form-label mb-1">Purpose</label>
    <textarea name="purpose" id="purpose" rows="3" class="form-control @error('purpose') is-invalid @enderror" maxlength="500" required>{{ old('purpose', $kwhMeterRequest?->purpose) }}</textarea>
    @error('purpose') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>
</div>

<div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3">
  <a class="btn btn-sm btn-warning" href="{{ route('kwh-meter-request.index') }}"><i class="fa fa-times"></i> Cancel</a>
  <button type="submit" class="btn btn-sm btn-info"><i class="fa fa-floppy-disk"></i> Save</button>
</div>

@push('kwh-meter-request-form-script')
<script>
  $(function () {
    const isTsdUser = @json($isTsdUser);
    const tsdMaxMetersPerRequest = @json($tsdMaxMetersPerRequest);

    // The quantity may not go above the meters available for the chosen type (and the TSD limit).
    function limitQuantityToAvailability(clearQuantity) {
      const selectedOption = $('#meter_code_id').find('option:selected');
      if (selectedOption.val() === '') {
        $('#quantity').removeAttr('max');
        return;
      }

      const availableCount = Number(selectedOption.data('available-count'));
      const maxQuantity = isTsdUser ? Math.min(availableCount, tsdMaxMetersPerRequest) : availableCount;

      if (clearQuantity) {
        $('#quantity').val('');
      }
      $('#quantity').attr('max', maxQuantity);
    }

    $('#meter_code_id').on('change', function () {
      limitQuantityToAvailability(true);
    });

    limitQuantityToAvailability(false);
  });
</script>
@endpush
