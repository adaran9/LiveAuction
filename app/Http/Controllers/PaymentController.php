<?php

namespace App\Http\Controllers;

use App\Interfaces\PaymentServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentServiceInterface $payments) {}

    public function show(Request $request, int $payment): Response
    {
        return Inertia::render('payments/Show', [
            'payment' => $this->payments->forBuyer($payment, (int) $request->user()?->id),
        ]);
    }

    public function pay(Request $request, int $payment): RedirectResponse
    {
        $this->payments->pay($payment, (int) $request->user()?->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment complete (simulated).')]);

        return back();
    }
}
