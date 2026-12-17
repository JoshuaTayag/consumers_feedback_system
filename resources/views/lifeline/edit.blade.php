@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-hand-holding-heart" title="Edit Lifeline Application" :back-url="route('lifeline.index')"
                      :subtitle="'Control No. '.$lifeline->control_no" />

  <form action="{{ route('lifeline.update', $lifeline) }}" method="POST">
    @csrf
    @method('PUT')
    @include('lifeline._form')
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-check me-1"></i> Update Application</button>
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
