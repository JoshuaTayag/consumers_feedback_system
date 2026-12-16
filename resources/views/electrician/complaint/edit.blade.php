@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-exclamation-circle" title="Edit Electrician Complaint" :back-url="route('electricianComplaintIndex')">
    <span class="fw-bold text-danger">Complaint No. {{ $electricianComplaint->control_number }}</span>
  </x-form.page-header>

  <form action="{{ route('electricianComplaintUpdate', $electricianComplaint) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('electrician.complaint._form')
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-save me-1"></i> Save Changes</button>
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
