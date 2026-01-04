<?php

declare(strict_types=1);

namespace Modules\Audit\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Audit\Requests\AuditModelRequest;
use Modules\Audit\Requests\AuditStatisticsRequest;
use Modules\Audit\Requests\ExportAuditRequest;
use Modules\Audit\Resources\AuditLogResource;
use Modules\Audit\Services\AuditService;
use Modules\Core\Abstracts\BaseController;

class AuditController extends BaseController
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Get all audit logs with filtering.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('view audit-logs');

        $logs = $this->auditService->getLogs($request->all());

        return $this->paginated($logs, AuditLogResource::class);
    }

    /**
     * Get a specific audit log.
     */
    public function show(string $id): JsonResponse
    {
        $this->authorize('view audit-logs');

        $log = $this->auditService->getById($id);

        if (! $log) {
            return $this->notFound('Audit log not found');
        }

        return $this->success(
            new AuditLogResource($log),
            'Audit log retrieved successfully'
        );
    }

    /**
     * Get audit logs for a specific user.
     */
    public function forUser(Request $request, string $userId): JsonResponse
    {
        $this->authorize('view audit-logs');

        $logs = $this->auditService->getByUser($userId, $request->all());

        return $this->paginated($logs, AuditLogResource::class);
    }

    /**
     * Get audit logs for a specific model.
     */
    public function forModel(AuditModelRequest $request): JsonResponse
    {
        $logs = $this->auditService->getByModel(
            $request->input('model_type'),
            $request->input('model_id'),
            $request->all()
        );

        return $this->paginated($logs, AuditLogResource::class);
    }

    /**
     * Get audit statistics.
     */
    public function statistics(AuditStatisticsRequest $request): JsonResponse
    {
        $days = (int) $request->input('days', 30);
        $stats = $this->auditService->getStatistics($days);

        return $this->success($stats, 'Audit statistics retrieved');
    }

    /**
     * Get activity timeline.
     */
    public function timeline(Request $request): JsonResponse
    {
        $this->authorize('view audit-logs');

        $timeline = $this->auditService->getTimeline($request->all());

        return $this->success($timeline, 'Activity timeline retrieved');
    }

    /**
     * Export audit logs.
     */
    public function export(ExportAuditRequest $request): JsonResponse
    {
        $this->auditService->queueExport(
            $request->user(),
            $request->validated()
        );

        return $this->success(
            null,
            'Export has been queued. You will be notified when it is ready.'
        );
    }
}
