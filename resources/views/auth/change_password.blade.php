@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-key" title="Change Password" :back-url="route('home')" subtitle="{{ auth()->user()->email }}" />

  @if ($errors->any())
    <div class="alert alert-danger">
      <strong>Please check the form.</strong>
      <ul class="mb-0 mt-1">
        @foreach ($errors->all() as $errorMessage)
          <li>{{ $errorMessage }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ route('changePassword') }}">
    @csrf
    @method('PUT')
    <div class="card ui-card mb-3">
      <div class="card-header ui-card-header"><i class="fas fa-lock me-2"></i>Password</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12 col-md-4">
            <label for="current_password" class="form-label ui-label">Current Password <span class="text-danger">*</span></label>
            <input type="password" class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password" autocomplete="current-password" required>
          </div>
          <div class="col-12 col-md-4">
            <label for="password" class="form-label ui-label">New Password <span class="text-danger">*</span></label>
            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" minlength="8" autocomplete="new-password" required>
            <small class="text-muted">At least 8 characters.</small>
          </div>
          <div class="col-12 col-md-4">
            <label for="password_confirmation" class="form-label ui-label">Confirm New Password <span class="text-danger">*</span></label>
            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" required>
          </div>
        </div>
      </div>
    </div>
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-check me-1"></i> Change Password</button>
    </div>
  </form>
</div>
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
@endsection
