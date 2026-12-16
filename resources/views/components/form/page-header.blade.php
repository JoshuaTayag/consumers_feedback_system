{{-- Header for form and detail pages: icon + title, optional subtitle and badges, and a Back to List button. --}}
@props(['icon', 'title', 'subtitle' => null, 'backUrl'])

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div class="min-w-0">
    <h4 class="ui-form-title mb-1"><i class="fas {{ $icon }} me-2"></i>{{ $title }}</h4>
    @if ($slot->isNotEmpty())
      <div class="d-flex flex-wrap align-items-center gap-2">{{ $slot }}</div>
    @endif
    @if ($subtitle)
      <small class="text-muted">{{ $subtitle }}</small>
    @endif
  </div>
  <a class="btn btn-sm btn-outline-secondary" href="{{ $backUrl }}">
    <i class="fas fa-arrow-left me-1"></i> Back to List
  </a>
</div>
