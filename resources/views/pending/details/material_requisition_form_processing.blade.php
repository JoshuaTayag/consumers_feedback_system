{{-- CETD processing of an approved MRF: step 1 sets the request type, step 2 assigns WO/MRV/SERIV. --}}
@php
  $isRequestTypeStep = $processingStep === \App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService::PROCESSING_STEP_REQUEST_TYPE;
  $constructionWorkOrderType = \App\Http\Requests\MaterialRequisitionForm\ProcessMaterialRequisitionFormRequest::REQUEST_TYPE_CONSTRUCTION_WORK_ORDER;
@endphp
@if ($materialRequisitionForm)
  <div class="container-fluid px-0">
    <div class="card border-0">
      <div class="card-header bg-light">
        <h5 class="mb-0"><i class="fas fa-cogs me-2 text-primary"></i>Process MRF — {{ $isRequestTypeStep ? 'Step 1: Request Type' : 'Step 2: WO / MRV / SERIV' }}</h5>
      </div>
      <div class="card-body px-2 px-md-3">
        @include('pending.details.partials.material_requisition_form_summary')

        <h6 class="mt-4"><i class="fas fa-list me-2"></i>Items:</h6>
        <div class="table-responsive">
          <table class="table table-sm table-bordered align-middle">
            <thead class="table-dark">
              <tr>
                <th>NEA Code</th>
                <th>Description</th>
                <th class="text-end">Quantity</th>
                <th class="text-end">Unit Cost</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($materialRequisitionForm->items as $requisitionItem)
                <tr>
                  <td class="text-nowrap">{{ $requisitionItem->nea_code }}</td>
                  <td>{{ $requisitionItem->item?->description ?? 'N/A' }}</td>
                  <td class="text-end">{{ $requisitionItem->quantity }}</td>
                  <td class="text-end">{{ number_format((float) $requisitionItem->unit_cost, 2) }}</td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-center text-muted">No items.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if ($canProcess)
          <form id="mrfProcessForm" class="border rounded p-3 bg-light mt-3" data-process-url="{{ route('material-requisition-form.process', $materialRequisitionForm) }}">
            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label for="process_req_type" class="form-label mb-1">Request Type @if ($isRequestTypeStep)<span class="text-danger">*</span>@endif</label>
                @if ($isRequestTypeStep)
                  <select id="process_req_type" name="req_type" class="form-select" required>
                    <option value="">Choose...</option>
                    @foreach (config('constants.mer_request_type') as $requestType)
                      <option value="{{ $requestType['id'] }}">{{ $requestType['name'] }}</option>
                    @endforeach
                  </select>
                @else
                  <input type="text" id="process_req_type" class="form-control" value="{{ $materialRequisitionForm->requestTypeName() }}" disabled>
                @endif
              </div>
              <div class="col-12 col-md-6">
                <label for="process_wo_no" class="form-label mb-1">WO No.</label>
                <input type="text" id="process_wo_no" name="wo_no" class="form-control" maxlength="50" value="{{ $materialRequisitionForm->with_wo }}" @disabled($isRequestTypeStep)>
                @if ($isRequestTypeStep)
                  <small class="text-muted">Required for Construction Work Order.</small>
                @endif
              </div>
              @unless ($isRequestTypeStep)
                <div class="col-12 col-md-6">
                  <label for="process_mrvs" class="form-label mb-1">MRV No.</label>
                  <select id="process_mrvs" name="mrvs[]" class="form-select" multiple data-search-url="{{ route('fetchMrvs') }}"></select>
                </div>
                <div class="col-12 col-md-6">
                  <label for="process_serivs" class="form-label mb-1">SERIV No.</label>
                  <select id="process_serivs" name="serivs[]" class="form-select" multiple data-search-url="{{ route('fetchSerivs') }}"></select>
                </div>
                <div class="col-12">
                  <small class="text-muted"><i class="fas fa-info-circle"></i> The MRF stays on your Pending list until at least one MRV or SERIV is assigned.</small>
                </div>
              @endunless
              <div class="col-12">
                <label for="process_cetd_remarks" class="form-label mb-1">Remarks</label>
                <textarea id="process_cetd_remarks" name="cetd_remarks" class="form-control" rows="2" maxlength="1000">{{ $materialRequisitionForm->cetd_remarks }}</textarea>
              </div>
              <div class="col-12 d-grid d-md-flex justify-content-md-end">
                <button type="submit" class="btn btn-success"><i class="fas fa-save me-1"></i> {{ $isRequestTypeStep ? 'Save Request Type' : 'Save' }}</button>
              </div>
            </div>
          </form>

          <script>
          (function () {
            const processForm = $('#mrfProcessForm');
            const workOrderInput = $('#process_wo_no');

            @if ($isRequestTypeStep)
              $('#process_req_type').on('change', function () {
                const needsWorkOrder = String(this.value) === '{{ $constructionWorkOrderType }}';
                workOrderInput.prop('disabled', !needsWorkOrder).prop('required', needsWorkOrder);
                if (!needsWorkOrder) {
                  workOrderInput.val('');
                }
              });
            @else
              $('#process_mrvs, #process_serivs').each(function () {
                const numberSelect = $(this);
                numberSelect.select2({
                  width: '100%',
                  dropdownParent: $('#detailsModal'),
                  placeholder: 'Search number...',
                  ajax: {
                    url: numberSelect.data('search-url'),
                    dataType: 'json',
                    delay: 250,
                    data: function (params) { return { search: params.term, page: params.page }; },
                    processResults: function (results, params) {
                      params.page = params.page || 1;
                      return {
                        results: results.data.map(function (document) { return { id: document.id, text: document.id }; }),
                        pagination: { more: results.last_page != params.page }
                      };
                    },
                    cache: true
                  }
                });
              });
            @endif

            processForm.on('submit', function (event) {
              event.preventDefault();
              if (!this.checkValidity()) {
                this.reportValidity();
                return;
              }

              const formValues = new FormData(this);
              formValues.append('_method', 'PUT');

              Swal.fire({ title: 'Saving...', allowOutsideClick: false, showConfirmButton: false, willOpen: () => Swal.showLoading() });

              fetch(processForm.data('process-url'), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formValues
              })
                .then(function (response) { return response.json().then(function (body) { return { ok: response.ok, body: body }; }); })
                .then(function (result) {
                  if (!result.ok) {
                    const errors = result.body.errors ? Object.values(result.body.errors).flat().join(' ') : result.body.message;
                    throw new Error(errors || 'Could not save. Please try again.');
                  }
                  return Swal.fire({ icon: 'success', title: 'Saved', text: result.body.message }).then(function () { window.location.reload(); });
                })
                .catch(function (error) {
                  Swal.fire({ icon: 'error', title: 'Not saved', text: error.message });
                });
            });
          })();
          </script>
        @elseif ($pending->isWaiting())
          <div class="alert alert-warning mt-3 mb-0">
            <i class="fas fa-lock me-1"></i> You cannot process this MRF: it needs the material-requisition-form-process permission and your user set as the MRF processor for this step.
          </div>
        @else
          <div class="alert alert-success mt-3 mb-0"><i class="fas fa-check-circle me-1"></i> This step is done.</div>
        @endif

        <div class="text-end mt-3">
          <a href="{{ route('material-requisition-form.edit', $materialRequisitionForm->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-external-link-alt me-1"></i> Open MRF
          </a>
        </div>
      </div>
    </div>
  </div>
@else
  @include('pending.details.not_found')
@endif
