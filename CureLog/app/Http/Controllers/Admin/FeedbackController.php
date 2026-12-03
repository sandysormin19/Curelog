<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;

class FeedbackController extends Controller
{
    public function index()
    {
        return view('admin.feedback.index', [
            'feedbacks' => Feedback::query()->latest()->orderByDesc('id')->paginate(30),
        ]);
    }

    public function destroy(Feedback $feedback)
    {
        $feedback->delete();

        return redirect()
            ->route('admin.feedback.index')
            ->with('success', 'Feedback dihapus dan tidak lagi tampil di halaman utama.');
    }
}
