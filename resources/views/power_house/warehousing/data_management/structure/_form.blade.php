{{-- Shared by create and edit. $structure is null while creating (items are then the user's draft). --}}
<div class="row g-2">
  <div class="col-12 col-md-6 col-lg-3">
    <label for="structure_code" class="form-label mb-1">Structure Code *</label>
    <input type="text" class="form-control @error('structure_code') is-invalid @enderror" id="structure_code" name="structure_code" value="{{ old('structure_code', $structure?->structure_code) }}" required>
    @error('structure_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>
  <div class="col-12 col-md-6 col-lg-2">
    <label for="status" class="form-label mb-1">Status *</label>
    <select id="status" class="form-select @error('status') is-invalid @enderror" name="status" required>
      <option value="{{ \App\Models\DataManagement\Structure::STATUS_ACTIVE }}" @selected((int) old('status', $structure?->status ?? \App\Models\DataManagement\Structure::STATUS_ACTIVE) === \App\Models\DataManagement\Structure::STATUS_ACTIVE)>Active</option>
      <option value="{{ \App\Models\DataManagement\Structure::STATUS_INACTIVE }}" @selected((int) old('status', $structure?->status ?? \App\Models\DataManagement\Structure::STATUS_ACTIVE) === \App\Models\DataManagement\Structure::STATUS_INACTIVE)>Inactive</option>
    </select>
    @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>
  <div class="col-12 col-lg-7">
    <label for="item" class="form-label mb-1">Item</label>
    <div class="d-flex gap-2">
      <div class="flex-grow-1 min-w-0">
        <select class="form-control" id="item" style="width: 100%"></select>
      </div>
      <button type="button" id="add_item" class="btn btn-success" title="Add item"><i class="fa fa-plus"></i></button>
    </div>
  </div>
  <div class="col-12">
    <div class="table-responsive">
      <table class="table table-bordered align-middle mb-0">
        <thead>
          <tr>
            <th>Code</th>
            <th>Description</th>
            <th class="text-nowrap text-end">Current Price</th>
            <th>Quantity</th>
            <th class="text-nowrap">Unit Cost</th>
            <th class="text-center">Action</th>
          </tr>
        </thead>
        <tbody id="structure_item_rows">
          @include('power_house.warehousing.data_management.structure._item_rows')
        </tbody>
      </table>
    </div>
    <small class="text-muted">Current Price is the item's live price in Prism. Click a quantity or unit cost to change it.</small>
  </div>
  <div class="col-12">
    <label for="remarks" class="form-label mb-1">Remarks</label>
    <textarea class="form-control @error('remarks') is-invalid @enderror" name="remarks" id="remarks">{{ old('remarks', $structure?->remarks) }}</textarea>
    @error('remarks') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>
  <div class="col-12">
    <button type="submit" class="btn btn-primary">Submit</button>
  </div>
</div>
