@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-hand-holding-heart" title="New Lifeline Application" :back-url="route('lifeline.index')"
                      subtitle="The control no. is given when the record is saved." />

  <form action="{{ route('lifeline.store') }}" method="POST">
    @csrf
    @include('lifeline._form')
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-check me-1"></i> Save Application</button>
    </div>
  </form>
</div>
@endsection

@section('script')
  @include('lifeline._form_scripts')
@endsection

@section('style')
  @include('lifeline._form_styles')
@endsection
