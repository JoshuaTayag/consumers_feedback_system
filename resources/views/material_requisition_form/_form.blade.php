{{--
  MRF fields, shared by the create page and the MRF page.
  $materialRequisitionForm is null when creating; $isEditable turns the fields on or off.
--}}
@php
  $selectedApproverId = old('approved_by', $materialRequisitionForm?->approved_id);
  $selectedAreaId = old('area_id', $materialRequisitionForm?->area_id);
  $selectedSubstationId = old('substation', $materialRequisitionForm?->substation_id);
@endphp

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-clipboard-list me-2"></i>Request Details</div>
  <div class="card-body">
<div class="row g-3">
  <div class="col-12 col-lg-6">
    <label for="project_name" class="form-label ui-label">Project Name <span class="text-danger">*</span></label>
    <input type="text" class="form-control" id="project_name" name="project_name" maxlength="255"
           value="{{ old('project_name', $materialRequisitionForm?->project_name) }}" required @disabled(! $isEditable)>
  </div>
  <div class="col-12 col-md-6 col-lg-3">
    <label class="form-label ui-label">Requested By</label>
    <input type="text" class="form-control" value="{{ $materialRequisitionForm?->requested_name ?? auth()->user()->name }}" disabled>
  </div>
  <div class="col-12 col-md-6 col-lg-3">
    <label for="approved_by" class="form-label ui-label">Approved By <span class="text-danger">*</span></label>
    <select id="approved_by" class="form-select" name="approved_by" required @disabled(! $isEditable)>
      <option value="">Choose approver...</option>
      @foreach ($approverOptions as $approverOption)
        <option value="{{ $approverOption->id }}" @selected((int) $selectedApproverId === $approverOption->id)>
          {{ $approverOption->name }}{{ $approverOption->roles->isNotEmpty() ? ' | '.$approverOption->roles->first()->name : '' }}
        </option>
      @endforeach
    </select>
  </div>

  <div class="col-12 col-md-6 col-lg-3">
    <label for="area" class="form-label ui-label">Area <span class="text-danger">*</span></label>
    <select id="area" class="form-select" name="area_id" required @disabled(! $isEditable)>
      <option value="">Choose...</option>
      @foreach (config('constants.area_id') as $area)
        <option value="{{ $area['id'] }}" @selected((int) $selectedAreaId === $area['id'])>{{ $area['name'] }}</option>
      @endforeach
    </select>
  </div>
  <div class="col-12 col-md-6 col-lg-3">
    <label for="district" class="form-label ui-label">District <span class="text-danger">*</span></label>
    <select id="district" class="form-select" name="district" required @disabled(! $isEditable)>
      <option value="">Choose...</option>
      @foreach ($districts as $district)
        <option value="{{ $district->id }}" @selected((int) old('district', $materialRequisitionForm?->district_id) === $district->id)>{{ $district->district_name }}</option>
      @endforeach
    </select>
  </div>
  <div class="col-12 col-md-6 col-lg-3">
    <label for="municipality" class="form-label ui-label">Municipality <span class="text-danger">*</span></label>
    <select id="municipality" class="form-select" name="municipality" required @disabled(! $isEditable)
            data-selected="{{ old('municipality', $materialRequisitionForm?->municipality_id) }}">
      @if ($materialRequisitionForm?->municipality)
        <option value="{{ $materialRequisitionForm->municipality_id }}" selected>{{ $materialRequisitionForm->municipality->municipality_name }}</option>
      @else
        <option value="">Choose...</option>
      @endif
    </select>
  </div>
  <div class="col-12 col-md-6 col-lg-3">
    <label for="barangay" class="form-label ui-label">Barangay</label>
    <select id="barangay" class="form-select" name="barangay" @disabled(! $isEditable)
            data-selected="{{ old('barangay', $materialRequisitionForm?->barangay_id) }}">
      @if ($materialRequisitionForm?->barangay)
        <option value="{{ $materialRequisitionForm->barangay_id }}" selected>{{ $materialRequisitionForm->barangay->barangay_name }}</option>
      @else
        <option value="">Choose...</option>
      @endif
    </select>
  </div>
  <div class="col-12 col-md-6 col-lg-4">
    <label for="sitio" class="form-label ui-label">Sitio</label>
    <input type="text" class="form-control" id="sitio" name="sitio" maxlength="255"
           value="{{ old('sitio', $materialRequisitionForm?->sitio) }}" @disabled(! $isEditable)>
  </div>
  <div class="col-12 col-md-6 col-lg-4">
    <label for="substation" class="form-label ui-label">Substation</label>
    <select id="substation" class="form-select" name="substation" @disabled(! $isEditable)>
      <option value="">Choose...</option>
      @foreach (config('constants.substations') as $substation)
        <option value="{{ $substation['id'] }}" @selected((int) $selectedSubstationId === $substation['id'])>{{ $substation['name'] }}</option>
      @endforeach
    </select>
  </div>
  <div class="col-12 col-md-6 col-lg-4">
    <label for="feeder" class="form-label ui-label">Feeder</label>
    <select id="feeder" class="form-select" name="feeder" @disabled(! $isEditable)
            data-selected="{{ old('feeder', $materialRequisitionForm?->feeder_id) }}">
      <option value="">Choose...</option>
    </select>
  </div>

  @if ($isEditable)
    <div class="col-12 col-lg-6">
      <label for="image_path" class="form-label ui-label">
        Upload Images (maximum of {{ \App\Http\Requests\MaterialRequisitionForm\MaterialRequisitionFormRequest::MAX_IMAGES }})
        @if ($materialRequisitionForm === null)
          <span class="text-danger">*</span>
        @else
          <small class="text-muted">— new images replace the current ones</small>
        @endif
      </label>
      <input type="file" class="form-control" id="image_path" name="image_path[]" accept="image/*" multiple @required($materialRequisitionForm === null)>
    </div>
  @endif

  <div class="col-12">
    <label for="remarks" class="form-label ui-label">Remarks</label>
    <textarea class="form-control" name="remarks" id="remarks" rows="2" maxlength="1000" @disabled(! $isEditable)>{{ old('remarks', $materialRequisitionForm?->remarks) }}</textarea>
  </div>
</div>

  </div>
</div>

<div class="card ui-card mb-3">
  <div class="card-header ui-card-header"><i class="fas fa-boxes me-2"></i>Items</div>
  <div class="card-body">
    @if ($isEditable)
      <div class="row g-2 align-items-end mb-3">
        <div class="col-12 col-md-5">
          <label for="structure" class="form-label ui-label">Add a structure's items</label>
          <div class="input-group">
            <select id="structure" class="form-select">
              <option value="">Choose structure...</option>
              @foreach ($structures as $structure)
                <option value="{{ $structure->id }}">{{ $structure->structure_code }}</option>
              @endforeach
            </select>
            <button type="button" id="add_structure" class="btn btn-success" title="Add structure items"><i class="fa fa-plus"></i></button>
          </div>
        </div>
        <div class="col-12 col-md-7">
          <label for="item" class="form-label ui-label">Add one item <small class="text-muted">(search by description; case sensitive)</small></label>
          <div class="d-flex gap-2">
            <div class="flex-grow-1 min-w-0">
              <select id="item" class="form-select w-100"></select>
            </div>
            <button type="button" id="add_item" class="btn btn-success" title="Add item"><i class="fa fa-plus"></i></button>
          </div>
        </div>
      </div>
    @endif

    @error('items')
      <div class="alert alert-danger py-2">{{ $message }}</div>
    @enderror

    <div class="table-responsive">
      <table class="table table-bordered table-sm align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Code</th>
            <th>Description</th>
            <th class="d-none d-md-table-cell">Unit</th>
            <th class="text-end text-nowrap">Unit Cost</th>
            <th class="text-end">Qty</th>
            @if ($materialRequisitionForm?->hasLiquidation())
              <th class="text-end text-nowrap">Qty Used</th>
            @endif
            <th class="text-end">Amount</th>
            @if ($isEditable)
              <th class="text-center" style="width: 1%;"></th>
            @endif
          </tr>
        </thead>
        <tbody id="requisition_item_rows">
          @include('material_requisition_form._item_rows', $materialRequisitionForm?->hasLiquidation() ? ['showUsedQuantity' => true] : [])
        </tbody>
      </table>
    </div>
  </div>
</div>
