{{--
  District > municipality > barangay dropdowns. The lists for the chosen district and
  municipality are rendered by the server; partials/address-scripts reloads them on change.
  Needs: $districts, $municipalities, $barangays, $selectedDistrictId, $selectedMunicipalityId,
  $selectedBarangayId; optional $isBarangayRequired (default true).
--}}
@php($isBarangayRequired = $isBarangayRequired ?? true)
<div class="col-12 col-md-4">
  <label for="district" class="form-label ui-label">District <span class="text-danger">*</span></label>
  <select id="district" class="form-select @error('district') is-invalid @enderror" name="district" required>
    <option value="">Choose...</option>
    @foreach ($districts as $district)
      <option value="{{ $district->id }}" @selected((int) $selectedDistrictId === $district->id)>{{ $district->district_name }}</option>
    @endforeach
  </select>
  @error('district')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-12 col-md-4">
  <label for="municipality" class="form-label ui-label">Municipality <span class="text-danger">*</span></label>
  <select id="municipality" class="form-select @error('municipality') is-invalid @enderror" name="municipality" required>
    <option value="">Choose...</option>
    @foreach ($municipalities as $municipality)
      <option value="{{ $municipality->id }}" @selected((int) $selectedMunicipalityId === $municipality->id)>{{ $municipality->municipality_name }}</option>
    @endforeach
  </select>
  @error('municipality')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-12 col-md-4">
  <label for="barangay" class="form-label ui-label">Barangay @if ($isBarangayRequired)<span class="text-danger">*</span>@endif</label>
  <select id="barangay" class="form-select @error('barangay') is-invalid @enderror" name="barangay" @required($isBarangayRequired)>
    <option value="">Choose...</option>
    @foreach ($barangays as $barangay)
      <option value="{{ $barangay->id }}" @selected((int) $selectedBarangayId === $barangay->id)>{{ $barangay->barangay_name }}</option>
    @endforeach
  </select>
  @error('barangay')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
