<?php

namespace App\Services;

use App\Interfaces\VerificationServiceInterface;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerificationService implements VerificationServiceInterface
{
    public function statusFor(int $userId): array
    {
        $user = User::query()->findOrFail($userId);
        $last = VerificationRequest::query()->where('user_id', $userId)->latest('id')->first();

        return [
            'verified' => $user->verified_at !== null,
            'status' => $last?->status,
            'note' => $last?->status === 'rejected' ? $last->note : null,
        ];
    }

    public function request(int $userId, string $phone, ?string $company): void
    {
        $fail = fn (string $m) => ValidationException::withMessages(['phone' => __($m)]);

        if (User::query()->whereKey($userId)->whereNotNull('verified_at')->exists()) {
            throw $fail('You are already a verified seller.');
        }
        if (VerificationRequest::query()->where('user_id', $userId)->where('status', 'pending')->exists()) {
            throw $fail('Your request is already waiting for review.');
        }

        VerificationRequest::query()->create(['user_id' => $userId, 'phone' => $phone, 'company' => $company]);
    }

    public function pending(): array
    {
        return array_values(VerificationRequest::query()->with('user:id,name,email')->where('status', 'pending')
            ->orderBy('id')->get()
            ->map(fn (VerificationRequest $r) => [
                'id' => $r->id,
                'phone' => $r->phone,
                'company' => $r->company,
                'created_at' => $r->created_at?->toIso8601String(),
                'user' => ['id' => $r->user_id, 'name' => (string) $r->user?->name, 'email' => (string) $r->user?->email],
            ])->all());
    }

    public function approve(int $requestId, int $adminId): void
    {
        DB::transaction(function () use ($requestId, $adminId): void {
            $request = VerificationRequest::query()->findOrFail($requestId);
            $done = VerificationRequest::query()->whereKey($requestId)->where('status', 'pending')
                ->update(['status' => 'approved', 'reviewed_by' => $adminId, 'reviewed_at' => now(), 'updated_at' => now()]);

            if ($done === 1) {
                User::query()->whereKey($request->user_id)->update(['verified_at' => now()]);
            }
        });
    }

    public function reject(int $requestId, int $adminId, string $note): void
    {
        VerificationRequest::query()->whereKey($requestId)->where('status', 'pending')
            ->update(['status' => 'rejected', 'note' => $note, 'reviewed_by' => $adminId, 'reviewed_at' => now(), 'updated_at' => now()]);
    }

    public function pendingCount(): int
    {
        return VerificationRequest::query()->where('status', 'pending')->count();
    }
}
