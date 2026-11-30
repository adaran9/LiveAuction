<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Interfaces\DisputeServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DisputeController extends Controller
{
    public function __construct(private readonly DisputeServiceInterface $disputes) {}

    public function index(): Response
    {
        return Inertia::render('admin/Disputes', ['disputes' => $this->disputes->openDisputes()]);
    }

    public function resolve(Request $request, int $dispute): RedirectResponse
    {
        /** @var array{decision: 'refund'|'reject', note: string} $data */
        $data = $request->validate([
            'decision' => ['required', Rule::in(['refund', 'reject'])],
            'note' => ['required', 'string', 'min:3', 'max:300'],
        ]);
        $this->disputes->resolve($dispute, (int) $request->user()?->id, $data['decision'], $data['note']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Dispute resolved.')]);

        return back();
    }
}
