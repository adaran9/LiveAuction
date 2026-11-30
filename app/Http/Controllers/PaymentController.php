<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payments\CardRequest;
use App\Interfaces\DisputeServiceInterface;
use App\Interfaces\FeeServiceInterface;
use App\Interfaces\PaymentServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentServiceInterface $payments,
        private readonly FeeServiceInterface $fees,
        private readonly DisputeServiceInterface $disputes,
    ) {}

    public function show(Request $request, int $payment): Response
    {
        return Inertia::render('payments/Show', [
            'payment' => $this->payments->forBuyer($payment, (int) $request->user()?->id),
            'pricing' => $this->fees->forFrontend(),
            'dispute' => $this->disputes->forPayment($payment),
        ]);
    }

    public function pay(CardRequest $request, int $payment): RedirectResponse
    {
        $this->payments->pay($payment, (int) $request->user()?->id, $request->cardNumber(), $request->destination());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment complete (simulated).')]);

        return back();
    }
}
