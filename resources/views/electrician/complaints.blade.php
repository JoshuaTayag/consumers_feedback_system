@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  @php($status = $electrician->statusLabel())
  <x-form.page-header icon="fa-helmet-safety" :title="$electrician->fullName()" :back-url="route('electrician.index')">
    <span class="fw-bold text-danger">Application No. {{ $electrician->control_number }}</span>
    <span class="badge bg-{{ $status['tone'] }} {{ $status['tone'] === 'warning' ? 'text-dark' : '' }}">{{ $status['label'] }}</span>
  </x-form.page-header>

  <div class="row g-3">
    <div class="col-12 col-lg-4">
      <div class="card ui-card">
        <div class="card-header ui-card-header"><i class="fas fa-user me-2"></i>Electrician Details</div>
        <div class="card-body">
          <dl class="row mb-0 small">
            <dt class="col-5 text-muted fw-normal">Address</dt>
            <dd class="col-7">{{ $electrician->address?->fullAddress() ?: 'N/A' }}</dd>
            <dt class="col-5 text-muted fw-normal">Date of Birth</dt>
            <dd class="col-7">{{ $electrician->date_of_birth?->format('M d, Y') }}</dd>
            <dt class="col-5 text-muted fw-normal">Contact No.</dt>
            <dd class="col-7">{{ $electrician->primary_contact_no }}@if ($electrician->secondary_contact_no)<br>{{ $electrician->secondary_contact_no }}@endif</dd>
            <dt class="col-5 text-muted fw-normal">Application</dt>
            <dd class="col-7">{{ $electrician->typeLabel() }}</dd>
            <dt class="col-5 text-muted fw-normal">Expires On</dt>
            <dd class="col-7 mb-0">
              @if ($electrician->expiresOn())
                <span class="badge bg-{{ $electrician->expiryTone() }} {{ $electrician->expiryTone() === 'warning' ? 'text-dark' : '' }}">{{ $electrician->expiresOn()->format('M d, Y') }}</span>
              @else
                N/A
              @endif
            </dd>
          </dl>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-8">
      <h5 class="ui-form-title mb-3"><i class="fas fa-exclamation-circle me-2"></i>Complaints ({{ $electrician->complaints->count() }})</h5>
      @forelse ($electrician->complaints as $electricianComplaint)
        @php($misconduct = $electricianComplaint->misconductLabel())
        @php($complaintStatus = $electricianComplaint->statusLabel())
        <div class="card ui-card mb-3">
          <div class="card-header ui-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Complaint No. {{ $electricianComplaint->control_number }}</span>
            <span class="d-flex gap-1">
              <span class="badge bg-{{ $misconduct['tone'] }} {{ $misconduct['tone'] === 'warning' ? 'text-dark' : '' }}">{{ $misconduct['label'] }}</span>
              <span class="badge bg-{{ $complaintStatus['tone'] }} {{ $complaintStatus['tone'] === 'warning' ? 'text-dark' : '' }}">{{ $complaintStatus['label'] }}</span>
            </span>
          </div>
          <div class="card-body">
            <dl class="row mb-0 small">
              <dt class="col-sm-4 text-muted fw-normal">Date</dt>
              <dd class="col-sm-8">{{ $electricianComplaint->date?->format('M d, Y') }}</dd>
              <dt class="col-sm-4 text-muted fw-normal">Complainant</dt>
              <dd class="col-sm-8">{{ $electricianComplaint->complainant_name }}@if ($electricianComplaint->complainant_contact_no) ({{ $electricianComplaint->complainant_contact_no }})@endif</dd>
              <dt class="col-sm-4 text-muted fw-normal">Nature of Complaint</dt>
              <dd class="col-sm-8">{{ $electricianComplaint->natureLabel() }}</dd>
              <dt class="col-sm-4 text-muted fw-normal">Sanction</dt>
              <dd class="col-sm-8">
                {{ $electricianComplaint->sanctionLabel() }}
                @if ($electricianComplaint->date_of_suspension_from)
                  ({{ $electricianComplaint->date_of_suspension_from->format('M d, Y') }} to {{ $electricianComplaint->date_of_suspension_to?->format('M d, Y') }})
                @elseif ($electricianComplaint->revocation_date)
                  ({{ $electricianComplaint->revocation_date->format('M d, Y') }})
                @endif
              </dd>
              <dt class="col-sm-4 text-muted fw-normal">Attached File</dt>
              <dd class="col-sm-8">
                @if ($electricianComplaint->file_path)
                  <a href="{{ route('electricianComplaintAttachment', $electricianComplaint) }}" target="_blank" class="text-decoration-none"><i class="fas fa-file-pdf me-1"></i>View PDF</a>
                @else
                  None
                @endif
              </dd>
              <dt class="col-sm-4 text-muted fw-normal">Remarks</dt>
              <dd class="col-sm-8 mb-0">{{ $electricianComplaint->remarks ?: 'None' }}</dd>
            </dl>
          </div>
        </div>
      @empty
        <div class="text-center py-4 text-muted"><i class="fas fa-inbox fa-2x mb-2 d-block"></i>No complaints for this electrician.</div>
      @endforelse
    </div>
  </div>
</div>
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
@endsection
