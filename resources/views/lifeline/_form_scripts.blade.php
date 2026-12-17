<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@include('partials.address-scripts')
<script>
  $(function () {
    // Show the fields of the chosen applicant type; hidden fields are not required.
    const showApplicantTypeFields = function () {
      const applicantType = $('.applicant-type:checked').val();
      $('[data-applicant-type]').each(function () {
        const isShown = this.dataset.applicantType === applicantType;
        $(this).toggleClass('d-none', ! isShown);
        $(this).find('[data-required="1"]').prop('required', isShown);
      });
    };
    $('.applicant-type').on('change', showApplicantTypeFields);
    showApplicantTypeFields();

    // Annual income keeps its thousands separators while typing.
    $('#annual_income').on('blur', function () {
      const income = parseFloat(this.value.replace(/,/g, ''));
      if (! isNaN(income)) {
        this.value = income.toLocaleString('en-US', { maximumFractionDigits: 2 });
      }
    });

    $('#electric_service_details').select2({
      placeholder: 'Search account number',
      ajax: {
        url: "{{ route('fetchAccounts') }}",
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
