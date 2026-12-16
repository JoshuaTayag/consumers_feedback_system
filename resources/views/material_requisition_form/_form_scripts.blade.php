{{-- Address and feeder dropdowns, and inline editing of the item list. Without an MRF the item requests change the user's own draft. --}}
<script>$.fn.poshytip = { defaults: null }</script>
<script src="//cdnjs.cloudflare.com/ajax/libs/x-editable/1.5.0/jquery-editable/js/jquery-editable-poshytip.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(function () {
  const materialRequisitionFormId = @json($materialRequisitionForm?->id);
  const isEditable = @json($isEditable);
  const feeders = @json(config('constants.feeders'));
  const itemRows = $('#requisition_item_rows');
  const listOwner = materialRequisitionFormId ? { mrf_id: materialRequisitionFormId } : {};

  $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

  // Address dropdowns: districts → municipalities → barangays, keeping the saved value selected.
  const fillSelect = function (select, options, labelKey, selectedValue, placeholder) {
    select.html($('<option>', { value: '', text: placeholder }));
    $.each(options, function (index, option) {
      select.append($('<option>', { value: option.id, text: option[labelKey], selected: String(option.id) === String(selectedValue) }));
    });
  };

  const loadBarangays = function (municipalityId, selectedBarangayId) {
    if (!municipalityId) {
      fillSelect($('#barangay'), [], 'barangay_name', null, 'Choose...');
      return;
    }
    $.post('{{ url('api/fetch-barangays') }}', { municipality_id: municipalityId }, function (response) {
      fillSelect($('#barangay'), response.barangays, 'barangay_name', selectedBarangayId, 'Choose...');
    });
  };

  const loadMunicipalities = function (districtId, selectedMunicipalityId, selectedBarangayId) {
    if (!districtId) {
      fillSelect($('#municipality'), [], 'municipality_name', null, 'Choose...');
      loadBarangays(null);
      return;
    }
    $.post('{{ url('api/fetch-municipalities') }}', { district_id: districtId }, function (response) {
      fillSelect($('#municipality'), response.municipalities, 'municipality_name', selectedMunicipalityId, 'Choose...');
      loadBarangays(selectedMunicipalityId, selectedBarangayId);
    });
  };

  const loadFeeders = function (substationId, selectedFeederId) {
    const substationFeeders = feeders.filter(function (feeder) { return String(feeder.substation_id) === String(substationId); });
    fillSelect($('#feeder'), substationFeeders, 'name', selectedFeederId, 'Choose...');
  };

  loadFeeders($('#substation').val(), $('#feeder').data('selected'));

  if (!isEditable) {
    return;
  }

  if ($('#district').val()) {
    loadMunicipalities($('#district').val(), $('#municipality').data('selected'), $('#barangay').data('selected'));
  }

  $('#district').on('change', function () { loadMunicipalities(this.value, null, null); });
  $('#municipality').on('change', function () { loadBarangays(this.value, null); });
  $('#substation').on('change', function () { loadFeeders(this.value, null); });

  // Item list.
  $.fn.editable.defaults.mode = 'inline';

  const errorMessage = function (response) {
    if (response.status === 422 && response.responseJSON) {
      return Object.values(response.responseJSON.errors).flat().join(' ');
    }
    return 'Could not save. Please refresh the page and try again.';
  };

  const showRequestError = function (response) {
    Swal.fire({ icon: 'error', title: 'Not saved', text: errorMessage(response) });
  };

  // Delegated, so rows added later are editable too.
  itemRows.editable({
    selector: '.item-quantity',
    url: '{{ route('updateItemQuantity') }}',
    params: function (params) { return $.extend(params, listOwner); },
    error: errorMessage
  });

  $('#item').select2({
    width: '100%',
    placeholder: 'Search an item...',
    ajax: {
      url: '{{ route('fetchItems') }}',
      dataType: 'json',
      delay: 250,
      data: function (params) { return { search: params.term, page: params.page }; },
      processResults: function (results, params) {
        params.page = params.page || 1;
        return { results: results.data, pagination: { more: results.last_page != params.page } };
      },
      cache: true
    },
    templateResult: function (item) { return item.loading ? item.text : item.code + ' | ' + item.description; },
    templateSelection: function (item) { return item.id ? item.code + ' | ' + item.description : 'Search an item...'; }
  });

  $('#add_structure').on('click', function () {
    const structureId = $('#structure').val();
    if (!structureId) {
      Swal.fire({ icon: 'info', title: 'Please choose a structure first.' });
      return;
    }
    $.post('{{ route('updateItems') }}', $.extend({ structure_id: structureId }, listOwner))
      .done(function (rowsHtml) { itemRows.html(rowsHtml); })
      .fail(showRequestError);
  });

  $('#add_item').on('click', function () {
    const prismItemId = $('#item').val();
    if (!prismItemId) {
      Swal.fire({ icon: 'info', title: 'Please search and choose an item first.' });
      return;
    }
    $.post('{{ route('updateItem') }}', $.extend({ item_id: prismItemId }, listOwner))
      .done(function (rowsHtml) { itemRows.html(rowsHtml); })
      .fail(showRequestError);
  });

  itemRows.on('click', '.remove-item', function () {
    $.ajax({
      method: 'DELETE',
      url: '{{ route('removeItem') }}',
      data: $.extend({ item_id: $(this).data('row-id') }, listOwner)
    }).done(function (rowsHtml) { itemRows.html(rowsHtml); })
      .fail(showRequestError);
  });
});
</script>
