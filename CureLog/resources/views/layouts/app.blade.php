<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title') - Cure Log</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link
        href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|bricolage-grotesque:600,700"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>

<body>

<header class="navbar app-navbar">

    <div class="container nav-inner">

        <a href="{{ route('home') }}" class="logo">
            <span class="logo-icon">+</span>
            <span>Cure Log</span>
        </a>

        <div class="nav-actions">

            <a href="{{ route('medications.index') }}" class="btn btn-primary btn-small">
                Obat Saya
            </a>

            <a href="{{ route('advice.index') }}" class="btn btn-outline btn-small">
                Cek Keluhan
            </a>

            <a href="{{ route('prices.index') }}" class="btn btn-outline btn-small">
                Harga
            </a>

            @include('partials.notification-link')

            <a href="{{ route('care.index') }}" class="btn btn-outline btn-small">
                Keluarga
            </a>

            <a href="{{ route('profile') }}" class="btn btn-outline btn-small">
                Profile
            </a>

            @if (auth()->user()->isPartner())
                <a href="{{ route('partner.index') }}" class="btn btn-outline btn-small">
                    Mitra
                </a>
            @endif

            @if (auth()->user()->is_admin)
                <a href="{{ route('admin.home') }}" class="btn btn-outline btn-small">
                    Admin
                </a>
            @endif

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button type="submit" class="btn btn-outline btn-small">
                    Keluar
                </button>
            </form>

        </div>

    </div>

</header>

@if ($carePatient)

    <div class="care-banner" role="status">

        <div class="container care-banner-inner">

            <span>
                Anda sedang mengelola obat milik <strong>{{ $carePatient->name }}</strong>
            </span>

            <form method="POST" action="{{ route('care.exit') }}">
                @csrf

                <button type="submit" class="btn btn-white btn-small">
                    Selesai mengelola
                </button>
            </form>

        </div>

    </div>

@endif

<main class="profile-page">

    @yield('content')

</main>

<footer class="footer">

    <div class="container footer-inner">

        <a href="{{ route('home') }}" class="logo">
            <span class="logo-icon">+</span>
            <span>Cure Log</span>
        </a>

        <a href="{{ route('tickets.index') }}" class="footer-link">
            Pengaduan &amp; Saran
        </a>

        <a href="{{ route('premium.index') }}" class="footer-link">
            Paket Premium
        </a>

        <a href="{{ route('customize.features') }}" class="footer-link">
            Kustom Fitur
        </a>

        <p>
            Cure Log membantu mengingatkan dan membandingkan
            kebutuhan obat keluarga.
        </p>

        <span>
            © {{ date('Y') }} Cure Log
        </span>

    </div>

</footer>

<script>
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
</script>

@stack('scripts')

</body>
</html>
