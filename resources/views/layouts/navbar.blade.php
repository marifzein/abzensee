@php
    $schoolSetting = \App\Models\SchoolSetting::current();
    $currentUser = auth()->user();
    $avatarInitial = strtoupper(mb_substr(trim($currentUser->name ?? 'U'), 0, 1));
    $isMasterRoute = request()->routeIs(
        'users.*',
        'students.*',
        'student-photos.*',
        'classrooms.*',
        'settings.*',
        'gates.*'
    );
    $isRecapRoute = request()->routeIs('recaps.*');
    $isProfileRoute = request()->routeIs('password.*');
@endphp

<header class="topbar">
    <div class="topbar-inner topbar-inner--full">
        <div class="brand">
            <a href="{{ route('home') }}" class="brand-logo-link" aria-label="Abzensee">
                <img src="{{ asset('images/logo-full.png') }}" alt="Abzensee" class="brand-logo">
            </a>
            <div class="brand-meta">
                <a href="{{ route('home') }}" class="brand-title">{{ $schoolSetting->school_name }}</a>
                {{-- <span class="brand-sub">Presensi Harian</span> --}}
            </div>
        </div>

        <nav class="nav-links" aria-label="Navigasi utama">
            @can('view-reports')
                <a href="{{ route('dashboard.index') }}" class="nav-link {{ request()->routeIs('dashboard.*') ? 'is-active' : '' }}">
                    Dashboard
                </a>
            @endcan

            @if($currentUser->isSuperAdmin() || $currentUser->isAdmin() || $currentUser->isKepsek() || $currentUser->isWaliKelas())
                <a href="{{ route('failover.index') }}" class="nav-link {{ request()->routeIs('failover.*') ? 'is-active' : '' }}">
                    Presensi Kelas
                </a>
            @endif

            @if($currentUser->isSuperAdmin() || $currentUser->isAdmin() || $currentUser->isWaliKelas())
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
                            <i class="ri-user-settings-line nav-dropdown-icon"></i>
                            <span>User</span>
                        </a>
                        <a href="{{ route('students.index') }}" class="nav-dropdown-item {{ request()->routeIs('students.*') ? 'is-active' : '' }}">
                            <i class="ri-graduation-cap-line nav-dropdown-icon"></i>
                            <span>Murid</span>
                        </a>
                        <a href="{{ route('student-photos.index') }}" class="nav-dropdown-item {{ request()->routeIs('student-photos.*') ? 'is-active' : '' }}">
                            <i class="ri-camera-line nav-dropdown-icon"></i>
                            <span>Foto Siswa</span>
                        </a>
                        <a href="{{ route('classrooms.index') }}" class="nav-dropdown-item {{ request()->routeIs('classrooms.*') ? 'is-active' : '' }}">
                            <i class="ri-door-open-line nav-dropdown-icon"></i>
                            <span>Kelas</span>
                        </a>
                        <a href="{{ route('academic-periods.index') }}" class="nav-dropdown-item {{ request()->routeIs('academic-periods.*') ? 'is-active' : '' }}">
                            <i class="ri-calendar-event-line nav-dropdown-icon"></i>
                            <span>Tahun Ajaran &amp; Semester</span>
                        </a>
                        <a href="{{ route('settings.level.edit') }}" class="nav-dropdown-item {{ request()->routeIs('settings.*') ? 'is-active' : '' }}">
                            <i class="ri-equalizer-line nav-dropdown-icon"></i>
                            <span>Setting &amp; Jenjang</span>
                        </a>
                        <a href="{{ route('gates.index') }}" class="nav-dropdown-item {{ request()->routeIs('gates.*') ? 'is-active' : '' }}">
                            <i class="ri-qr-scan-2-line nav-dropdown-icon"></i>
                            <span>Gerbang Scan</span>
                        </a>
                    </div>
                </details>
            @endcan

            @if($currentUser->isSuperAdmin() || $currentUser->isAdmin() || $currentUser->isKepsek() || $currentUser->isWaliKelas())
                <details class="nav-dropdown" id="recap-nav-dropdown">
                    <summary class="nav-link {{ $isRecapRoute ? 'is-active' : '' }}">
                        Laporan &#9662;
                    </summary>
                    <div class="nav-dropdown-menu nav-dropdown-menu--single nav-dropdown-menu--right">
                        <a href="{{ route('recaps.unrecorded') }}" class="nav-dropdown-item {{ request()->routeIs('recaps.unrecorded*') ? 'is-active' : '' }}">
                            <i class="ri-user-unfollow-line nav-dropdown-icon"></i>
                            <span>Siswa Belum Tercatat</span>
                        </a>
                        <a href="{{ route('recaps.monthly') }}" class="nav-dropdown-item {{ request()->routeIs('recaps.monthly*') ? 'is-active' : '' }}">
                            <i class="ri-calendar-check-line nav-dropdown-icon"></i>
                            <span>Rekap Presensi Bulanan</span>
                        </a>
                        <a href="{{ route('recaps.semester') }}" class="nav-dropdown-item {{ request()->routeIs('recaps.semester*') ? 'is-active' : '' }}">
                            <i class="ri-file-chart-line nav-dropdown-icon"></i>
                            <span>Rekap Presensi Semester</span>
                        </a>
                    </div>
                </details>
            @endif
        </nav>

        <details class="nav-dropdown user-dropdown" id="user-nav-dropdown">
            <summary class="user-trigger {{ $isProfileRoute ? 'is-active' : '' }}" aria-label="Menu akun">
                <span class="user-trigger-text">
                    <span class="user-trigger-name">{{ $currentUser->name }}</span>
                    <span class="user-trigger-role">{{ strtoupper($currentUser->role->label()) }}</span>
                </span>
                <span class="user-avatar" aria-hidden="true">{{ $avatarInitial }}</span>
            </summary>

            <div class="nav-dropdown-menu nav-dropdown-menu--single nav-dropdown-menu--right user-dropdown-menu">
                <div class="user-menu-header">Menu Akun</div>
                <a href="{{ route('password.edit') }}" class="nav-dropdown-item {{ request()->routeIs('password.*') ? 'is-active' : '' }}">
                    <i class="ri-lock-password-line nav-dropdown-icon"></i>
                    <span>Ganti Password</span>
                </a>
                {{-- Aktifkan nanti kalau fitur ganti foto avatar sudah dibuat --}}
                {{-- <a href="#" class="nav-dropdown-item">
                    <i class="ri-account-circle-line nav-dropdown-icon"></i>
                    <span>Ganti Foto Avatar</span>
                </a> --}}
                <div class="user-menu-divider"></div>
                <form method="POST" action="{{ route('logout') }}" class="user-logout-form">
                    @csrf
                    <button type="submit" class="nav-dropdown-item nav-dropdown-item--danger">
                        <i class="ri-logout-box-r-line nav-dropdown-icon"></i>
                        <span>Logout Aplikasi</span>
                    </button>
                </form>
            </div>
        </details>
    </div>
</header>