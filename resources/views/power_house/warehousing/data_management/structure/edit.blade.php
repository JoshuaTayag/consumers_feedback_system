@extends('layouts.app')

@section('content')
<div class="container">
  <div class="card">
    <div class="card-header">
      <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <span class="fs-3">Edit Structure</span>
        <a class="btn btn-primary" href="{{ route('structure.index') }}">Back</a>
      </div>
    </div>
    <div class="card-body">
      <form action="{{ route('structure.update', $structure) }}" method="POST">
        @csrf
        @method('PUT')
        @include('power_house.warehousing.data_management.structure._form')
      </form>
    </div>
  </div>
</div>
@endsection

@section('script')
  @include('power_house.warehousing.data_management.structure._item_scripts')
@endsection

@section('style')
<link href="//cdnjs.cloudflare.com/ajax/libs/x-editable/1.5.0/jquery-editable/css/jquery-editable.css" rel="stylesheet"/>
<style>
  .select2-container .select2-selection--single { height: 37px; }
  .min-w-0 { min-width: 0; }
  .editable-click, a.editable-click, a.editable-click:hover { text-decoration: none; border-bottom: solid 1px #00cc0a; }
  .editable-input input { max-width: 8rem; }
</style>
@endsection
