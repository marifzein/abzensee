<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Presensi Harian')</title>   
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    @auth
        @php
            $schoolSetting = \App\Models\SchoolSetting::current();
            $isMasterRoute = request()->routeIs(
                'users.*', 
                'students.*', 
                'student-photos.*', 
                'classrooms.*', 
                'settings.*', 
                'gates.*');
            $isRecapRoute = request()->routeIs('recaps.*');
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
                        {{-- <a href="{{ route('kiosk.index') }}" class="nav-link {{ request()->routeIs('kiosk.*') ? 'is-active' : '' }}">
                            Kios Gerbang
                        </a>
                        <a href="{{ route('gates.combo.show', ['gate' => 'GB-WATES']) }}" class="nav-link {{ request()->routeIs('gates.combo.*') ? 'is-active' : '' }}">
                            Gerbang TV
                        </a> --}}
                    @endcan

                    @if(auth()->user()->isSuperAdmin() || auth()->user()->isAdmin() || auth()->user()->isKepsek() || auth()->user()->isWaliKelas())
                        <a href="{{ route('failover.index') }}" class="nav-link {{ request()->routeIs('failover.*') ? 'is-active' : '' }}">
                            Presensi Kelas
                        </a>
                    @endif

                    @if(auth()->user()->isSuperAdmin() || auth()->user()->isAdmin() || auth()->user()->isWaliKelas())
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
                                
                                <a href="{{ route('academic-periods.index') }}" class="nav-dropdown-item {{ request()->routeIs('academic-periods.*') ? 'is-active' : '' }}">
                                    Tahun Ajaran &amp; Semester
                                </a>
                                <a href="{{ route('settings.level.edit') }}" class="nav-dropdown-item {{ request()->routeIs('settings.*') ? 'is-active' : '' }}">
                                    Setting &amp; Jenjang
                                </a>

                                <a href="{{ route('gates.index') }}" class="nav-dropdown-item {{ request()->routeIs('gates.*') ? 'is-active' : '' }}">
                                    Gerbang
                                </a>
                            </div>
                        </details>
                    @endcan

                    @if(auth()->user()->isSuperAdmin() || auth()->user()->isAdmin() || auth()->user()->isKepsek() || auth()->user()->isWaliKelas())
                        <details class="nav-dropdown" id="recap-nav-dropdown">
                            <summary class="nav-link {{ $isRecapRoute ? 'is-active' : '' }}">
                                Rekap &#9662;
                            </summary>
                            <div class="nav-dropdown-menu nav-dropdown-menu--single nav-dropdown-menu--right">
                                <a href="{{ route('recaps.semester') }}" class="nav-dropdown-item {{ request()->routeIs('recaps.semester') ? 'is-active' : '' }}">
                                    Rekap presensi Semester
                                </a>
                            </div>
                        </details>
                    @endif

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
                    ['master-nav-dropdown', 'recap-nav-dropdown'].forEach((id) => {
                        const dropdown = document.getElementById(id);
                        if (dropdown && dropdown.open && !dropdown.contains(event.target)) {
                            dropdown.open = false;
                        }
                    });
                });
            </script>
        @endauth
        
        {{-- swal2 --}}
        <script>
            (() => {
                window.swalConfirmForm = function (form, opts = {}) {
                    const title = opts.title || 'Konfirmasi';
                    const text = opts.text || 'Lanjutkan tindakan ini?';
                    const confirmText = opts.confirmText || 'Ya, Lanjutkan';
                    const cancelText = opts.cancelText || 'Batal';
                    const icon = opts.icon || 'warning';
                    const confirmColor = opts.confirmColor || '#2563eb';

                    if (typeof window.Swal === 'undefined') {
                        if (window.confirm(text)) form.submit();
                        return;
                    }

                    window.Swal.fire({
                        title,
                        text,
                        icon,
                        showCancelButton: true,
                        confirmButtonText: confirmText,
                        cancelButtonText: cancelText,
                        confirmButtonColor: confirmColor,
                        reverseButtons: true,
                    }).then((res) => {
                        if (res.isConfirmed) form.submit();
                    });
                };

                window.swalAlert = function (message, icon = 'info', title = 'Informasi') {
                    if (typeof window.Swal === 'undefined') {
                        window.alert(message);
                        return;
                    }
                    window.Swal.fire({ title, text: message, icon });
                };

                document.addEventListener('DOMContentLoaded', () => {
                    if (typeof window.Swal === 'undefined') return;

                    @if(session('status'))
                        window.Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: @json(session('status')),
                            showConfirmButton: false,
                            timer: 3200,
                            timerProgressBar: true,
                        });
                    @endif

                    @if($errors->any())
                        window.Swal.fire({
                            icon: 'error',
                            title: 'Terjadi Kesalahan',
                            text: @json($errors->first()),
                        });
                    @endif
                });
            })();
            </script>

    @stack('scripts')
</body>
</html>