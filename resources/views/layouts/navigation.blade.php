<ul class="navbar-nav">
  <!-- Dropdown -->
  <li class="nav-item dropdown">
    <a id="navbarPowerServe" class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
      POWERSERVE
    </a>
    <ul class="dropdown-menu" aria-labelledby="navbarPowerServe">
      <li>
        <a class="dropdown-item" href="#">
          HOUSE WIRING &raquo;
        </a>
        <ul class="dropdown-menu dropdown-submenu">
          @canany(['pre-membership-list', 'pre-membership-create', 'pre-membership-edit', 'pre-membership-delete'])
          <li>
            <a class="dropdown-item" href="{{ route('pre_membership_index') }}">PRE-MEMBERSHIP</a>
          </li>
          @endcanany

          <!-- <li>
            <a class="dropdown-item" href="#">PRE-MEMBERSHIP &raquo; </a>
            <ul class="dropdown-menu dropdown-submenu">
              <li>
                <a class="dropdown-item" href="{{ route('lifeline.index') }}">APPLY FOR LIFELINE</a>
              </li>
              <li>
                <a class="dropdown-item" href="{{ route('lifeline.report') }}">REPORTS</a>
              </li>
            </ul>
          </li> -->

          @canany(['membership-list', 'membership-create', 'membership-edit', 'membership-delete'])
          <li>
            <a class="dropdown-item" href="{{ route('membership.index') }}">MEMBERSHIP</a>
          </li>
          @endcanany
          <li>
            <a class="dropdown-item" href="#">SERVICE CONNECT ORDER &raquo; </a>
            <ul class="dropdown-menu dropdown-submenu">
              <li>
                <a class="dropdown-item" href="{{ route('service-connect-order.index') }}">REGULAR CONNECTION</a>
              </li>
              <li>
                <a class="dropdown-item" href="{{ route('indexCM') }}">CHANGE METER</a>
              </li>
              <li>
                <a class="dropdown-item" href="{{ route('change-meter-request-slip.index') }}">CHANGE METER SLIP</a>
              </li>
            </ul>
          </li>
          @canany(['lifeline-list', 'lifeline-create', 'lifeline-edit', 'lifeline-delete', 'lifeline-approve'])
          <li>
            <a class="dropdown-item" href="#">LIFELINE &raquo; </a>
            <ul class="dropdown-menu dropdown-submenu">
              <li>
                <a class="dropdown-item" href="{{ route('lifeline.index') }}">APPLY FOR LIFELINE</a>
              </li>
              <li>
                <a class="dropdown-item" href="{{ route('lifeline.report') }}">REPORTS</a>
              </li>
            </ul>
          </li>
          @endcanany
          @canany(['electrician-list', 'electrician-create', 'electrician-edit', 'electrician-delete'])
          <li>
            <a class="dropdown-item" href="#">BRGY ELECTRICIANS &raquo; </a>
            <ul class="dropdown-menu dropdown-submenu">
              <li>
                <a class="dropdown-item" href="{{ route('electrician.index') }}">NEW/RENEWAL OF APPLICATION</a>
              </li>
              <li>
                <a class="dropdown-item" href="{{ route('electricianComplaintIndex') }}">COMPLAINTS</a>
              </li>
              <li>
                <a class="dropdown-item" href="{{ route('electricianActivityIndex') }}">ACTIVITIES / MEETING</a>
              </li>
              <li>
                <a class="dropdown-item" href="{{ route('electricianMasterlistReport') }}">REPORT</a>
              </li>
            </ul>
          </li>
          @endcanany
        </ul>
      </li>

      <li>
        <a class="dropdown-item" href="#">
          BILLING &raquo;
        </a>
        <ul class="dropdown-menu dropdown-submenu">
          <li>
            <a class="dropdown-item" href="{{ route('ledger.index') }}">LEDGER</a>
          </li>
        </ul>
      </li>
    </ul>
  </li>

  {{-- <li class="nav-item dropdown">
    <a id="navbarPowerPay" class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
      POWERPAY
    </a>
    <ul class="dropdown-menu" aria-labelledby="navbarPowerPay">
      <li>
        <a class="dropdown-item" href="#">
          ANOTHER DROP &raquo;
        </a>
        <ul class="dropdown-menu dropdown-submenu">
          <li>
            <a class="dropdown-item" href="{{ route('pre_membership_index') }}">PRE-MEMBERSHIP</a>
          </li>
          <li>
            <a class="dropdown-item" href="#">Submenu item 3 &raquo; </a>
            <ul class="dropdown-menu dropdown-submenu">
              <li>
                <a class="dropdown-item" href="#">Multi level 1</a>
              </li>
            </ul>
          </li>
        </ul>
      </li>
    </ul>
  </li> --}}

  {{-- <li class="nav-item dropdown">
    <a id="navbarPowerBill" class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
      POWER PAY
    </a>
    <ul class="dropdown-menu" aria-labelledby="navbarPowerBill">
      <!-- <li>
        <a class="dropdown-item" href="{{ route('teller.index') }}">TELLER</a>
      </li> -->
      <li>
        <a class="dropdown-item" href="#">
          TELLER&raquo;
        </a>
        <ul class="dropdown-menu dropdown-submenu">
          <li>
            <a class="dropdown-item" href="{{ route('change-meter-request-transact.create') }}">CHANGE METER PAYMENT</a>
          </li>
          <li>
            <a class="dropdown-item" href="{{ route('payment-transact.create') }}">MANUAL TRANSACTION</a>
          </li>
          <!-- <li>
            <a class="dropdown-item" href="#">Submenu item 3 &raquo; </a>
            <ul class="dropdown-menu dropdown-submenu">
              <li>
                <a class="dropdown-item" href="#">Multi level 1</a>
              </li>
            </ul>
          </li> -->
          
          <!-- <li>
            <a class="dropdown-item" href="#">Submenu item 5</a>
          </li> -->
        </ul>
      </li>
    </ul>
  </li> --}}

  <li class="nav-item dropdown">
    <a id="navbarPowerBill" class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
      POWER HOUSE
    </a>
    <ul class="dropdown-menu" aria-labelledby="navbarPowerBill">
      <li>
        {{-- <a class="dropdown-item" href="#">
          PURCHASING&raquo;
        </a> --}}
        <!-- <ul class="dropdown-menu dropdown-submenu">
          <li>
            <a class="dropdown-item" href="{{ route('pre_membership_index') }}">CANVASS</a>
          </li>
        </ul> -->
      </li>
      <li>
        <a class="dropdown-item" href="#">
          WAREHOUSING&raquo;
        </a>
        <ul class="dropdown-menu dropdown-submenu">
          @canany(\App\Policies\MaterialRequisitionFormPolicy::MODULE_PERMISSIONS)
          <li>
            <a class="dropdown-item" href="{{ route('material-requisition-form.index') }}">MER</a>
          </li>
          @endcanany
          <li>
            <a class="dropdown-item" href="{{ route('kwh-meter-request.index') }}">KWH METER REQUESTS</a>
          </li>
          @canany(['kwh-meter-list', 'kwh-meter-create', 'kwh-meter-edit', 'kwh-meter-delete', 'kwh-meter-assign'])
          <li>
            <a class="dropdown-item" href="{{ route('meters.index') }}">KWH METER INVENTORY</a>
          </li>
          @endcanany
        </ul>
      </li>
    </ul>
  </li>
  <li class="nav-item dropdown">
    <a id="navbarPowerBill" class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
      DATA MANAGEMENT
    </a>
    <ul class="dropdown-menu" aria-labelledby="navbarPowerBill">
      @can('municipality-list')
      <li>
        <a class="dropdown-item" href="{{ route('municipalities.index') }}">MUNICIPALITIES</a>
      </li>
      @endcan
      @can('barangay-list')
      <li>
        <a class="dropdown-item" href="{{ route('barangays.index') }}">BARANGAYS</a>
      </li>
      @endcan
      @can('area-list')
      <li>
        <a class="dropdown-item" href="{{ route('areas.index') }}">AREA</a>
      </li>
      @endcan
      @can('feeder-list')
      <li>
        <a class="dropdown-item" href="{{ route('feeders.index') }}">FEEDERS</a>
      </li>
      @endcan
      <li>
        <a class="dropdown-item" href="#">
          WAREHOUSING&raquo;
        </a>
        <ul class="dropdown-menu dropdown-submenu">
          @can('structure-list')
          <li>
            <a class="dropdown-item" href="{{ route('structure.index') }}">STRUCTURE</a>
          </li>
          @endcan
          @can('kwh-meter-type-list')
          <li>
            <a class="dropdown-item" href="{{ route('meter-type.index') }}">KWH METER TYPES</a>
          </li>
          @endcan
        </ul>
      </li>
      <li>
        <a class="dropdown-item" href="#">
          CM APP&raquo;
        </a>
        <ul class="dropdown-menu dropdown-submenu">
          @can('kwh-meter-damage-cause-list')
          <li>
            <a class="dropdown-item" href="{{ route('kwh-meter-damage-cause-types.index') }}">KWH METER DAMAGE CAUSE</a>
          </li>
          @endcan
          @can('change-meter-contractor-list')
          <li>
              <a class="dropdown-item" href="{{ route('change-meter-lead-contractor.index') }}">CHANGE METER CONTRACTORS</a>
          </li>
          <li>
              <a class="dropdown-item" href="{{ route('change-meter-contractor.index') }}">CHANGE METER CONTRACTOR CREW</a>
          </li>
          @endcan
        </ul>
      </li>
    </ul>
  </li>
</ul>