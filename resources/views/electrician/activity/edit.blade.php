@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-calendar-check" title="Edit Activity / Meeting" :back-url="route('electricianActivityIndex')" />

  <form action="{{ route('electricianActivityUpdate', $electricianActivity) }}" method="POST">
    @csrf
    @method('PUT')
    @include('electrician.activity._form')
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-save me-1"></i> Save Changes</button>
    </div>
  </form>
</div>
@endsection

@section('script')
  @include('electrician.activity._form_scripts')
@endsection

@section('style')
  @include('electrician._form_styles')
  <style>
    .select2-container .select2-selection--multiple { min-height: 38px; }
  </style>
@endsection
