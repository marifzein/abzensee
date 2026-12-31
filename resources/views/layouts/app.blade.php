<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Presensi Harian')</title>   
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.6.0/fonts/remixicon.css">
    
    @stack('styles')

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    @auth
        @include('layouts.navbar')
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
                    ['master-nav-dropdown', 'recap-nav-dropdown', 'user-nav-dropdown'].forEach((id) => {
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