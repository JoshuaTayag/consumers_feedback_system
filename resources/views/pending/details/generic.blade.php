{{-- Shown for a transaction type that has no details partial of its own. --}}
    {{-- Generic Pending Transaction Details --}}
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card border-0">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">
                            <i class="fas fa-file-alt me-2"></i>Transaction Details
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tbody>
                                        <tr>
                                            <td><strong>Transaction:</strong></td>
                                            <td>{{ $pending->transaction }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Table Name:</strong></td>
                                            <td>
                                                <span class="badge bg-secondary">{{ $pending->table_name ?? 'N/A' }}</span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Table ID:</strong></td>
                                            <td>{{ $pending->table_id ?? 'N/A' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tbody>
                                        <tr>
                                            <td><strong>Status:</strong></td>
                                            <td>
                                                @if($pending->status == 1)
                                                    <span class="badge bg-success">Approved</span>
                                                @elseif($pending->status == 2)
                                                    <span class="badge bg-danger">Disapproved</span>
                                                @else
                                                    <span class="badge bg-warning text-dark">Pending</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Created:</strong></td>
                                            <td>{{ $pending->created_at ? $pending->created_at->format('M d, Y H:i A') : 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Updated:</strong></td>
                                            <td>{{ $pending->updated_at ? $pending->updated_at->format('M d, Y H:i A') : 'N/A' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Original URL:</strong> 
                            <a href="{{ $pending->url }}" target="_blank" class="text-decoration-none">
                                {{ $pending->url }}
                                <i class="fas fa-external-link-alt ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

