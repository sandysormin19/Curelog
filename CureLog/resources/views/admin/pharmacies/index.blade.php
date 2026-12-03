@extends('layouts.app')

@section('title', 'Admin Apotek')

@section('content')

<div class="container medication-container">

    @include('admin._nav', ['heading' => 'Kelola Apotek'])

    <div class="admin-toolbar">
        <a href="{{ route('admin.pharmacies.create') }}" class="btn btn-primary btn-small">+ Tambah Apotek</a>
    </div>

    <section class="profile-card">

        @if ($pharmacies->isEmpty())

            <p class="dose-empty">Belum ada apotek.</p>

        @else

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th scope="col">Apotek</th>
                            <th scope="col">Alamat</th>
                            <th scope="col">Kota</th>
                            <th scope="col" class="numeric">Jumlah Harga</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($pharmacies as $pharmacy)

                            <tr>
                                <th scope="row">
                                    {{ $pharmacy->name }}
                                    @if ($pharmacy->phone)
                                        <small>{{ $pharmacy->phone }}</small>
                                    @endif
                                </th>
                                <td>{{ $pharmacy->address }}</td>
                                <td>{{ $pharmacy->city }}</td>
                                <td class="numeric">{{ $pharmacy->prices_count }}</td>
                                <td>
                                    <div class="admin-actions">

                                        <a href="{{ route('admin.pharmacies.edit', $pharmacy) }}" class="btn btn-outline btn-small">Ubah</a>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.pharmacies.destroy', $pharmacy) }}"
                                            data-confirm="Hapus {{ $pharmacy->name }} beserta semua harganya?"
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

            @include('partials.pager', ['paginator' => $pharmacies])

        @endif

    </section>

</div>

@endsection
