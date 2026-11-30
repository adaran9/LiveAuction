<?php

namespace App\Http\Controllers;

use App\Interfaces\QuestionServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class QuestionController extends Controller
{
    public function __construct(private readonly QuestionServiceInterface $questions) {}

    public function store(Request $request, int $auction): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'min:3', 'max:500']]);
        $this->questions->ask($auction, (int) $request->user()?->id, $data['body']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Question sent to the seller.')]);

        return back();
    }

    public function answer(Request $request, int $question): RedirectResponse
    {
        $data = $request->validate(['answer' => ['required', 'string', 'min:2', 'max:2000']]);
        $this->questions->answer($question, (int) $request->user()?->id, $data['answer']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Answer published.')]);

        return back();
    }
}
