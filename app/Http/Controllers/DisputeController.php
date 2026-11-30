<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payments\StoreDisputeRequest;
use App\Interfaces\DisputeServiceInterface;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DisputeController extends Controller
{
    public function __construct(private readonly DisputeServiceInterface $disputes) {}

    public function store(StoreDisputeRequest $request, int $payment): RedirectResponse
    {
        /** @var array{reason: string, description: string} $data */
        $data = $request->validated();
        $this->disputes->open($payment, (int) $request->user()?->id, $data['reason'], $data['description']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Dispute opened. Our team will get back to you.')]);

        return back();
    }
}
