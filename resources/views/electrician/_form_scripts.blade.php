<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@include('partials.address-scripts')
<script>
  $(function () {
    // Approved needs the date of application; Disapproved needs the reason.
    const showStatusFields = function () {
      const applicationStatus = $('#application_status').val();
      const isApproved = applicationStatus === '{{ \App\Models\Electrician::STATUS_APPROVED }}';
      const isDisapproved = applicationStatus === '{{ \App\Models\Electrician::STATUS_DISAPPROVED }}';
      $('#date_of_application_col').toggleClass('d-none', ! isApproved);
      $('#date_of_application').prop('required', isApproved);
      $('#application_remarks_col').toggleClass('d-none', ! isDisapproved);
      $('#application_remarks').prop('required', isDisapproved);
    };
    $('#application_status').on('change', showStatusFields);
    showStatusFields();

    // License sections open when their switch is on.
    const showLicenseFields = function (toggle) {
      const $fields = $($(toggle).data('target'));
      $fields.toggleClass('d-none', ! toggle.checked);
      $fields.find('input[data-required="1"]').prop('required', toggle.checked);
    };
    $('.license-toggle').on('change', function () { showLicenseFields(this); }).each(function () { showLicenseFields(this); });

    // Educational background rows.
    const schoolRowTemplate = document.getElementById('school_row_template').innerHTML;
    let nextSchoolIndex = $('#educational_backgrounds tbody tr').length;
    const showEmptyNote = function () {
      $('#no_schools').toggleClass('d-none', $('#educational_backgrounds tbody tr').length > 0);
    };
    $('#add_school').on('click', function () {
      $('#educational_backgrounds tbody').append(schoolRowTemplate.replaceAll('__INDEX__', nextSchoolIndex++));
      showEmptyNote();
    });
    $(document).on('click', '.remove-school', function () {
      $(this).closest('tr').remove();
      showEmptyNote();
    });

    // Account search (Billing); picking an account fills the membership OR and date.
    $('#electric_service_details').select2({
      placeholder: 'Search account number',
      ajax: {
        url: "{{ route('fetchAllAccounts') }}",
        dataType: 'json',
        delay: 250,
        data: function (params) {
          return { search: params.term, page: params.page || 1 };
        },
        cache: true,
      },
    }).on('select2:select', function (event) {
      $('#membership_or').val(event.params.data.or_no || '');
      $('#membership_date').val(event.params.data.or_no_date || '');
    });
  });
</script>
