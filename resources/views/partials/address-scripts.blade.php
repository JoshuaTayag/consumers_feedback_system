{{-- Reloads the municipality and barangay lists of partials/address-fields when the parent changes. --}}
<script>
  $(function () {
    const fillOptions = function ($select, records, nameField) {
      $select.html('<option value="">Choose...</option>');
      $.each(records, function (index, record) {
        $select.append($('<option>', { value: record.id, text: record[nameField] }));
      });
    };

    $('#district').on('change', function () {
      fillOptions($('#municipality'), [], 'municipality_name');
      fillOptions($('#barangay'), [], 'barangay_name');
      if (! this.value) {
        return;
      }
      $.post("{{ url('api/fetch-municipalities') }}", { district_id: this.value, _token: '{{ csrf_token() }}' }, function (response) {
        fillOptions($('#municipality'), response.municipalities, 'municipality_name');
      }, 'json');
    });

    $('#municipality').on('change', function () {
      fillOptions($('#barangay'), [], 'barangay_name');
      if (! this.value) {
        return;
      }
      $.post("{{ url('api/fetch-barangays') }}", { municipality_id: this.value, _token: '{{ csrf_token() }}' }, function (response) {
        fillOptions($('#barangay'), response.barangays, 'barangay_name');
      }, 'json');
    });
  });
</script>
