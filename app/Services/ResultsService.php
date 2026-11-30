<?php

namespace App\Services;

use App\Interfaces\ResultsServiceInterface;
use App\Models\Auction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ResultsService implements ResultsServiceInterface
{
    public function search(array $filters, int $perPage = 24): LengthAwarePaginator
    {
        return $this->ended($filters)->with('cover')
            ->orderByDesc('closed_at')->orderByDesc('id')
            ->paginate($perPage)->withQueryString()
            ->through(fn (Auction $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'make' => $a->make,
                'model' => $a->model,
                'year' => $a->first_registration->year,
                'mileage_km' => $a->mileage_km,
                'cover' => $a->cover?->url,
                'closed_at' => $a->closed_at?->toIso8601String(),
                'sold' => $a->winner_id !== null,
                'price' => $a->current_price,
            ]);
    }

    public function models(array $filters): array
    {
        // Small archive: medians in PHP (SQLite has no MEDIAN).
        $groups = $this->ended($filters)->whereNotNull('winner_id')->whereNotNull('current_price')
            ->get(['make', 'model', 'current_price'])
            ->groupBy(fn (Auction $a) => $a->make."\0".$a->model);

        $rows = $groups->map(function ($group) {
            $prices = $group->pluck('current_price')->map(fn ($p) => (int) $p)->sort()->values();
            $n = $prices->count();
            $median = $n % 2 === 1 ? $prices[intdiv($n, 2)] : intdiv($prices[$n / 2 - 1] + $prices[$n / 2], 2);

            return ['make' => (string) $group[0]->make, 'model' => (string) $group[0]->model, 'sold' => $n, 'median' => (int) $median];
        })->sortBy([['sold', 'desc'], ['make', 'asc'], ['model', 'asc']]);

        return array_values($rows->all());
    }

    public function makes(): array
    {
        return array_values(Auction::query()->whereNotNull('closed_at')->distinct()->orderBy('make')->pluck('make')->all());
    }

    /**
     * @param  array{make?: string|null, model?: string|null}  $filters
     * @return Builder<Auction>
     */
    private function ended(array $filters): Builder
    {
        return Auction::query()->listed()->whereNotNull('closed_at')
            ->when($filters['make'] ?? null, fn (Builder $q, string $make) => $q->where('make', $make))
            ->when($filters['model'] ?? null, fn (Builder $q, string $model) => $q->where('model', $model));
    }
}
