<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Presensi Harian')</title>   
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body>
    @auth
        @php
            $schoolSetting = \App\Models\SchoolSetting::current();
            $isMasterRoute = request()->routeIs('users.*', 'students.*', 'student-photos.*', 'classrooms.*', 'settings.*', 'gates.*');
        @endphp
        <header class="topbar">
            <div class="topbar-inner">
                <div class="brand">
                    <a href="{{ route('home') }}" class="brand-title">{{ $schoolSetting->school_name }}</a>
                    <span class="brand-sub">Presensi Harian</span>
                </div>

                <nav class="nav-links" aria-label="Navigasi utama">
                    @can('view-reports')
                        <a href="{{ route('dashboard.index') }}" class="nav-link {{ request()->routeIs('dashboard.*') ? 'is-active' : '' }}">
                            Dashboard
                        </a>
                    @endcan

                    @can('access-gate-scanner')
                        <a href="{{ route('kiosk.index') }}" class="nav-link {{ request()->routeIs('kiosk.*') ? 'is-active' : '' }}">
                            Kios Gerbang
                        </a>
                        <a href="{{ route('gates.combo.show', ['gate' => 'GB-WATES']) }}" class="nav-link {{ request()->routeIs('gates.combo.*') ? 'is-active' : '' }}">
                            Gerbang TV
                        </a>
                    @endcan

                    @if(auth()->user()->isAdmin() || auth()->user()->isKepsek() || auth()->user()->isWaliKelas())
                        <a href="{{ route('failover.index') }}" class="nav-link {{ request()->routeIs('failover.*') ? 'is-active' : '' }}">
                            Presensi Kelas
                        </a>
                    @endif

                    @if(auth()->user()->isAdmin() || auth()->user()->isWaliKelas())
                        <a href="{{ route('promotions.index') }}" class="nav-link {{ request()->routeIs('promotions.*') ? 'is-active' : '' }}">
                            Kenaikan Kelas
                        </a>
                    @endif

                    @can('manage-master-data')
                        <a href="{{ route('qr-cards.index') }}" class="nav-link {{ request()->routeIs('qr-cards.*') ? 'is-active' : '' }}">
                            Kartu QR
                        </a>

                        <details class="nav-dropdown" id="master-nav-dropdown">
                            <summary class="nav-link {{ $isMasterRoute ? 'is-active' : '' }}">
                                Master &#9662;
                            </summary>
                            <div class="nav-dropdown-menu">
                                <a href="{{ route('users.index') }}" class="nav-dropdown-item {{ request()->routeIs('users.*') ? 'is-active' : '' }}">
                                    User
                                </a>
                                <a href="{{ route('students.index') }}" class="nav-dropdown-item {{ request()->routeIs('students.*') ? 'is-active' : '' }}">
                                    Murid
                                </a>
                                <a href="{{ route('student-photos.index') }}" class="nav-dropdown-item {{ request()->routeIs('student-photos.*') ? 'is-active' : '' }}">
                                    Foto Siswa
                                </a>
                                <a href="{{ route('classrooms.index') }}" class="nav-dropdown-item {{ request()->routeIs('classrooms.*') ? 'is-active' : '' }}">
                                    Kelas
                                </a>
                                <a href="{{ route('settings.level.edit') }}" class="nav-dropdown-item {{ request()->routeIs('settings.*') ? 'is-active' : '' }}">
                                    Jenjang
                                </a>
                                <a href="{{ route('gates.index') }}" class="nav-dropdown-item {{ request()->routeIs('gates.*') ? 'is-active' : '' }}">
                                    Gerbang
                                </a>
                            </div>
                        </details>
                    @endcan
                </nav>

                <div class="user-meta">
                    <span>{{ auth()->user()->name }}</span>
                    <span class="user-role">{{ auth()->user()->role->label() }}</span>
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn-link">Keluar</button>
                    </form>
                </div>
            </div>
        </header>
    @endauth

    <main class="container">
        @if(session('status'))
            <div class="notice">{{ session('status') }}</div>
        @endif

        @if($errors->any())
            <div class="notice notice-error">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>

    @auth
        <script>
            document.addEventListener('click', (event) => {
                const dropdown = document.getElementById('master-nav-dropdown');
                if (dropdown && dropdown.open && !dropdown.contains(event.target)) {
                    dropdown.open = false;
                }
            });
        </script>
    @endauth
    @stack('scripts')
</body>
</html>