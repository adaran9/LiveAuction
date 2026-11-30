<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auctions\StoreReportRequest;
use App\Interfaces\ModerationServiceInterface;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function __construct(private readonly ModerationServiceInterface $moderation) {}

    public function store(StoreReportRequest $request, int $auction): RedirectResponse
    {
        /** @var array{reason: string, note?: string|null} $data */
        $data = $request->validated();
        $this->moderation->report($auction, (int) $request->user()?->id, $data['reason'], $data['note'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thanks, our team will look at this listing.')]);

        return back();
    }
}
