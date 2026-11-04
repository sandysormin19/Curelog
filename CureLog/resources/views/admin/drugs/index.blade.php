@extends('layouts.app')

@section('title', 'Admin Obat')

@section('content')

<div class="container medication-container">

    @include('admin._nav', ['heading' => 'Kelola Obat'])

    <div class="admin-toolbar">
        <a href="{{ route('admin.drugs.create') }}" class="btn btn-primary btn-small">+ Tambah Obat</a>
    </div>

    <section class="profile-card">

        @if ($drugs->isEmpty())

            <p class="dose-empty">Belum ada obat.</p>

        @else

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th scope="col">Obat</th>
                            <th scope="col">Kemasan</th>
                            <th scope="col" class="numeric">Jumlah Harga</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($drugs as $drug)

                            <tr>
                                <th scope="row">{{ $drug->label() }}</th>
                                <td>{{ $drug->package }}</td>
                                <td class="numeric">{{ $drug->prices_count }}</td>
                                <td>
                                    <div class="admin-actions">

                                        <a href="{{ route('admin.drugs.edit', $drug) }}" class="btn btn-outline btn-small">Ubah</a>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.drugs.destroy', $drug) }}"
                                            data-confirm="Hapus {{ $drug->label() }} beserta semua harganya?"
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

            @include('partials.pager', ['paginator' => $drugs])

        @endif

    </section>

</div>

@endsection
