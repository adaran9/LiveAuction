<?php

namespace App\Services;

use App\Interfaces\ModerationServiceInterface;
use App\Models\Auction;
use App\Models\Report;
use App\Notifications\ListingHidden;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ModerationService implements ModerationServiceInterface
{
    public function report(int $auctionId, int $userId, string $reason, ?string $note): void
    {
        $auction = Auction::query()->findOrFail($auctionId);
        $fail = fn (string $m) => ValidationException::withMessages(['reason' => __($m)]);

        if ($auction->seller_id === $userId) {
            throw $fail("You can't report your own listing.");
        }
        if (Report::query()->where('auction_id', $auctionId)->where('user_id', $userId)->where('status', 'open')->exists()) {
            throw $fail('You already reported this listing.');
        }

        Report::query()->create(['auction_id' => $auctionId, 'user_id' => $userId, 'reason' => $reason, 'note' => $note]);
    }

    public function openReports(): array
    {
        return array_values(Report::query()->with('auction:id,title,hidden_at')->where('status', 'open')
            ->orderByDesc('id')->limit(200)->get()
            ->map(fn (Report $r) => [
                'id' => $r->id,
                'reason' => $r->reason,
                'note' => $r->note,
                'status' => $r->status,
                'created_at' => $r->created_at?->toIso8601String(),
                'auction' => ['id' => $r->auction_id, 'title' => (string) $r->auction?->title, 'hidden' => $r->auction?->hidden_at !== null],
            ])->all());
    }

    public function dismiss(int $reportId, int $adminId): void
    {
        Report::query()->whereKey($reportId)->where('status', 'open')
            ->update(['status' => 'dismissed', 'resolved_by' => $adminId, 'resolved_at' => now(), 'updated_at' => now()]);
    }

    public function hide(int $auctionId, int $adminId, string $reason): void
    {
        $auction = Auction::query()->findOrFail($auctionId);

        DB::transaction(function () use ($auctionId, $adminId, $reason): void {
            Auction::query()->whereKey($auctionId)->update(['hidden_at' => now(), 'hidden_reason' => $reason, 'updated_at' => now()]);
            Report::query()->where('auction_id', $auctionId)->where('status', 'open')
                ->update(['status' => 'actioned', 'resolved_by' => $adminId, 'resolved_at' => now(), 'updated_at' => now()]);
        });

        $auction->seller?->notify(new ListingHidden($auction->id, $auction->title, $reason));
    }

    public function restore(int $auctionId): void
    {
        Auction::query()->whereKey($auctionId)->update(['hidden_at' => null, 'hidden_reason' => null, 'updated_at' => now()]);
    }

    public function listings(?string $search, bool $hiddenOnly, int $perPage = 25): LengthAwarePaginator
    {
        return Auction::query()->with('seller:id,name')
            ->withCount(['reports as open_reports' => fn (Builder $q) => $q->where('status', 'open')])
            ->when($search, fn (Builder $q, string $s) => $q->where('title', 'like', '%'.addcslashes($s, '%_\\').'%'))
            ->when($hiddenOnly, fn (Builder $q) => $q->whereNotNull('hidden_at'))
            ->orderByDesc('id')
            ->paginate($perPage)->withQueryString()
            ->through(fn (Auction $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'seller' => $a->seller?->name,
                'ends_at' => $a->ends_at->toIso8601String(),
                'closed' => $a->closed_at !== null,
                'hidden_at' => $a->hidden_at?->toIso8601String(),
                'hidden_reason' => $a->hidden_reason,
                'open_reports' => (int) $a->getAttribute('open_reports'),
            ]);
    }

    public function openReportCount(): int
    {
        return Report::query()->where('status', 'open')->count();
    }
}
