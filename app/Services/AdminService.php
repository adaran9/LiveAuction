<?php

namespace App\Services;

use App\Interfaces\AdminServiceInterface;
use App\Models\Auction;
use App\Models\Dispute;
use App\Models\Payment;
use App\Models\Report;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class AdminService implements AdminServiceInterface
{
    public function stats(): array
    {
        $paid = Payment::query()->where('status', 'paid');
        $pending = Payment::query()->where('status', 'pending');

        return [
            'sold' => (clone $paid)->count(),
            'volume' => (int) (clone $paid)->sum('amount'),
            'earned' => (int) (clone $paid)->sum('commission') + (int) (clone $paid)->sum('auction_fee'),
            'awaitingPayment' => (clone $pending)->count(),
            'overdue' => (clone $pending)->where('due_at', '<', now())->count(),
            'live' => Auction::query()->open()->whereNull('closed_at')->count(),
            'users' => User::query()->count(),
            'blocked' => User::query()->whereNotNull('blocked_at')->count(),
            'openReports' => Report::query()->where('status', 'open')->count(),
            'pendingVerifications' => VerificationRequest::query()->where('status', 'pending')->count(),
            'openDisputes' => Dispute::query()->where('status', 'open')->count(),
        ];
    }

    public function users(?string $search, int $perPage = 25): LengthAwarePaginator
    {
        return User::query()
            ->when($search, fn (Builder $q, string $s) => $q->where(fn (Builder $q) => $q
                ->where('name', 'like', '%'.addcslashes($s, '%_\\').'%')
                ->orWhere('email', 'like', '%'.addcslashes($s, '%_\\').'%')))
            ->orderByDesc('id')
            ->paginate($perPage)->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'is_admin' => $u->is_admin,
                'blocked_at' => $u->blocked_at?->toIso8601String(),
                'blocked_reason' => $u->blocked_reason,
                'verified' => $u->verified_at !== null,
                'created_at' => $u->created_at?->toIso8601String(),
            ]);
    }

    public function block(int $userId, int $adminId, string $reason): void
    {
        $user = User::query()->findOrFail($userId);

        if ($user->id === $adminId || $user->is_admin) {
            throw ValidationException::withMessages(['user' => __('Admins cannot be blocked.')]);
        }

        $user->forceFill(['blocked_at' => now(), 'blocked_reason' => $reason])->save();
    }

    public function unblock(int $userId): void
    {
        User::query()->whereKey($userId)->update(['blocked_at' => null, 'blocked_reason' => null]);
    }
}
