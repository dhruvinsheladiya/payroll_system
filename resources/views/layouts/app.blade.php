<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">

    <!-- Scripts -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div id="app">
        <nav class="navbar navbar-expand-md navbar-light bg-white shadow-sm">
            <div class="container">
                <a class="navbar-brand" href="{{ url('/') }}">
                    {{ config('app.name', 'Laravel') }}
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <!-- Left Side Of Navbar -->
                    <ul class="navbar-nav me-auto">
                        @auth
                            @php($navUser = auth()->user())
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a>
                            </li>
                            @can('manage employees')
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('employees.index') }}">Employees</a>
                                </li>
                            @endcan
                            @can('archive employees')
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('employees.archived') }}">Archived</a>
                                </li>
                            @endcan
                            {{-- Self-service: only for users who actually have an employee profile. --}}
                            @if ($navUser?->hasEmployeeProfile())
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('attendance.me') }}">My Attendance</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('leaves.me') }}">My Leave</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('salary-slips.index') }}">My Salary Slips</a>
                                </li>
                            @endif
                            @can('view reports')
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('attendance.index') }}">Attendance</a>
                                </li>
                            @endcan
                            @can('approve leave')
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('leaves.index') }}">Leaves</a>
                                </li>
                            @endcan
                            @can('process payroll')
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('payrolls.index') }}">Payroll</a>
                                </li>
                            @endcan
                            @can('view reports')
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle" href="#" id="reportsDropdown" role="button"
                                       data-bs-toggle="dropdown" aria-expanded="false">Reports</a>
                                    <ul class="dropdown-menu" aria-labelledby="reportsDropdown">
                                        <li><a class="dropdown-item" href="{{ route('reports.attendance') }}">Attendance</a></li>
                                        <li><a class="dropdown-item" href="{{ route('reports.payroll') }}">Payroll</a></li>
                                        <li><a class="dropdown-item" href="{{ route('reports.departments') }}">Department-wise</a></li>
                                        <li><a class="dropdown-item" href="{{ route('reports.leaves') }}">Leave</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item" href="{{ route('audit-logs.index') }}">Audit Log</a></li>
                                    </ul>
                                </li>
                            @endcan
                        @endauth
                    </ul>

                    <!-- Right Side Of Navbar -->
                    <ul class="navbar-nav ms-auto">
                        <!-- Authentication Links -->
                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                                </li>
                            @endif

                            @if (Route::has('register'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('register') }}">{{ __('Register') }}</a>
                                </li>
                            @endif
                        @else
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown" class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                                    {{ Auth::user()->name }}
                                </a>

                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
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
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>

        <main class="py-4">
            <div class="container">
                @include('partials.alerts')
            </div>
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
