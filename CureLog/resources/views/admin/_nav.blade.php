<div class="profile-heading">

    <span class="eyebrow">
        ADMIN / APOTEKER
    </span>

    <h1>
        {{ $heading }}
    </h1>

</div>

<nav class="admin-tabs" aria-label="Menu admin">

    <a href="{{ route('admin.prices.index') }}" @class(['active' => request()->routeIs('admin.prices.*')])>Harga</a>
    <a href="{{ route('admin.drugs.index') }}" @class(['active' => request()->routeIs('admin.drugs.*')])>Obat</a>
    <a href="{{ route('admin.pharmacies.index') }}" @class(['active' => request()->routeIs('admin.pharmacies.*')])>Apotek</a>
    <a href="{{ route('admin.symptoms.index') }}" @class(['active' => request()->routeIs('admin.symptoms.*')])>Keluhan</a>
    <a href="{{ route('admin.providers.index') }}" @class(['active' => request()->routeIs('admin.providers.*')])>Dokter &amp; RS</a>
    <a href="{{ route('admin.tickets.index') }}" @class(['active' => request()->routeIs('admin.tickets.*')])>Pengaduan</a>
    <a href="{{ route('admin.feedback.index') }}" @class(['active' => request()->routeIs('admin.feedback.*')])>Feedback</a>
    <a href="{{ route('admin.premium.index') }}" @class(['active' => request()->routeIs('admin.premium.*')])>Metrik</a>

</nav>

@include('partials.flash')
