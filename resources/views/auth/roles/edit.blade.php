@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-user-shield" title="Edit Role" :back-url="route('roles.index')" />

  <form action="{{ route('roles.update', $role) }}" method="POST">
    @csrf
    @method('PUT')
    @include('auth.roles._form')
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-check me-1"></i> Save Changes</button>
    </div>
  </form>
</div>
@endsection

@section('script')
<script>
  $(function () {
    function refreshGroupCheckbox($group) {
      const $permissions = $group.find('[data-permission]');
      $group.find('[data-select-group]').prop('checked', $permissions.length > 0 && $permissions.filter(':checked').length === $permissions.length);
    }

    function refreshSelectAll() {
      const $permissions = $('[data-permission]');
      $('#select_all_permissions').prop('checked', $permissions.length > 0 && $permissions.filter(':checked').length === $permissions.length);
    }

    $('[data-permission-group]').each(function () { refreshGroupCheckbox($(this)); });
    refreshSelectAll();

    $('#select_all_permissions').on('change', function () {
      $('[data-permission], [data-select-group]').prop('checked', this.checked);
    });

    $('[data-select-group]').on('change', function () {
      $(this).closest('[data-permission-group]').find('[data-permission]').prop('checked', this.checked);
      refreshSelectAll();
    });

    $('[data-permission]').on('change', function () {
      refreshGroupCheckbox($(this).closest('[data-permission-group]'));
      refreshSelectAll();
    });
  });
</script>
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
@endsection
