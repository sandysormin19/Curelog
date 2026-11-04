@extends('layouts.app')

@section('title', 'Admin Feedback')

@section('content')

<div class="container medication-container">

    @include('admin._nav', ['heading' => 'Feedback Halaman Utama'])

    <div class="medication-alert" role="note">
        Enam feedback terbaru tampil publik di halaman utama. Hapus yang tidak pantas atau memuat data pribadi.
    </div>

    <section class="profile-card">

        @if ($feedbacks->isEmpty())

            <p class="dose-empty">Belum ada feedback.</p>

        @else

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th scope="col">Pengirim</th>
                            <th scope="col">Pesan</th>
                            <th scope="col">Dikirim</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($feedbacks as $feedback)

                            <tr>

                                <th scope="row">
                                    {{ $feedback->name }}
                                    @if ($feedback->email)
                                        <small><a href="mailto:{{ $feedback->email }}">{{ $feedback->email }}</a></small>
                                    @endif
                                </th>

                                <td class="ticket-text">{{ $feedback->message }}</td>

                                <td>{{ $feedback->created_at->format('d/m/Y H:i') }}</td>

                                <td>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.feedback.destroy', $feedback) }}"
                                        data-confirm="Hapus feedback dari {{ $feedback->name }}?"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-small">Hapus</button>
                                    </form>
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            @include('partials.pager', ['paginator' => $feedbacks])

        @endif

    </section>

</div>

@endsection
