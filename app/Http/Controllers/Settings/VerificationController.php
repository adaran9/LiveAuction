<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Interfaces\VerificationServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VerificationController extends Controller
{
    public function __construct(private readonly VerificationServiceInterface $verification) {}

    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Verification', ['verification' => $this->verification->statusFor((int) $request->user()?->id)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 ()\-]{7,20}$/'],
            'company' => ['nullable', 'string', 'max:120'],
        ]);
        $this->verification->request((int) $request->user()?->id, $data['phone'], $data['company'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request sent. We will review it soon.')]);

        return back();
    }
}
