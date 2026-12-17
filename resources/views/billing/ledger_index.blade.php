@php
  use App\Models\ChangeMeterRequest;
  use App\Services\Billing\ConsumerLedgerService;
  use Carbon\Carbon;

  $formatDate = fn ($value, string $format = 'M d, Y') => filled($value) ? Carbon::parse($value)->format($format) : '—';
  $changeMeterStatusLabels = [
      ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED => ['Acted - not completed', 'warning'],
      ChangeMeterRequest::STATUS_ACTED_COMPLETED => ['Acted - completed', 'success'],
      ChangeMeterRequest::STATUS_DISPATCHED => ['Dispatched', 'info'],
  ];
@endphp
@extends('layouts.app')

@section('content')
<div class="container">
  {{-- Search --}}
  <div class="card shadow-sm list-card mb-3">
    <div class="card-header list-card-header">
      <h4 class="list-card-title mb-0"><i class="fas fa-file-invoice me-1"></i> Ledger</h4>
    </div>
    <div class="card-body">
      <form method="GET" action="{{ route('ledger.index') }}" class="row g-2">
        <div class="col-12 col-md-8 col-lg-6">
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-search"></i></span>
            <input type="text" class="form-control" name="search" value="{{ $searchText }}" maxlength="60" autofocus
                   placeholder="Account no., name or meter no." aria-label="Account no., name or meter no.">
            <button class="btn btn-primary" type="submit">Search</button>
          </div>
          <small class="text-muted">e.g. 10-1234-5678, DELA CRUZ, or part of a meter no.</small>
        </div>
      </form>
    </div>
  </div>

  {{-- Several matches: pick one --}}
  @if ($searchResults !== null)
    <div class="card shadow-sm list-card mb-3">
      <div class="card-header list-card-header">
        <h5 class="list-card-title mb-0">
          {{ $searchResults->count() }}{{ $searchResults->count() >= ConsumerLedgerService::MAX_SEARCH_RESULTS ? '+' : '' }} {{ Str::plural('account', $searchResults->count()) }} found for "{{ $searchText }}"
        </h5>
      </div>
      <div class="card-body">
        @if ($searchResults->count() >= ConsumerLedgerService::MAX_SEARCH_RESULTS)
          <div class="alert alert-info py-2"><i class="fas fa-info-circle"></i> Showing the first {{ ConsumerLedgerService::MAX_SEARCH_RESULTS }}. Type more of the name or number to narrow the search.</div>
        @endif
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th>Account No.</th>
                <th>Name</th>
                <th class="d-none d-md-table-cell">Address</th>
                <th class="d-none d-sm-table-cell">Meter No.</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($searchResults as $result)
                <tr>
                  <td class="text-nowrap"><a class="fw-bold" href="{{ route('ledger.index', ['account' => $result->{'Accnt No'}, 'search' => $searchText]) }}">{{ ConsumerLedgerService::formatAccountNumber($result->{'Accnt No'}) }}</a></td>
                  <td>
                    <a class="text-reset" href="{{ route('ledger.index', ['account' => $result->{'Accnt No'}, 'search' => $searchText]) }}">{{ $result->Name }}</a>
                    <div class="small text-muted d-md-none">{{ $result->Address }}</div>
                  </td>
                  <td class="d-none d-md-table-cell">{{ $result->Address }}</td>
                  <td class="d-none d-sm-table-cell">{{ $result->{'Serial No'} ?: '—' }}</td>
                  <td>
                    @if (ConsumerLedgerService::isActive($result))
                      <span class="badge bg-success">Active</span>
                    @else
                      <span class="badge bg-secondary">Inactive</span>
                    @endif
                  </td>
                </tr>
              @empty
                <x-list.empty-row colspan="5" message="No accounts match your search." />
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @endif

  {{-- One account --}}
  @isset($account)
    @php($isActive = ConsumerLedgerService::isActive($account))
    <div class="card shadow-sm list-card mb-3">
      <div class="card-header list-card-header">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="min-w-0">
            <h4 class="list-card-title mb-0 text-break">{{ $account->Name }}</h4>
            <div class="small">{{ ConsumerLedgerService::formatAccountNumber($account->{'Accnt No'}) }} · {{ $account->Address }}</div>
          </div>
          <div class="d-flex flex-wrap gap-1">
            <span class="badge {{ $isActive ? 'bg-success' : 'bg-secondary' }}">{{ $isActive ? 'Active' : 'Inactive' }}</span>
            @if (filled($account->LFflag) && strtoupper($account->LFflag) !== 'NO')
              <span class="badge bg-info text-dark">Lifeliner</span>
            @endif
          </div>
        </div>
      </div>
      <div class="card-body">
        <div class="row g-3 small">
          @foreach ([
            'Type' => $account->{'Cons Type'} ?: '—',
            'Present Meter No.' => $account->{'Serial No'} ?: '—',
            'Brand' => $account->Brand ?: '—',
            'NOMA' => $account->Noma ?: '—',
            'Book No.' => $account->{'Book No'} ?: '—',
            'Sequence No.' => $account->{'Seq-No'} ?: '—',
            'Latest Reading' => $formatDate($account->LatestDateRdng),
            'Date of Entry' => $formatDate($account->Date),
            'Lifeline' => filled($account->LFflag) ? $account->LFflag : 'No',
            'Lifeline Applied' => $formatDate($account->LFdate),
          ] as $detailLabel => $detailValue)
            <div class="col-6 col-md-4 col-lg-2">
              <div class="text-muted">{{ $detailLabel }}</div>
              <div class="fw-semibold text-break">{{ $detailValue }}</div>
            </div>
          @endforeach
          @if (filled($account->Remarks))
            <div class="col-12">
              <div class="text-muted">Remarks</div>
              <div class="text-break">{{ $account->Remarks }}</div>
            </div>
          @endif
          <div class="col-12">
            <div class="text-muted">Change Meter History</div>
            @forelse ($changeMeterRequests as $changeMeterRequest)
              @php([$statusLabel, $statusTone] = $changeMeterStatusLabels[(int) $changeMeterRequest->status] ?? ['Pending', 'secondary'])
              <a href="{{ route('viewCM', $changeMeterRequest->id) }}" target="_blank" rel="noopener" class="badge rounded-pill bg-{{ $statusTone }} text-decoration-none me-1 mb-1 {{ in_array($statusTone, ['warning', 'info'], true) ? 'text-dark' : '' }}"
                 title="{{ $statusLabel }}">{{ $changeMeterRequest->control_no }}</a>
            @empty
              <span>None</span>
            @endforelse
          </div>
        </div>
      </div>
    </div>

    {{-- Bills --}}
    <div class="card shadow-sm list-card mb-3">
      <div class="card-header list-card-header">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <h5 class="list-card-title mb-0"><i class="fas fa-receipt me-1"></i> Bills</h5>
          @if ($unpaidSummary['count'] > 0)
            <span class="badge bg-danger fs-6">{{ $unpaidSummary['count'] }} unpaid · ₱{{ number_format($unpaidSummary['total'], 2) }}</span>
          @elseif ($bills->isNotEmpty())
            <span class="badge bg-success fs-6">All paid</span>
          @endif
        </div>
      </div>
      <div class="card-body">
        @if ($bills->count() >= ConsumerLedgerService::MAX_BILLS)
          <div class="alert alert-info py-2"><i class="fas fa-info-circle"></i> Showing the latest {{ ConsumerLedgerService::MAX_BILLS }} bills.</div>
        @endif
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th>Bill Date</th>
                <th class="text-end d-none d-md-table-cell">Previous</th>
                <th class="text-end d-none d-md-table-cell">Present</th>
                <th class="text-end">kWh</th>
                <th class="text-end">Amount</th>
                <th class="d-none d-lg-table-cell">Billed By</th>
                <th class="d-none d-sm-table-cell">Due Date</th>
                <th>Payment</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($bills as $bill)
                <tr>
                  <td class="text-nowrap">
                    {{ $formatDate($bill->BillDate) }}
                    <div class="small text-muted d-sm-none">Due {{ $formatDate($bill->DueDate) }}</div>
                  </td>
                  <td class="text-end d-none d-md-table-cell">{{ number_format((float) $bill->HisPrev) }}</td>
                  <td class="text-end d-none d-md-table-cell">{{ number_format((float) $bill->{'Present Reading'}) }}</td>
                  <td class="text-end">{{ number_format((float) $bill->{'KWH Used'}) }}</td>
                  <td class="text-end text-nowrap">₱{{ number_format((float) $bill->BillAmt, 2) }}</td>
                  <td class="d-none d-lg-table-cell">{{ $bill->Billed ?: '—' }}</td>
                  <td class="d-none d-sm-table-cell text-nowrap">{{ $formatDate($bill->DueDate) }}</td>
                  <td class="text-nowrap">
                    @if ($bill->is_paid)
                      <span class="badge bg-success">Paid</span> <span class="small">OR {{ $bill->PaidOR }}</span>
                    @else
                      <span class="badge bg-danger">Unpaid</span>
                    @endif
                  </td>
                </tr>
              @empty
                <x-list.empty-row colspan="8" message="No bills in the ledger for this account." />
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    {{-- kWh used per month --}}
    <div class="card shadow-sm list-card mb-3">
      <div class="card-header list-card-header">
        <h5 class="list-card-title mb-0"><i class="fas fa-chart-area me-1"></i> kWh Used per Month</h5>
      </div>
      <div class="card-body">
        @if (count($monthlyKwh) > 0)
          <div id="kwh_chart" class="ledger-chart"></div>
        @else
          <div class="text-muted">No kWh history for this account.</div>
        @endif
      </div>
    </div>

    {{-- Location --}}
    <div class="card shadow-sm list-card mb-3">
      <div class="card-header list-card-header">
        <h5 class="list-card-title mb-0"><i class="fas fa-map-marker-alt me-1"></i> Location</h5>
      </div>
      <div class="card-body">
        @if ($coordinates && $googleMapsKey)
          <div id="account_map" class="ledger-map"></div>
          <small class="text-muted">{{ $coordinates['lat'] }}, {{ $coordinates['lng'] }}</small>
        @elseif ($coordinates)
          <div class="text-muted">Coordinates: {{ $coordinates['lat'] }}, {{ $coordinates['lng'] }} (the map key is not set up).</div>
        @else
          <div class="text-muted"><i class="fas fa-info-circle"></i> No location coordinates for this account.</div>
        @endif
      </div>
    </div>
  @endisset
</div>
@endsection

@section('style')
<style>
  .ledger-chart { width: 100%; height: 380px; }
  .ledger-map { width: 100%; height: 420px; border-radius: .375rem; }
  @media (max-width: 575.98px) {
    .ledger-chart { height: 280px; }
    .ledger-map { height: 300px; }
  }
</style>
@endsection

@section('script')
@isset($account)
  @if (count($monthlyKwh) > 0)
    <script src="https://cdn.amcharts.com/lib/5/index.js"></script>
    <script src="https://cdn.amcharts.com/lib/5/xy.js"></script>
    <script src="https://cdn.amcharts.com/lib/5/themes/Animated.js"></script>
    <script>
      am5.ready(function () {
        const monthlyKwh = @json($monthlyKwh);
        const chartRoot = am5.Root.new('kwh_chart');
        chartRoot.setThemes([am5themes_Animated.new(chartRoot)]);

        const chart = chartRoot.container.children.push(am5xy.XYChart.new(chartRoot, {
          panX: true, panY: false, wheelX: 'panX', wheelY: 'zoomX', pinchZoomX: true, paddingLeft: 0
        }));

        const monthAxis = chart.xAxes.push(am5xy.DateAxis.new(chartRoot, {
          baseInterval: { timeUnit: 'month', count: 1 },
          renderer: am5xy.AxisRendererX.new(chartRoot, { minGridDistance: 70 }),
          tooltip: am5.Tooltip.new(chartRoot, {})
        }));
        const kwhAxis = chart.yAxes.push(am5xy.ValueAxis.new(chartRoot, {
          min: 0,
          renderer: am5xy.AxisRendererY.new(chartRoot, {})
        }));

        const kwhSeries = chart.series.push(am5xy.LineSeries.new(chartRoot, {
          xAxis: monthAxis, yAxis: kwhAxis, valueYField: 'kwh', valueXField: 'month',
          tooltip: am5.Tooltip.new(chartRoot, { labelText: '{valueX.formatDate("MMM yyyy")}: {valueY} kWh' })
        }));
        kwhSeries.fills.template.setAll({ fillOpacity: 0.2, visible: true });
        kwhSeries.strokes.template.setAll({ strokeWidth: 2 });
        kwhSeries.data.processor = am5.DataProcessor.new(chartRoot, { dateFormat: 'yyyy-MM-dd', dateFields: ['month'] });
        kwhSeries.data.setAll(monthlyKwh);

        chart.set('cursor', am5xy.XYCursor.new(chartRoot, { xAxis: monthAxis, behavior: 'none' }));
        chart.set('scrollbarX', am5.Scrollbar.new(chartRoot, { orientation: 'horizontal' }));

        // Start on the last 3 years; drag the scrollbar for older months.
        if (monthlyKwh.length > 36) {
          kwhSeries.events.once('datavalidated', function () {
            monthAxis.zoomToDates(new Date(monthlyKwh[monthlyKwh.length - 36].month), new Date(monthlyKwh[monthlyKwh.length - 1].month));
          });
        }
        chart.appear(800, 100);
      });
    </script>
  @endif

  @if ($coordinates && $googleMapsKey)
    <script>
      function initAccountMap() {
        const accountPosition = @json($coordinates);
        const accountMap = new google.maps.Map(document.getElementById('account_map'), { center: accountPosition, zoom: 16 });
        const accountMarker = new google.maps.Marker({ position: accountPosition, map: accountMap, title: @json($account->Name) });
        const accountInfo = new google.maps.InfoWindow();
        accountInfo.setContent(Object.assign(document.createElement('div'), {
          innerText: @json($account->Name."\n".ConsumerLedgerService::formatAccountNumber($account->{'Accnt No'})."\n".$account->Address)
        }));
        accountMarker.addListener('click', () => accountInfo.open(accountMap, accountMarker));
      }
    </script>
    <script async defer src="https://maps.googleapis.com/maps/api/js?key={{ urlencode($googleMapsKey) }}&callback=initAccountMap"></script>
  @endif
@endisset
@endsection
