@extends('layouts.app')

@section('title', 'Admin Harga')

@section('content')

<div class="container medication-container">

    @include('admin._nav', ['heading' => 'Kelola Harga'])

    <div class="admin-toolbar">

        @if ($pendingOnly)
            <a href="{{ route('admin.prices.index') }}" class="btn btn-outline btn-small">Tampilkan semua</a>
        @else
            <a href="{{ route('admin.prices.index', ['status' => 'pending']) }}" class="btn btn-outline btn-small">
                Menunggu validasi ({{ $pendingCount }})
            </a>
        @endif

        <a href="{{ route('admin.prices.create') }}" class="btn btn-primary btn-small">+ Tambah Harga</a>

    </div>

    <section class="profile-card">

        @if ($prices->isEmpty())

            <p class="dose-empty">Belum ada harga.</p>

        @else

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th scope="col">Obat</th>
                            <th scope="col">Apotek</th>
                            <th scope="col" class="numeric">Harga</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($prices as $price)

                            <tr>

                                <th scope="row">
                                    {{ $price->drug->label() }}
                                    <small>{{ $price->drug->package }}</small>
                                </th>

                                <td>
                                    {{ $price->pharmacy->name }}
                                    <small>{{ $price->pharmacy->city }}</small>
                                </td>

                                <td class="numeric">{{ \App\Models\DrugPrice::rupiah($price->price) }}</td>

                                <td>
                                    @if ($price->validated_at)
                                        <span class="medication-badge">Tervalidasi</span>
                                        <small>
                                            {{ $price->validated_at->format('d/m/Y') }}
                                            @if ($price->validator)
                                                · {{ $price->validator->name }}
                                            @endif
                                        </small>
                                    @else
                                        <span class="medication-badge low">Menunggu validasi</span>
                                    @endif
                                </td>

                                <td>

                                    <div class="admin-actions">

                                        @unless ($price->validated_at)
                                            <form method="POST" action="{{ route('admin.prices.validate', $price) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-small">Validasi</button>
                                            </form>
                                        @endunless

                                        <a href="{{ route('admin.prices.edit', $price) }}" class="btn btn-outline btn-small">Ubah</a>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.prices.destroy', $price) }}"
                                            data-confirm="Hapus harga {{ $price->drug->label() }} di {{ $price->pharmacy->name }}?"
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

            @include('partials.pager', ['paginator' => $prices])

        @endif

    </section>

</div>

@endsection
