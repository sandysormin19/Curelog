@if (session('success'))

    <div class="profile-success">
        <span>✓</span>
        <span>{{ session('success') }}</span>
    </div>

@endif

@if ($errors->any())

    <div class="profile-error">

        <strong>Terjadi kesalahan</strong>

        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>

    </div>

@endif
