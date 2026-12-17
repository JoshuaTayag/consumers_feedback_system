@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  <x-form.page-header icon="fa-user-plus" title="New User" :back-url="route('users.index')" subtitle="The user can log in right away with this email and password." />

  <form action="{{ route('userStore') }}" method="POST" autocomplete="off">
    @csrf
    @include('users._form')
    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fas fa-check me-1"></i> Save User</button>
    </div>
  </form>
</div>
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
@endsection
