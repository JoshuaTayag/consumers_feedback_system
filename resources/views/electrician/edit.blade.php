@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  @php($status = $electrician->statusLabel())
  <x-form.page-header icon="fa-helmet-safety" title="Edit Electrician Application" :back-url="route('electrician.index')">
    <span class="fw-bold text-danger">Application No. {{ $electrician->control_number }}</span>
    <span class="badge bg-{{ $status['tone'] }} {{ $status['tone'] === 'warning' ? 'text-dark' : '' }}">{{ $status['label'] }}</span>
  </x-form.page-header>

  <form action="{{ route('electrician.update', $electrician) }}" method="POST">
    @csrf
    @method('PUT')
    @include('electrician._form')
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-save me-1"></i> Save Changes</button>
    </div>
  </form>

  <template id="school_row_template">
    @include('electrician._school_row', ['rowIndex' => '__INDEX__', 'educationalBackground' => []])
  </template>
</div>
@endsection

@section('script')
  @include('electrician._form_scripts')
@endsection

@section('style')
  @include('electrician._form_styles')
@endsection
