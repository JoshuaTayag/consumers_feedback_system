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

    <script type="text/javascript" src="https://cdn.jsdelivr.net/jquery/latest/jquery.min.js"></script>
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
      .dropdown-menu li {
      position: relative;
      }
      .dropdown-menu .dropdown-submenu {
      display: none;
      position: absolute;
      left: 100%;
      top: -7px;
      }
      .dropdown-menu .dropdown-submenu-left {
      right: 100%;
      left: auto;
      }
      .dropdown-menu > li:hover > .dropdown-submenu,
      .dropdown-menu > li.submenu-open > .dropdown-submenu {
      display: block;
      }
      /* Collapsed (mobile) navbar: show submenus indented below their parent instead of off-screen to the right */
      @media (max-width: 767.98px) {
        .dropdown-menu .dropdown-submenu,
        .dropdown-menu .dropdown-submenu-left {
          position: static;
          margin-left: 1rem;
          border: 0;
          box-shadow: none;
        }
        .dropdown-menu > li:hover > .dropdown-submenu {
          display: none;
        }
        .dropdown-menu > li.submenu-open > .dropdown-submenu {
          display: block;
        }
        .dropdown-item {
          padding-top: .5rem;
          padding-bottom: .5rem;
          white-space: normal;
        }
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
        <nav class="navbar navbar-expand-md navbar-light shadow-sm" style="background-color: #e3f2fd;">
            <div class="container">
                {{-- <a class="navbar-brand" href="{{ url('home') }}">
                    LEYTE V ELECTRIC COOPERATIVE, INC.
                </a> --}}
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <!-- Left Side Of Navbar -->
                    {{-- <ul class="navbar-nav me-auto">
                        
                    </ul> --}}
                    @auth
                        @if(Auth::user()->hasRole('Consumer'))
                            <a class="dropdown-item" href="{{ route('online.pms') }}">E-Pre Membership Seminar</a>
                        @else
                            <a href="{{route('home')}}" class="pr-3">
                                <img src="{{asset('images/logo.png')}}" style="width: 50px" alt="...">
                            </a>
                            @include('layouts.navigation')
                        @endif
                    @endauth

                    <!-- Right Side Of Navbar -->
                    <ul class="navbar-nav ms-auto">
                      <li class="nav-item me-2">
                          <div class="form-check form-switch mt-2">
                              <input class="form-check-input" type="checkbox" id="darkModeToggle" style="cursor:pointer;">
                              <label class="form-check-label" for="darkModeToggle">🌙</label>
                          </div>
                      </li>
                        @auth
                            @canany(['user-list', 'user-create', 'user-edit', 'user-delete', 'employee-list', 'employee-create', 'employee-edit', 'employee-delete', 'role-list', 'role-create', 'role-edit', 'role-delete'])
                                <li class="nav-item dropdown">
                                    <a id="navbarManagementDropdown" class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                                        MANAGEMENT
                                    </a>
                                    <ul class="dropdown-menu" aria-labelledby="navbarManagementDropdown">
                                        @canany(['user-list', 'user-create', 'user-edit', 'user-delete'])
                                            <li><a class="dropdown-item" href="{{ route('users.index') }}">USER</a></li>
                                        @endcanany
                                        @canany(['employee-list', 'employee-create', 'employee-edit', 'employee-delete'])
                                            <li><a class="dropdown-item" href="{{ route('employee.index') }}">EMPLOYEE</a></li>
                                        @endcanany
                                        @canany(['role-list', 'role-create', 'role-edit', 'role-delete'])
                                            <li><a class="dropdown-item" href="{{ route('roles.index') }}">ROLES</a></li>
                                        @endcanany
                                    </ul>
                                </li>
                            @endcanany
                        @endauth
                        <!-- Authentication Links -->
                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                                </li>
                            @endif

                        @else
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown" class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                                    {{ Auth::user()->name }}
                                </a>

                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <a class="dropdown-item" href="{{ route('changePasswordForm') }}">
                                        {{ __('Change Password') }}
                                    </a>
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                       onclick="event.preventDefault();
                                                     document.getElementById('logout-form').submit();">
                                        {{ __('Logout') }}
                                    </a>

                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </div>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('pending.index', ['status' => 0]) }}" class="position-relative text-decoration-none text-dark">
                                    <i class="fa-solid fa-bell fa-lg"></i>

                                    <!-- Dynamic notification count -->
                                    @if($pendingNotificationCount > 0)
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                            {{ $pendingNotificationCount > 99 ? '99+' : $pendingNotificationCount }}
                                            <span class="visually-hidden">{{ $pendingNotificationCount }} unread notifications</span>
                                        </span>
                                    @endif
                                </a>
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
                Copyright @ 2024 Leyte V Electric Cooperative, Inc. All rights reserved. <br>
                V1.0.0
            </div>
            
        </main>
    </div>
    @include('sweetalert::alert')
    <script>
      // Open nested navbar submenus by tap/click (touch screens have no hover).
      document.querySelectorAll('.dropdown-menu > li > .dropdown-submenu').forEach(function (submenu) {
        const submenuToggle = submenu.previousElementSibling;
        if (!submenuToggle) {
          return;
        }

        submenuToggle.addEventListener('click', function (event) {
          event.preventDefault();
          event.stopPropagation(); // keep the parent Bootstrap dropdown open

          const parentItem = submenu.parentElement;
          parentItem.parentElement.querySelectorAll(':scope > li.submenu-open').forEach(function (openItem) {
            if (openItem !== parentItem) {
              openItem.classList.remove('submenu-open');
            }
          });
          parentItem.classList.toggle('submenu-open');
        });
      });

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
