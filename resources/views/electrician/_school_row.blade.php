{{-- One educational background row. $rowIndex may be "__INDEX__" inside the row template. --}}
<tr>
  <td>
    <select class="form-select" name="educational_backgrounds[{{ $rowIndex }}][educational_stage]" aria-label="Educational stage" required>
      <option value="">Choose...</option>
      @foreach (config('constants.educational_background') as $educationalStage)
        <option value="{{ $educationalStage['id'] }}" @selected((string) ($educationalBackground['educational_stage'] ?? '') === (string) $educationalStage['id'])>{{ $educationalStage['name'] }}</option>
      @endforeach
    </select>
  </td>
  <td><input type="text" class="form-control" name="educational_backgrounds[{{ $rowIndex }}][name_of_school]" maxlength="255" aria-label="Name of school" value="{{ $educationalBackground['name_of_school'] ?? '' }}" required></td>
  <td><input type="text" class="form-control" name="educational_backgrounds[{{ $rowIndex }}][degree_received]" maxlength="255" aria-label="Degree received" value="{{ $educationalBackground['degree_received'] ?? '' }}"></td>
  <td><input type="text" class="form-control" name="educational_backgrounds[{{ $rowIndex }}][year_graduated]" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="YYYY" aria-label="Year graduated" value="{{ $educationalBackground['year_graduated'] ?? '' }}" required></td>
  <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-school" title="Remove"><i class="fas fa-trash"></i></button></td>
</tr>
