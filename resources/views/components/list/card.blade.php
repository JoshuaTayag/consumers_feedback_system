{{-- Shared card for list pages: title and buttons in the header, then filters, the table and the page links. --}}
@props(['title', 'icon' => null, 'paginator' => null])

<div {{ $attributes->class(['card shadow-sm list-card']) }}>
  <div class="card-header list-card-header">
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
      <h4 class="list-card-title mb-0">@if ($icon)<i class="fas {{ $icon }} me-1"></i> @endif{{ $title }}</h4>
      @isset($actions)
        <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
      @endisset
    </div>
  </div>

  <div class="card-body">
    @isset($filters)
      <div class="list-card-filters">{{ $filters }}</div>
    @endisset

    {{ $slot }}

    @if ($paginator && $paginator->hasPages())
      <div class="list-card-footer" id="pagination">{{ $paginator->links() }}</div>
    @endif
  </div>
</div>
