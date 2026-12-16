@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-helmet-safety" title="New Electrician Application" :back-url="route('electrician.index')"
                      subtitle="The application no. is given when the record is saved." />

  <form action="{{ route('electrician.store') }}" method="POST">
    @csrf
    @include('electrician._form')
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-check me-1"></i> Save Application</button>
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
