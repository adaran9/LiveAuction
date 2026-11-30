<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Interfaces\VerificationServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VerificationController extends Controller
{
    public function __construct(private readonly VerificationServiceInterface $verification) {}

    public function index(): Response
    {
        return Inertia::render('admin/Verifications', ['requests' => $this->verification->pending()]);
    }

    public function approve(Request $request, int $verification): RedirectResponse
    {
        $this->verification->approve($verification, (int) $request->user()?->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Seller verified.')]);

        return back();
    }

    public function reject(Request $request, int $verification): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'min:3', 'max:200']]);
        $this->verification->reject($verification, (int) $request->user()?->id, $data['note']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request rejected.')]);

        return back();
    }
}
