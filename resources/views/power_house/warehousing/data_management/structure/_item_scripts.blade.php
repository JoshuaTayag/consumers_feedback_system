{{-- Inline editing of the structure item list. Without a structure the requests change the user's own draft. --}}
<script>$.fn.poshytip = { defaults: null }</script>
<script src="//cdnjs.cloudflare.com/ajax/libs/x-editable/1.5.0/jquery-editable/js/jquery-editable-poshytip.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(function () {
  const structureId = @json($structure?->id);
  const itemRows = $('#structure_item_rows');
  const listOwner = structureId ? { structure_id: structureId } : {};

  $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });
  $.fn.editable.defaults.mode = 'inline';

  const showError = function (response) {
    if (response.status === 422 && response.responseJSON) {
      return Object.values(response.responseJSON.errors).flat().join(' ');
    }
    return 'Could not save. Please refresh the page and try again.';
  };

  // Delegated, so rows added later are editable too.
  itemRows.editable({ selector: '.item-quantity', url: '{{ route('structureUpdateQuantity') }}', params: function (params) { return $.extend(params, listOwner); }, error: showError });
  itemRows.editable({ selector: '.item-unit-cost', url: '{{ route('structureUpdateCost') }}', step: 'any', params: function (params) { return $.extend(params, listOwner); }, error: showError });

  $('#item').select2({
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

  $('#add_item').on('click', function () {
    const prismItemId = $('#item').val();
    if (!prismItemId) {
      return;
    }
    $.post('{{ route('updateStructureItem') }}', $.extend({ item_id: prismItemId }, listOwner))
      .done(function (rowsHtml) { itemRows.html(rowsHtml); });
  });

  itemRows.on('click', '.remove-item', function () {
    $.ajax({
      method: 'DELETE',
      url: '{{ route('structureDeleteItem') }}',
      data: $.extend({ item_id: $(this).data('row-id') }, listOwner)
    }).done(function (rowsHtml) { itemRows.html(rowsHtml); });
  });
});
</script>
