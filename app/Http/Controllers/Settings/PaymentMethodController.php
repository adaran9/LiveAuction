<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SaveCardRequest;
use App\Interfaces\BillingServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentMethodController extends Controller
{
    public function __construct(private readonly BillingServiceInterface $billing) {}

    public function edit(Request $request): Response
    {
        return Inertia::render('settings/PaymentMethod', ['billing' => $this->billing->status((int) $request->user()?->id)]);
    }

    public function update(SaveCardRequest $request): RedirectResponse
    {
        $this->billing->saveCard((int) $request->user()?->id, $request->cardNumber());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Card saved.')]);

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->billing->removeCard((int) $request->user()?->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Card removed.')]);

        return back();
    }
}
