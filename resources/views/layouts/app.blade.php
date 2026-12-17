<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'LEYTE V ELECTRIC COOPERATIVE, INC.') }}</title>

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">
    <link href="{{asset('fontawesome-free-6.4.0-web/css/all.min.css')}}" rel="stylesheet">
    
    <!-- JQuery -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

    <!-- Scripts -->
    <!-- @vite(['resources/sass/app.scss', 'resources/js/app.js']) -->
    <link href="{{asset('build/assets/app-4cfe6a2c.css')}}" rel="stylesheet" />
    <script src="{{asset('build/assets/app-66e7f68a.js')}}"></script>

    <script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/limonte-sweetalert2/10.5.1/sweetalert2.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/limonte-sweetalert2/10.5.1/sweetalert2.all.min.js"></script>
    
    <link href="{{ asset('css/list-card.css') }}" rel="stylesheet">
    <link href="{{ asset('css/dark-mode.css') }}" rel="stylesheet">
    <script src="{{ asset('js/dark-mode.js') }}"></script>
    
    <style>
      /* Main menu */
      .app-navbar { background-color: #e3f2fd; }
      .app-navbar .dropdown-menu { max-height: calc(100vh - 90px); overflow-y: auto; }
      .app-navbar .dropdown-header { text-transform: uppercase; font-size: .72rem; letter-spacing: .04em; font-weight: 700; }
      .app-navbar .nav-link.active { color: #0e7490 !important; }
      .app-bell-count { position: absolute; top: .15rem; right: 0; font-size: .65rem; }
      @media (max-width: 1199.98px) {
        .app-navbar .dropdown-menu { border: 0; box-shadow: none !important; padding-left: .75rem; max-height: none; }
        .app-bell-count { position: static; margin-left: .35rem; }
      }
      thead tr th {
        background-color: #006DCC !important;
        color: rgb(0, 0, 0) !important;
      }
      hr{
        border-top: 3px solid;
        border-color:rgb(0, 202, 0);
        margin-bottom: 10px;
        margin-top: 10px;
      }
      .container{
        max-width: 1800px;
      }
    </style>
    @yield('style')
</head>
<body>
    <div id="app">
        <nav class="navbar navbar-expand-xl navbar-light shadow-sm app-navbar">
            <div class="container">
                <a href="{{ auth()->check() ? route('home') : url('/') }}" class="navbar-brand py-0 me-3" title="Home">
                    <img src="{{ asset('images/logo.png') }}" width="44" height="44" alt="LEYECO V">
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    @auth
                        @if (Auth::user()->hasRole('Consumer'))
                            <ul class="navbar-nav me-auto">
                                <li class="nav-item"><a class="nav-link" href="{{ route('online.pms') }}">E-Pre Membership Seminar</a></li>
                            </ul>
                        @else
                            @include('layouts.navigation')
                        @endif
                    @endauth

                    <ul class="navbar-nav ms-auto align-items-xl-center">
                        <li class="nav-item me-xl-2">
                            <div class="form-check form-switch my-2 my-xl-0">
                                <input class="form-check-input" type="checkbox" id="darkModeToggle" style="cursor:pointer;">
                                <label class="form-check-label" for="darkModeToggle">🌙<span class="d-xl-none"> Dark mode</span></label>
                            </div>
                        </li>
                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                                </li>
                            @endif
                        @else
                            @if ($managementSection = \App\Support\Navigation\MainMenu::managementFor(Auth::user()))
                                <li class="nav-item dropdown">
                                    <a id="navbarManagementDropdown" class="nav-link dropdown-toggle text-uppercase @if ($managementSection->isCurrent()) active fw-semibold @endif" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fas {{ $managementSection->icon }} me-1 d-xl-none d-xxl-inline"></i>{{ $managementSection->label }}
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="navbarManagementDropdown">
                                        @foreach ($managementSection->items() as $menuItem)
                                            <li>
                                                <a class="dropdown-item @if ($menuItem->isCurrent()) active @endif" href="{{ $menuItem->url() }}">
                                                    <i class="fas {{ $menuItem->icon }} fa-fw me-2 text-muted"></i>{{ $menuItem->label }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            @endif
                            <li class="nav-item">
                                <a href="{{ route('pending.index', ['status' => 0]) }}" class="nav-link position-relative px-xl-3" title="Pending approvals">
                                    <i class="fa-solid fa-bell fa-lg"></i><span class="d-xl-none ms-2">Pending Approvals</span>
                                    @if ($pendingNotificationCount > 0)
                                        <span class="badge rounded-pill bg-danger app-bell-count">
                                            {{ $pendingNotificationCount > 99 ? '99+' : $pendingNotificationCount }}
                                            <span class="visually-hidden">{{ $pendingNotificationCount }} unread notifications</span>
                                        </span>
                                    @endif
                                </a>
                            </li>
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown" class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fas fa-user-circle me-1"></i>{{ Auth::user()->name }}
                                </a>
                                <div class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="navbarDropdown">
                                    <h6 class="dropdown-header text-truncate">{{ Auth::user()->email }}</h6>
                                    <a class="dropdown-item" href="{{ route('changePasswordForm') }}"><i class="fas fa-key fa-fw me-2 text-muted"></i>{{ __('Change Password') }}</a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        <i class="fas fa-sign-out-alt fa-fw me-2 text-muted"></i>{{ __('Logout') }}
                                    </a>
                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </div>
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>

        <main class="py-4 bg-dark bg-opacity-10 min-vh-100">
            <div class="container">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
            @yield('content')
            <div class="container text-end my-3">
                &copy; {{ now()->year }} Leyte V Electric Cooperative, Inc. All rights reserved. <br>
                V1.0.0
            </div>
            
        </main>
    </div>
    @include('sweetalert::alert')
    <script>
      // Ask before deleting: add data-delete-confirmation="<record label>" and data-record-name="<name>" to a DELETE form.
      document.addEventListener('submit', function (event) {
        const deleteForm = event.target.closest('form[data-delete-confirmation]');
        if (!deleteForm || deleteForm.dataset.confirmed === 'true') {
          return;
        }

        event.preventDefault();
        const recordLabel = deleteForm.dataset.deleteConfirmation;
        const recordName = deleteForm.dataset.recordName || `this ${recordLabel.toLowerCase()}`;

        Swal.fire({
          title: `Delete ${recordLabel}?`,
          text: `Are you sure you want to delete "${recordName}"?`,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#d33',
          cancelButtonColor: '#6c757d',
          confirmButtonText: 'Yes, delete it!',
          cancelButtonText: 'Cancel'
        }).then(function (result) {
          if (result.isConfirmed) {
            deleteForm.dataset.confirmed = 'true';
            deleteForm.submit();
          }
        });
      });
    </script>
</body>
@yield('script')
</html>
