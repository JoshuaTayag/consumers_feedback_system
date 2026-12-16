@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-exclamation-circle" title="New Electrician Complaint" :back-url="route('electricianComplaintIndex')"
                      subtitle="The complaint no. is given when the record is saved." />

  <form action="{{ route('electricianComplaintStore') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @include('electrician.complaint._form')
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-check me-1"></i> Save Complaint</button>
    </div>
  </form>
</div>
@endsection

@section('script')
  @include('electrician.complaint._form_scripts')
@endsection

@section('style')
  @include('electrician._form_styles')
@endsection
