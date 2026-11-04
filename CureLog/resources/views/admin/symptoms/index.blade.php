@extends('layouts.app')

@section('title', 'Admin Keluhan')

@section('content')

<div class="container medication-container">

    @include('admin._nav', ['heading' => 'Kelola Keluhan'])

    <div class="admin-toolbar">
        <a href="{{ route('admin.symptoms.create') }}" class="btn btn-primary btn-small">+ Tambah Keluhan</a>
    </div>

    <section class="profile-card">

        @if ($symptoms->isEmpty())

            <p class="dose-empty">Belum ada keluhan.</p>

        @else

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th scope="col">Keluhan</th>
                            <th scope="col">Tingkat</th>
                            <th scope="col">Obat</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($symptoms as $symptom)

                            <tr>

                                <th scope="row">
                                    {{ $symptom->name }}
                                    <small>{{ $symptom->keywords }}</small>
                                </th>

                                <td>{{ \App\Models\Symptom::LEVELS[$symptom->level] ?? $symptom->level }}</td>

                                <td>{{ $symptom->drugs->pluck('name')->join(', ') ?: '-' }}</td>

                                <td>
                                    @if ($symptom->validated_at)
                                        <span class="medication-badge">Tervalidasi</span>
                                        <small>
                                            {{ $symptom->validated_at->format('d/m/Y') }}
                                            @if ($symptom->validator)
                                                · {{ $symptom->validator->name }}
                                            @endif
                                        </small>
                                    @else
                                        <span class="medication-badge low">Menunggu validasi</span>
                                    @endif
                                </td>

                                <td>

                                    <div class="admin-actions">

                                        @unless ($symptom->validated_at)
                                            <form method="POST" action="{{ route('admin.symptoms.validate', $symptom) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-small">Validasi</button>
                                            </form>
                                        @endunless

                                        <a href="{{ route('admin.symptoms.edit', $symptom) }}" class="btn btn-outline btn-small">Ubah</a>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.symptoms.destroy', $symptom) }}"
                                            data-confirm="Hapus keluhan {{ $symptom->name }}?"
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

            @include('partials.pager', ['paginator' => $symptoms])

        @endif

    </section>

</div>

@endsection
