<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
  $(function () {
    $('#attendees').select2({
      placeholder: 'Search electricians',
      ajax: {
        url: "{{ route('fetchElectricians') }}",
        dataType: 'json',
        delay: 250,
        data: function (params) {
          return { search: params.term, page: params.page || 1 };
        },
        cache: true,
      },
    });
  });
</script>
