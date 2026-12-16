<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@include('partials.address-scripts')
<script>
  $(function () {
    $('#electrician').select2({ placeholder: 'Choose...' });

    // "Others" needs a description.
    const showOtherNature = function () {
      const isOther = $('#nature_of_complaint').val() === '{{ \App\Models\BarangayElectrician\ElectricianComplaint::OTHER_NATURE }}';
      $('#other_complaint_col').toggleClass('d-none', ! isOther);
      $('#other_complaint').prop('required', isOther);
    };

    // Suspension needs the from/to dates; Revocation needs the revocation date.
    const showSanctionDates = function () {
      const sanctionType = $('#sanction_type').val();
      const isSuspension = sanctionType === '{{ \App\Models\BarangayElectrician\ElectricianComplaint::SANCTION_SUSPENSION }}';
      const isRevocation = sanctionType === '{{ \App\Models\BarangayElectrician\ElectricianComplaint::SANCTION_REVOCATION }}';
      $('.suspension-field').toggleClass('d-none', ! isSuspension);
      $('#suspension_from, #suspension_to').prop('required', isSuspension);
      $('#revocation_date_col').toggleClass('d-none', ! isRevocation);
      $('#revocation_date').prop('required', isRevocation);
    };

    // Un-Resolved needs an explanation.
    const showStatusExplanation = function () {
      const isUnresolved = $('#status_of_complaint').val() === '{{ \App\Models\BarangayElectrician\ElectricianComplaint::STATUS_UNRESOLVED }}';
      $('#status_explanation_col').toggleClass('d-none', ! isUnresolved);
      $('#status_explanation').prop('required', isUnresolved);
    };

    $('#nature_of_complaint').on('change', showOtherNature);
    $('#sanction_type').on('change', showSanctionDates);
    $('#status_of_complaint').on('change', showStatusExplanation);
    showOtherNature();
    showSanctionDates();
    showStatusExplanation();
  });
</script>
