<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kustom Fitur - Cure Log</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|bricolage-grotesque:600,700" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>
<body>

<header class="navbar app-navbar">
    <div class="container nav-inner">
        <a href="{{ url('/') }}" class="logo">
            <span class="logo-icon">+</span>
            <span>Cure Log</span>
        </a>

        <div class="nav-actions">
            @auth
                <a href="{{ route('medications.index') }}" class="btn btn-primary btn-small">Obat Saya</a>
            @endauth

            <a href="{{ url('/') }}" class="btn btn-outline btn-small">Kembali</a>
        </div>
    </div>
</header>

<main class="profile-page">

    <div class="container profile-container">

        <div class="profile-heading">

            <span class="eyebrow">CUSTOMIZE</span>

            <h1>Kustom Fitur</h1>

            <p>
                Sesuaikan cara Cure Log mengingatkan Anda. Notifikasi di dalam web selalu aktif,
                dan pengaturan ini tersimpan di akun Anda.
            </p>

        </div>

        @auth

            @include('partials.flash')

            @php($user = auth()->user())

            <section class="profile-card">

                <form method="POST" action="{{ route('customize.features.update') }}" class="profile-form">

                    @csrf
                    @method('PUT')

                    <span class="profile-card-label">EMAIL PENGINGAT</span>

                    <label class="checkbox-row">
                        <input type="checkbox" name="email_dose_reminders" value="1" @checked($user->email_dose_reminders)>
                        <span>Email pengingat minum obat</span>
                    </label>

                    <label class="checkbox-row">
                        <input type="checkbox" name="email_missed_alerts" value="1" @checked($user->email_missed_alerts)>
                        <span>Email saat dosis orang tua terlewat (untuk caregiver)</span>
                    </label>

                    <label class="checkbox-row">
                        <input type="checkbox" name="email_stock_alerts" value="1" @checked($user->email_stock_alerts)>
                        <span>Email saat stok obat hampir habis</span>
                    </label>

                    <span class="profile-card-label">MODE LANSIA</span>

                    <label class="checkbox-row">
                        <input type="checkbox" name="senior_mode" value="1" @checked($user->senior_mode)>
                        <span>Aktifkan mode lansia</span>
                    </label>

                    <small class="plan-note">
                        Pengingat akan berisi tautan ke halaman berhuruf besar dengan tombol "Sudah Diminum",
                        yang bisa dibuka tanpa login selama {{ \App\Http\Controllers\SeniorController::LINK_VALID_HOURS }} jam.
                        Siapa pun yang memegang tautan itu bisa melihat dan mengonfirmasi obat hari ini,
                        jadi jangan meneruskannya ke orang lain.
                    </small>

                    <div class="profile-form-actions">
                        <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
                    </div>

                </form>

                @if ($user->senior_mode)
                    <a href="{{ route('senior.open') }}" class="advice-doctor-link">Buka mode lansia →</a>
                @endif

            </section>

        @else

            <section class="profile-card medication-empty">

                <h2>Masuk untuk mengatur</h2>

                <p>Pengaturan pengingat tersimpan di akun Anda.</p>

                <a href="{{ route('login') }}" class="btn btn-primary">Masuk</a>

            </section>

        @endauth

    </div>

</main>

<footer class="footer">
    <div class="container footer-inner">
        <a href="{{ url('/') }}" class="logo footer-logo">
            <span class="logo-icon">+</span>
            <span>Cure Log</span>
        </a>

        <p>Cure Log membantu mengingatkan dan membandingkan kebutuhan obat keluarga.</p>

        <span>© {{ date('Y') }} Cure Log</span>
    </div>
</footer>

</body>
</html>
