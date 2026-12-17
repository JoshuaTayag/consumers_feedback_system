@extends('layouts.app')

@section('content')
<div class="container">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
      <h4 class="mb-0">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ auth()->user()->name }}</h4>
      <small class="text-muted">{{ now()->format('l, F j, Y') }}</small>
    </div>
  </div>

  {{-- Needs your action --}}
  <h6 class="home-section-title">Needs your action</h6>
  <div class="row g-3 mb-4">
    @foreach ($dashboardCards as $dashboardCard)
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100 home-card">
          <div class="card-header list-card-header py-2">
            <span class="list-card-title fw-semibold"><i class="fas {{ $dashboardCard['icon'] }} me-1"></i> {{ $dashboardCard['title'] }}</span>
          </div>
          <div class="list-group list-group-flush">
            @forelse ($dashboardCard['items'] as $cardItem)
              <a href="{{ $cardItem['url'] }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                <span>{{ $cardItem['label'] }}</span>
                <span class="badge rounded-pill {{ $cardItem['count'] > 0 ? 'bg-'.$cardItem['tone'] : 'bg-light text-muted border' }} {{ $cardItem['count'] > 0 && in_array($cardItem['tone'], ['warning', 'info'], true) ? 'text-dark' : '' }} fs-6">
                  {{ number_format($cardItem['count']) }}
                </span>
              </a>
            @empty
              <div class="list-group-item text-muted">Nothing to show.</div>
            @endforelse
          </div>
        </div>
      </div>
    @endforeach
  </div>

  {{-- Shortcuts --}}
  @foreach ($menuSections as $menuSection)
    <h6 class="home-section-title"><i class="fas {{ $menuSection->icon }} me-1"></i> {{ $menuSection->label }}</h6>
    <div class="row g-2 mb-4">
      @foreach ($menuSection->groups as $menuGroup)
        @foreach ($menuGroup->items as $menuItem)
          <div class="col-6 col-md-4 col-lg-3 col-xxl-2">
            <a href="{{ $menuItem->url() }}" class="card shadow-sm h-100 text-decoration-none home-tile">
              <div class="card-body d-flex align-items-center gap-3 py-3">
                <span class="home-tile-icon"><i class="fas {{ $menuItem->icon }}"></i></span>
                <span class="min-w-0">
                  <span class="d-block fw-semibold text-body">{{ $menuGroup->title && $menuGroup->title !== $menuItem->label ? $menuGroup->title.': ' : '' }}{{ $menuItem->label }}</span>
                  @if ($menuItem->description)
                    <small class="d-none d-sm-block text-muted">{{ $menuItem->description }}</small>
                  @endif
                </span>
              </div>
            </a>
          </div>
        @endforeach
      @endforeach
    </div>
  @endforeach
</div>
@endsection

@section('style')
<style>
  .home-section-title { text-transform: uppercase; letter-spacing: .04em; font-size: .8rem; font-weight: 700; color: #64748b; margin-bottom: .6rem; }
  .home-tile { transition: transform .12s ease, box-shadow .12s ease; border: 1px solid #e2e8f0; }
  .home-tile:hover, .home-tile:focus { transform: translateY(-2px); box-shadow: 0 .4rem 1rem rgba(8, 145, 178, .15) !important; }
  .home-tile-icon { flex: 0 0 2.5rem; height: 2.5rem; border-radius: .6rem; display: inline-flex; align-items: center; justify-content: center; background: #ecfeff; color: #0e7490; font-size: 1.1rem; }
  [data-theme="dark"] .home-section-title { color: #94a3b8; }
  [data-theme="dark"] .home-tile { border-color: #334155; }
  [data-theme="dark"] .home-tile-icon { background: #16333d; color: #67e8f9; }
</style>
@endsection
