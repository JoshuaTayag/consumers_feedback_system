@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-user-edit" title="Edit User" :back-url="route('users.index')">
    @if ($user->trashed())
      <span class="badge bg-danger">Deactivated: this user cannot log in</span>
    @endif
  </x-form.page-header>

  <form action="{{ route('userUpdate', $user) }}" method="POST" autocomplete="off">
    @csrf
    @method('PUT')
    @include('users._form')
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-check me-1"></i> Save Changes</button>
    </div>
  </form>
</div>
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
@endsection
