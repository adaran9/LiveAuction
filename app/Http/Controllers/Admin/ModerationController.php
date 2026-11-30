<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Interfaces\ModerationServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ModerationController extends Controller
{
    public function __construct(private readonly ModerationServiceInterface $moderation) {}

    public function listings(Request $request): Response
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:80'], 'hidden' => ['nullable', 'boolean']]);

        return Inertia::render('admin/Listings', [
            'auctions' => $this->moderation->listings($data['q'] ?? null, (bool) ($data['hidden'] ?? false)),
            'q' => $data['q'] ?? null,
            'hiddenOnly' => (bool) ($data['hidden'] ?? false),
        ]);
    }

    public function hide(Request $request, int $auction): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:200']]);
        $this->moderation->hide($auction, (int) $request->user()?->id, $data['reason']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Listing hidden.')]);

        return back();
    }

    public function restore(int $auction): RedirectResponse
    {
        $this->moderation->restore($auction);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Listing restored.')]);

        return back();
    }

    public function reports(): Response
    {
        return Inertia::render('admin/Reports', ['reports' => $this->moderation->openReports()]);
    }

    public function dismiss(Request $request, int $report): RedirectResponse
    {
        $this->moderation->dismiss($report, (int) $request->user()?->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Report dismissed.')]);

        return back();
    }
}
