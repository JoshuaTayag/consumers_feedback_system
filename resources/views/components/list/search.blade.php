{{-- Search box for list pages. Extra filters go in the slot, one column each. --}}
@props(['action', 'value' => '', 'placeholder' => 'Search', 'name' => 'search', 'clearUrl' => null, 'isFiltered' => false])

<form method="GET" action="{{ $action }}" {{ $attributes->class(['row g-2']) }}>
  <div class="col-12 col-md-7 col-lg-6">
    <div class="input-group">
      <span class="input-group-text"><i class="fas fa-search"></i></span>
      <input type="text" class="form-control" name="{{ $name }}" value="{{ $value }}" placeholder="{{ $placeholder }}" aria-label="Search">
      <button class="btn btn-outline-secondary" type="submit">Search</button>
    </div>
  </div>

  {{ $slot }}

  @if ($isFiltered && $clearUrl)
    <div class="col-4 col-md-2">
      <a href="{{ $clearUrl }}" class="btn btn-outline-danger w-100"><i class="fas fa-times"></i> Clear</a>
    </div>
  @endif
</form>
