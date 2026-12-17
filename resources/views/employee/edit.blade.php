@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-id-badge" title="Edit Employee" :back-url="route('employee.index')" />

  <form action="{{ route('employee.update', $employee) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('employee._form')
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-check me-1"></i> Save Changes</button>
    </div>
  </form>
</div>
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
@endsection
