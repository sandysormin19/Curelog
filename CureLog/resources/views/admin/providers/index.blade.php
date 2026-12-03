@extends('layouts.app')

@section('title', 'Admin Dokter & RS')

@section('content')

<div class="container medication-container">

    @include('admin._nav', ['heading' => 'Kelola Dokter & RS'])

    <div class="admin-toolbar">
        <a href="{{ route('admin.providers.create') }}" class="btn btn-primary btn-small">+ Tambah Data</a>
    </div>

    <section class="profile-card">

        @if ($providers->isEmpty())

            <p class="dose-empty">Belum ada data.</p>

        @else

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Spesialisasi</th>
                            <th scope="col">Kota</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($providers as $provider)

                            <tr>

                                <th scope="row">
                                    {{ $provider->name }}
                                    <small>
                                        {{ \App\Models\HealthProvider::TYPES[$provider->type] ?? $provider->type }}
                                        @if ($provider->is_sponsored)
                                            · Sponsor
                                        @endif
                                    </small>
                                </th>

                                <td>{{ $provider->specialty }}</td>

                                <td>{{ $provider->city }}</td>

                                <td>
                                    @if ($provider->validated_at)
                                        <span class="medication-badge">Tervalidasi</span>
                                        <small>
                                            {{ $provider->validated_at->format('d/m/Y') }}
                                            @if ($provider->validator)
                                                · {{ $provider->validator->name }}
                                            @endif
                                        </small>
                                    @else
                                        <span class="medication-badge low">Menunggu validasi</span>
                                    @endif
                                </td>

                                <td>

                                    <div class="admin-actions">

                                        @unless ($provider->validated_at)
                                            <form method="POST" action="{{ route('admin.providers.validate', $provider) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-small">Validasi</button>
                                            </form>
                                        @endunless

                                        <a href="{{ route('admin.providers.edit', $provider) }}" class="btn btn-outline btn-small">Ubah</a>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.providers.destroy', $provider) }}"
                                            data-confirm="Hapus {{ $provider->name }}?"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-small">Hapus</button>
                                        </form>

                                    </div>

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            @include('partials.pager', ['paginator' => $providers])

        @endif

    </section>

</div>

@endsection
