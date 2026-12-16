@extends('layouts.app')

@section('style')
<style>
/* Mobile-specific enhancements */
@media (max-width: 767.98px) {
    .mobile-card {
        margin-bottom: 1rem;
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        padding: 1rem;
    }
    .mobile-label {
        font-weight: 600;
        color: #6c757d;
        font-size: 0.875rem;
    }
    /* Make SweetAlert responsive */
    .swal2-popup {
        width: 90% !important;
        font-size: 0.9rem !important;
    }
    .swal2-title {
        font-size: 1.3rem !important;
    }
    .swal2-actions {
        flex-direction: column-reverse !important;
        gap: 0.5rem !important;
    }
    .swal2-actions button {
        width: 100% !important;
        margin: 0 !important;
    }
}
</style>
@endsection

@section('content')

<div class="container">
  <x-list.card title="Pending Requests" icon="fa-clock" :paginator="$pendings">
    <x-slot:actions>
      <button type="button" class="btn btn-outline-secondary btn-sm" onclick="refreshPage()"><i class="fas fa-sync-alt"></i> Refresh</button>
    </x-slot:actions>

    <x-slot:filters>
      @php
        $isFiltered = request()->filled('search') || request()->filled('status');
      @endphp
      <x-list.search :action="route('pending.index')" :value="request('search')" placeholder="Transaction, reference no. or requester"
                     :clear-url="route('pending.index')" :is-filtered="$isFiltered">
        <div class="col-8 col-md-3 col-lg-2">
          <select class="form-select" name="status" onchange="this.form.submit()" aria-label="Status">
            <option value="">All status</option>
            <option value="0" @selected(request('status') === '0')>Pending</option>
            <option value="1" @selected(request('status') === '1')>Approved</option>
            <option value="2" @selected(request('status') === '2')>Disapproved</option>
          </select>
        </div>
      </x-list.search>

      @if ($isFiltered)
        <p class="text-muted small mt-2 mb-0">
          {{ $pendings->total() }} {{ Str::plural('result', $pendings->total()) }}
          @if (request()->filled('search')) for "<em>{{ request('search') }}</em>" @endif
          @if (request()->filled('status')) &middot; {{ [0 => 'Pending', 1 => 'Approved', 2 => 'Disapproved'][(int) request('status')] ?? '' }} @endif
        </p>
      @endif
    </x-slot:filters>

                <!-- Desktop Table View -->
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-hover align-middle">
                      <thead>
                        <tr>
                          <th>No.</th>
                          <th>Transaction</th>
                          <th>Reference No.</th>
                          <th>Status</th>
                          <th>Requested By</th>
                          <th class="d-none d-lg-table-cell">Date</th>
                          <th class="text-center">Actions</th>
                        </tr>
                      </thead>
                      <tbody>
                        @forelse($pendings as $pending)
                          <tr>
                            <td>{{ $pendings->firstItem() + $loop->index }}</td>
                            <td>
                                <span class="fw-bold">{{ $pending->transaction }}</span>
                            </td>
                            <td>
                                <span>{{ $pendingSummaries[$pending->id]['reference'] ?? 'N/A' }}</span>
                            </td>
                            <td>
                                @php
                                    $statusValue = (int) $pending->status;
                                    $completesThroughForm = in_array($pending->transaction, $formTransactions, true);
                                    
                                    if ($statusValue === 1) {
                                        $statusClass = 'bg-success';
                                        $statusIcon = 'fas fa-check me-1';
                                        $statusText = $completesThroughForm ? 'Processed' : 'Approved';
                                    } elseif ($statusValue === 2) {
                                        $statusClass = 'bg-danger';
                                        $statusIcon = 'fas fa-times me-1';
                                        $statusText = 'Disapproved';
                                    } else {
                                        $statusClass = 'bg-warning text-dark';
                                        $statusIcon = 'fas fa-clock me-1';
                                        $statusText = 'Pending';
                                    }
                                @endphp
                                <span class="badge {{ $statusClass }}">
                                    <i class="{{ $statusIcon }}"></i>{{ $statusText }}
                                </span>
                            </td>
                            <td>{{ $pendingSummaries[$pending->id]['requester'] ?? 'N/A' }}</td>
                            <td class="d-none d-lg-table-cell">
                                <small class="text-muted">{{ $pending->created_at->format('M d, Y H:i') }}</small>
                            </td>
                            <td>
                              <div class="list-actions">
                                  <button type="button" class="btn btn-sm btn-outline-primary" onclick="openDetailsModal('{{ route('pending.details', $pending->id) }}', '{{ $pending->transaction }}')" title="View">
                                      <i class="fas fa-eye"></i>
                                  </button>
                                  @if(($pending->status == 0 || $pending->status === null) && $completesThroughForm)
                                      <button type="button" class="btn btn-sm btn-primary" onclick="openDetailsModal('{{ route('pending.details', $pending->id) }}', '{{ $pending->transaction }}')" title="Process">
                                          <i class="fas fa-cogs"></i> Process
                                      </button>
                                  @elseif($pending->status == 0 || $pending->status === null)
                                      <button type="button" class="btn btn-sm btn-outline-success" onclick="confirmApproval({{ $pending->id }})" title="Approve">
                                          <i class="fas fa-check"></i>
                                      </button>
                                      <button type="button" class="btn btn-sm btn-outline-danger" onclick="confirmDisapproval({{ $pending->id }})" title="Disapprove">
                                          <i class="fas fa-times"></i>
                                      </button>
                                  @endif
                              </div>
                            </td>
                          </tr>
                        @empty
                            <x-list.empty-row colspan="7" message="No pending transactions found." />
                        @endforelse
                      </tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="d-md-none">
                    @forelse($pendings as $pending)
                        @php
                            $statusValue = (int) $pending->status;
                            $completesThroughForm = in_array($pending->transaction, $formTransactions, true);
                            
                            if ($statusValue === 1) {
                                $statusClass = 'bg-success';
                                $statusIcon = 'fas fa-check me-1';
                                $statusText = $completesThroughForm ? 'Processed' : 'Approved';
                            } elseif ($statusValue === 2) {
                                $statusClass = 'bg-danger';
                                $statusIcon = 'fas fa-times me-1';
                                $statusText = 'Disapproved';
                            } else {
                                $statusClass = 'bg-warning text-dark';
                                $statusIcon = 'fas fa-clock me-1';
                                $statusText = 'Pending';
                            }
                        @endphp
                        <div class="card mb-3 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="card-title mb-0 fw-bold">{{ $pending->transaction }}</h6>
                                    <span class="badge {{ $statusClass }}">
                                        <i class="{{ $statusIcon }}"></i>{{ $statusText }}
                                    </span>
                                </div>
                                
                                <div class="mb-2">
                                    <small class="text-muted d-block">
                                        <i class="fas fa-barcode me-1"></i> Reference No: 
                                        <strong>{{ $pendingSummaries[$pending->id]['reference'] ?? 'N/A' }}</strong>
                                    </small>
                                    <small class="text-muted d-block">
                                        <i class="fas fa-user me-1"></i> Requested By: 
                                        <strong>{{ $pendingSummaries[$pending->id]['requester'] ?? 'N/A' }}</strong>
                                    </small>
                                    <small class="text-muted d-block">
                                        <i class="fas fa-calendar me-1"></i> 
                                        {{ $pending->created_at->format('M d, Y H:i') }}
                                    </small>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="button" class="btn btn-info btn-sm" 
                                            onclick="openDetailsModal('{{ route('pending.details', $pending->id) }}', '{{ $pending->transaction }}')">
                                        <i class="fas fa-eye"></i> View Details
                                    </button>
                                    @if(($pending->status == 0 || $pending->status === null) && $completesThroughForm)
                                        <button type="button" class="btn btn-primary btn-sm"
                                                onclick="openDetailsModal('{{ route('pending.details', $pending->id) }}', '{{ $pending->transaction }}')">
                                            <i class="fas fa-cogs"></i> Process
                                        </button>
                                    @elseif($pending->status == 0 || $pending->status === null)
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-success btn-sm" 
                                                    onclick="confirmApproval({{ $pending->id }})">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm" 
                                                    onclick="confirmDisapproval({{ $pending->id }})">
                                                <i class="fas fa-times"></i> Disapprove
                                            </button>
                                        </div>
                                    @else
                                        <div class="text-center">
                                            <span class="badge bg-secondary">
                                                <i class="fas fa-check-circle"></i> Processed
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>No pending transactions found.
                        </div>
                    @endforelse
                </div>

  </x-list.card>

  <!-- Details Modal -->
  <div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header bg-info text-white">
          <h5 class="modal-title fs-6 fs-md-5" id="detailsModalLabel">
            <i class="fas fa-eye me-2"></i>Transaction Details
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body" id="detailsModalBody" style="min-height: 300px;">
          <div class="text-center py-5">
            <div class="spinner-border text-info" role="status">
              <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-muted">Loading transaction details...</p>
          </div>
        </div>
        <div class="modal-footer flex-column flex-sm-row gap-2">
          <button type="button" class="btn btn-secondary w-100 w-sm-auto order-2 order-sm-1" data-bs-dismiss="modal">
            <i class="fas fa-times"></i> Close
          </button>
          <button type="button" class="btn btn-info w-100 w-sm-auto order-1 order-sm-2" id="openInNewTabBtn">
            <i class="fas fa-external-link-alt"></i> Open in New Tab
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
{{-- Used by forms inside the details popup (e.g. MRF processing). --}}
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
// Global function declarations (accessible to onclick events)
window.confirmApproval = function(pendingId) {
    Swal.fire({
        title: 'Approve Transaction?',
        text: 'Are you sure you want to approve this pending transaction? This action cannot be undone.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="fas fa-check"></i> Yes, Approve',
        cancelButtonText: '<i class="fas fa-times"></i> Cancel',
        buttonsStyling: true,
        customClass: {
            confirmButton: 'btn btn-success',
            cancelButton: 'btn btn-secondary'
        },
        reverseButtons: true,
        showLoaderOnConfirm: true,
        preConfirm: () => {
            return approvePending(pendingId);
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            // Success is handled in the approvePending function
        }
    });
};

window.confirmDisapproval = function(pendingId) {
    Swal.fire({
        title: 'Disapprove Transaction?',
        html: `
            <p class="mb-3">Are you sure you want to disapprove this pending transaction?</p>
            <div class="mt-3 text-start">
                <label for="disapproval_remarks" class="form-label">
                    <strong>Reason for Disapproval: <span class="text-danger">*</span></strong>
                </label>
                <textarea 
                    id="disapproval_remarks" 
                    class="form-control" 
                    rows="4" 
                    placeholder="Please provide a reason for disapproving this transaction..."
                    maxlength="500"
                    required
                ></textarea>
                <small class="text-muted d-block mt-1">Maximum 500 characters (minimum 10)</small>
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="fas fa-times"></i> Yes, Disapprove',
        cancelButtonText: '<i class="fas fa-arrow-left"></i> Cancel',
        buttonsStyling: true,
        customClass: {
            popup: 'swal-wide',
            confirmButton: 'btn btn-danger',
            cancelButton: 'btn btn-secondary'
        },
        reverseButtons: true,
        showLoaderOnConfirm: true,
        preConfirm: () => {
            const remarks = document.getElementById('disapproval_remarks').value.trim();
            if (!remarks) {
                Swal.showValidationMessage('Please provide a reason for disapproval');
                return false;
            }
            if (remarks.length < 10) {
                Swal.showValidationMessage('Please provide at least 10 characters for the reason');
                return false;
            }
            return disapprovePending(pendingId, remarks);
        },
        allowOutsideClick: () => !Swal.isLoading(),
        didOpen: () => {
            document.getElementById('disapproval_remarks').focus();
        }
    }).then((result) => {
        if (result.isConfirmed) {
            // Success is handled in the disapprovePending function
        }
    });
};

window.disapprovePending = function(pendingId, remarks) {
    const formData = new FormData();
    formData.append('pending_id', pendingId);
    formData.append('remarks', remarks);
    formData.append('_token', $('meta[name="csrf-token"]').attr('content'));

    return fetch('{{ route("pending.disapprove") }}', {
        method: 'POST',
        body: formData,
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json().catch(() => ({})).then(data => {
        // Show the server's message (e.g. "already acted on") instead of a bare HTTP code.
        if (!response.ok) {
            throw new Error(data.message || `HTTP error! status: ${response.status}`);
        }
        return data;
    }))
    .then(data => {
        if (data.success) {
            Swal.fire({
                title: 'Transaction Disapproved!',
                text: data.message,
                icon: 'success',
                confirmButtonColor: '#007bff',
                confirmButtonText: 'OK'
            }).then(() => {
                // Reload the page to reflect changes
                window.location.reload();
            });
        } else {
            throw new Error(data.message || 'Failed to disapprove transaction');
        }
    })
    .catch(error => {
        console.error('Error disapproving transaction:', error);
        Swal.fire({
            title: 'Error!',
            text: error.message || 'Failed to disapprove transaction. Please try again.',
            icon: 'error',
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'OK'
        });
        throw error; // Re-throw to prevent "success" handling
    });
};

window.approvePending = function(pendingId) {
    const formData = new FormData();
    formData.append('pending_id', pendingId);
    formData.append('_token', $('meta[name="csrf-token"]').attr('content'));

    return fetch('{{ route("pending.approve") }}', {
        method: 'POST',
        body: formData,
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json().catch(() => ({})).then(data => {
        // Show the server's message (e.g. "already acted on") instead of a bare HTTP code.
        if (!response.ok) {
            throw new Error(data.message || `HTTP error! status: ${response.status}`);
        }
        return data;
    }))
    .then(data => {
        if (data.success) {
            Swal.fire({
                title: 'Success!',
                text: data.message,
                icon: 'success',
                confirmButtonColor: '#007bff',
                confirmButtonText: 'OK'
            }).then(() => {
                // Reload the page to reflect changes
                window.location.reload();
            });
        } else {
            throw new Error(data.message || 'Failed to approve transaction');
        }
    })
    .catch(error => {
        console.error('Error approving transaction:', error);
        Swal.fire({
            title: 'Error!',
            text: error.message || 'Failed to approve transaction. Please try again.',
            icon: 'error',
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'OK'
        });
        throw error; // Re-throw to prevent "success" handling
    });
};


window.refreshPage = function() {
    window.location.reload();
};

// Modal functions
window.openDetailsModal = function(detailsUrl, transactionName) {
    // Update modal title
    $('#detailsModalLabel').html('<i class="fas fa-eye me-2"></i>' + transactionName + ' - Transaction Details');
    
    // Show loading state
    $('#detailsModalBody').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-info" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-muted">Loading transaction details...</p>
        </div>
    `);
    
    // Store details URL for retry, we'll get the original URL from the response
    $('#openInNewTabBtn').data('details-url', detailsUrl);
    
    // Show modal
    $('#detailsModal').modal('show');
    
    // Load content via AJAX
    fetch(detailsUrl, {
        method: 'GET',
        headers: {
            'Accept': 'text/html',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.text();
    })
    .then(html => {
        // Load the HTML content into the modal
        $('#detailsModalBody').html(html);
        
        // Look for original URL link in the loaded content for "Open in New Tab"
        const originalLink = $('#detailsModalBody').find('a[target="_blank"]').attr('href');
        if (originalLink) {
            $('#openInNewTabBtn').data('url', originalLink);
        }
        
        // Re-initialize any JavaScript components in the loaded content if needed
        $('[data-bs-toggle="tooltip"]').tooltip();
    })
    .catch(error => {
        console.error('Error loading transaction details:', error);
        $('#detailsModalBody').html(`
            <div class="alert alert-danger">
                <h5><i class="fas fa-exclamation-triangle me-2"></i>Error Loading Details</h5>
                <p>Failed to load transaction details: ${error.message}</p>
                <div class="mt-3">
                    <button class="btn btn-outline-danger btn-sm" onclick="openDetailsModal('${detailsUrl}', '${transactionName}')">
                        <i class="fas fa-redo"></i> Try Again
                    </button>
                </div>
            </div>
        `);
    });
};

window.closeDetailsModal = function() {
    $('#detailsModal').modal('hide');
};

// Document ready function
$(document).ready(function() {
    // Handle "Open in New Tab" button in modal
    $('#openInNewTabBtn').on('click', function() {
        const originalUrl = $(this).data('url');
        const detailsUrl = $(this).data('details-url');
        
        if (originalUrl) {
            // Use original transaction URL if available
            window.open(originalUrl, '_blank');
        } else if (detailsUrl) {
            // Fallback to details URL if original URL not found
            window.open(detailsUrl, '_blank');
        }
    });
    
    // Clean up modal content when closed
    $('#detailsModal').on('hidden.bs.modal', function() {
        $('#detailsModalBody').html(`
            <div class="text-center py-5">
                <div class="spinner-border text-info" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3 text-muted">Loading transaction details...</p>
            </div>
        `);
    });
    
    // Add any initialization code here if needed
    console.log('Pending transactions page loaded');
});
</script>
@endsection