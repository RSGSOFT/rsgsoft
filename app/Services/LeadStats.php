<?php

namespace App\Services;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Lead numbers for the admin dashboard. "Today" and "last 7 days" use the app timezone (Asia/Tashkent)
 * and count every lead received in that time, whatever its current status.
 */
class LeadStats
{
    public const LAST_DAYS = 7;

    /**
     * @return array{today: int, last_days: int, by_status: array<string, int>}
     */
    public function summary(?Carbon $now = null): array
    {
        $now ??= now();
        $startOfToday = $now->copy()->startOfDay();

        $counts = Lead::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $byStatus = [];

        foreach (LeadStatus::cases() as $status) {
            $byStatus[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return [
            'today' => Lead::query()->where('created_at', '>=', $startOfToday)->count(),
            'last_days' => Lead::query()->where('created_at', '>=', $startOfToday->copy()->subDays(self::LAST_DAYS - 1))->count(),
            'by_status' => $byStatus,
        ];
    }

    /**
     * @return Collection<int, Lead>
     */
    public function latest(int $limit = 5): Collection
    {
        return Lead::query()
            ->with(['product' => fn ($query) => $query->select(['id', 'name', 'deleted_at'])])
            ->latestFirst()
            ->limit($limit)
            ->get();
    }
}
