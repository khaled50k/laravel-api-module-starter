<?php

declare(strict_types=1);

namespace Modules\Audit\Services;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class AuditService
{
    /**
     * Get activity logs with filters.
     */
    public function getLogs(array $filters = []): LengthAwarePaginator
    {
        $query = Activity::query()
            ->with(['causer', 'subject'])
            ->orderBy('created_at', 'desc');

        // Filter by user (causer)
        if (! empty($filters['user_id'])) {
            $query->where('causer_id', $filters['user_id'])
                ->where('causer_type', User::class);
        }

        // Filter by event type
        if (! empty($filters['event'])) {
            $query->where('event', $filters['event']);
        }

        // Filter by description (search)
        if (! empty($filters['search'])) {
            $query->where('description', 'like', "%{$filters['search']}%");
        }

        // Filter by subject type
        if (! empty($filters['subject_type'])) {
            $query->where('subject_type', $filters['subject_type']);
        }

        // Filter by date range
        if (! empty($filters['start_date'])) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        // Filter by log name
        if (! empty($filters['log_name'])) {
            $query->where('log_name', $filters['log_name']);
        }

        $perPage = $filters['per_page'] ?? 25;

        return $query->paginate($perPage);
    }

    /**
     * Get a specific log by ID.
     */
    public function getById(int|string $id): ?Activity
    {
        return Activity::with(['causer', 'subject'])->find($id);
    }

    /**
     * Get logs by user.
     */
    public function getByUser(string $userId, array $filters = []): LengthAwarePaginator
    {
        return $this->getLogs(array_merge($filters, ['user_id' => $userId]));
    }

    /**
     * Get logs by model.
     */
    public function getByModel(string $modelType, string $modelId, array $filters = []): LengthAwarePaginator
    {
        $query = Activity::query()
            ->with(['causer', 'subject'])
            ->where('subject_type', $modelType)
            ->where('subject_id', $modelId)
            ->orderBy('created_at', 'desc');

        $perPage = $filters['per_page'] ?? 25;

        return $query->paginate($perPage);
    }

    /**
     * Get audit statistics.
     */
    public function getStatistics(int $days = 30): array
    {
        $startDate = now()->subDays($days);

        // Total activities
        $totalActivities = Activity::where('created_at', '>=', $startDate)->count();

        // Activities by event
        $byEvent = Activity::where('created_at', '>=', $startDate)
            ->select('event', DB::raw('count(*) as count'))
            ->groupBy('event')
            ->pluck('count', 'event')
            ->toArray();

        // Activities by day
        $byDay = Activity::where('created_at', '>=', $startDate)
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();

        // Most active users
        $mostActiveUsers = Activity::where('created_at', '>=', $startDate)
            ->whereNotNull('causer_id')
            ->select('causer_id', 'causer_type', DB::raw('count(*) as count'))
            ->groupBy('causer_id', 'causer_type')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                $user = $item->causer;
                return [
                    'user_id' => $item->causer_id,
                    'user_name' => $user?->name ?? 'Unknown',
                    'count' => $item->count,
                ];
            });

        // Activities by subject type
        $bySubjectType = Activity::where('created_at', '>=', $startDate)
            ->whereNotNull('subject_type')
            ->select('subject_type', DB::raw('count(*) as count'))
            ->groupBy('subject_type')
            ->pluck('count', 'subject_type')
            ->map(fn ($count, $type) => [
                'type' => class_basename($type),
                'count' => $count,
            ])
            ->values()
            ->toArray();

        return [
            'period_days' => $days,
            'total_activities' => $totalActivities,
            'by_event' => $byEvent,
            'by_day' => $byDay,
            'most_active_users' => $mostActiveUsers,
            'by_subject_type' => $bySubjectType,
        ];
    }

    /**
     * Get activity timeline.
     */
    public function getTimeline(array $filters = []): Collection
    {
        $limit = $filters['limit'] ?? 50;

        $query = Activity::query()
            ->with(['causer', 'subject'])
            ->orderBy('created_at', 'desc')
            ->limit($limit);

        if (! empty($filters['user_id'])) {
            $query->where('causer_id', $filters['user_id']);
        }

        return $query->get()->map(function ($activity) {
            return [
                'id' => $activity->id,
                'description' => $activity->description,
                'event' => $activity->event,
                'subject_type' => $activity->subject_type ? class_basename($activity->subject_type) : null,
                'subject_id' => $activity->subject_id,
                'causer' => $activity->causer ? [
                    'id' => $activity->causer->id,
                    'name' => $activity->causer->name,
                ] : null,
                'properties' => $activity->properties,
                'created_at' => $activity->created_at->toIso8601String(),
                'human_time' => $activity->created_at->diffForHumans(),
            ];
        });
    }

    /**
     * Queue an export job.
     */
    public function queueExport(User $user, array $filters): void
    {
        // In a real implementation, this would dispatch a job
        // For now, we'll just note that this would be queued
        activity()
            ->causedBy($user)
            ->withProperties(['filters' => $filters])
            ->log('Audit log export requested');
    }

    /**
     * Clean old logs.
     */
    public function cleanOldLogs(int $days = 90): int
    {
        return Activity::where('created_at', '<', now()->subDays($days))->delete();
    }
}
