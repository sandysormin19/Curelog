<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">

    <title>Obat Hari Ini - Cure Log</title>

    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>

<body class="senior-page">

<main class="senior-main">

    <h1>Obat Hari Ini</h1>

    <p class="senior-greeting">Halo, {{ $user->name }}</p>

    @if (session('success'))
        <p class="senior-flash" role="status">{{ session('success') }}</p>
    @endif

    @forelse ($doses as $dose)

        <section class="senior-dose senior-{{ $dose['status'] }}">

            <p class="senior-time">
                Pukul {{ $dose['schedule']->time }}
                @if ($dose['scheduledAt']->isYesterday())
                    (kemarin)
                @endif
            </p>

            <h2>{{ $dose['medication']->name }}</h2>

            <p class="senior-amount">{{ $dose['medication']->doseLabel() }}</p>

            @if ($dose['status'] === \App\Models\DoseLog::TAKEN)

                <p class="senior-done">✓ Sudah diminum</p>

            @else

                @if ($dose['status'] === \App\Models\DoseLog::MISSED)
                    <p class="senior-missed">Terlewat. Tekan tombol jika sudah diminum.</p>
                @elseif ($dose['status'] === \App\Models\DoseLog::SNOOZED)
                    <p class="senior-amount">Diingatkan lagi pukul {{ $dose['log']->snoozed_until->format('H:i') }}</p>
                @elseif ($dose['status'] === \App\Services\DoseTracker::UPCOMING)
                    <p class="senior-amount">Belum waktunya</p>
                @endif

                <form method="POST" action="{{ $dose['takeUrl'] }}">
                    @csrf
                    <input type="hidden" name="date" value="{{ $dose['scheduledAt']->format('Y-m-d') }}">

                    <button type="submit" class="senior-button senior-button-primary">Sudah Diminum</button>
                </form>

                @if ($dose['status'] === \App\Services\DoseTracker::DUE)
                    <form method="POST" action="{{ $dose['snoozeUrl'] }}">
                        @csrf
                        <input type="hidden" name="date" value="{{ $dose['scheduledAt']->format('Y-m-d') }}">

                        <button type="submit" class="senior-button">Ingatkan {{ \App\Services\DoseTracker::SNOOZE_MINUTES }} Menit Lagi</button>
                    </form>
                @endif

            @endif

        </section>

    @empty

        <p class="senior-amount">Tidak ada jadwal obat hari ini.</p>

    @endforelse

    <p class="senior-emergency">Kondisi darurat? Hubungi <strong>119</strong> atau minta bantuan keluarga.</p>

</main>

</body>
</html>
