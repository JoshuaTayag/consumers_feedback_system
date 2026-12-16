@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  @include('material_requisition_form._page_header', [
    'icon' => 'fa-dolly',
    'title' => 'Create Material/Equipment Request',
    'subtitle' => 'Fill in the project details and add the items you need.',
  ])

  <form action="{{ route('material-requisition-form.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @include('material_requisition_form._form', [
      'materialRequisitionForm' => null,
      'isEditable' => true,
      'requisitionItems' => $draftItems,
    ])
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fa fa-paper-plane me-1"></i> Submit Request</button>
    </div>
  </form>
</div>
@endsection

@section('script')
  @include('material_requisition_form._form_scripts', ['materialRequisitionForm' => null, 'isEditable' => true])
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
  <link rel="stylesheet" href="{{ asset('css/change-meter-dashboard.css') }}">
  @include('material_requisition_form._styles')
@endsection
