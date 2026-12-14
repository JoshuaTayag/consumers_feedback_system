@php($meterType = $meterType ?? null)
<div class="row g-2">
  <div class="col-12 col-md-6 col-lg-3">
    <label for="meter_brand" class="form-label mb-1">Meter Brand</label>
    <input type="text" class="form-control @error('meter_brand') is-invalid @enderror" id="meter_brand" name="meter_brand" value="{{ old('meter_brand', $meterType?->meter_brand) }}" required>
    @error('meter_brand') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>
  <div class="col-12 col-md-6 col-lg-3">
    <label for="meter_code" class="form-label mb-1">Meter Code</label>
    <input type="text" class="form-control @error('meter_code') is-invalid @enderror" id="meter_code" name="meter_code" value="{{ old('meter_code', $meterType?->meter_code) }}" required>
    @error('meter_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>
  <div class="col-12 col-md-6 col-lg-2">
    <label for="meter_type" class="form-label mb-1">Meter Type</label>
    <select class="form-select @error('meter_type') is-invalid @enderror" id="meter_type" name="meter_type" required>
      <option value="">Select Meter Type</option>
      @foreach (config('constants.meter_control_type') as $controlType)
        <option value="{{ $controlType['name'] }}" @selected(old('meter_type', $meterType?->meter_type) == $controlType['name'])>{{ $controlType['name'] }}</option>
      @endforeach
    </select>
    @error('meter_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>
  <div class="col-12 col-md-6 col-lg-4">
    <label for="meter_description" class="form-label mb-1">Meter Description</label>
    <input type="text" class="form-control @error('meter_description') is-invalid @enderror" id="meter_description" name="meter_description" value="{{ old('meter_description', $meterType?->meter_description) }}" required>
    @error('meter_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>
</div>
<div class="d-flex flex-wrap justify-content-end gap-2 pt-3">
  <a class="btn btn-warning" href="{{ route('meter-type.index') }}"><i class="fa fa-times"></i> Cancel</a>
  <button type="submit" class="btn btn-info"><i class="fa fa-floppy-disk"></i> Save</button>
</div>
