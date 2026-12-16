{{-- An MCRT or MST from Prism: $document is null when none was picked; $title names it. --}}
<div class="card ui-card h-100">
  <div class="card-header ui-card-header"><i class="fas {{ $icon ?? 'fa-file-alt' }} me-2"></i>{{ $title }}</div>
  <div class="card-body">
    @if ($document)
      <div class="row g-3 mb-3">
        <div class="col-6 col-md-3"><div class="ui-label">No.</div><div>{{ $document['number'] }}</div></div>
        <div class="col-6 col-md-3"><div class="ui-label">Date</div><div>{{ $document['date'] ? \Carbon\Carbon::parse($document['date'])->format('M d, Y') : '—' }}</div></div>
        <div class="col-12 col-md-6"><div class="ui-label">Returned By</div><div>{{ $document['returned_by'] ?? '—' }}</div></div>
        <div class="col-12"><div class="ui-label">Note</div><div>{{ $document['note'] ?: '—' }}</div></div>
      </div>
      <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle mb-0">
          <thead class="table-light">
            <tr><th>NEA Code</th><th>Description</th><th class="text-end">Qty</th></tr>
          </thead>
          <tbody>
            @forelse ($document['items'] as $documentItem)
              <tr>
                <td class="text-nowrap">{{ $documentItem['code'] }}</td>
                <td>{{ $documentItem['description'] }}</td>
                <td class="text-end">{{ $documentItem['quantity'] }}</td>
              </tr>
            @empty
              <tr><td colspan="3" class="text-center text-muted">No items.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @else
      <p class="text-muted mb-0">None.</p>
    @endif
  </div>
</div>
