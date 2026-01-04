<?php

namespace Modules\Audit\Tests;

use Modules\Core\Tests\ModuleTestCase;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

class AuditLogTest extends ModuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createSampleLogs();
    }

    protected function createSampleLogs(): void
    {
        activity()
            ->causedBy($this->admin)
            ->log('Test activity 1');

        activity()
            ->causedBy($this->admin)
            ->performedOn($this->admin)
            ->log('Test activity 2');

        activity()
            ->causedBy($this->admin)
            ->withProperties(['key' => 'value'])
            ->log('Test activity 3');
    }

    public function test_admin_can_list_audit_logs(): void
    {
        $response = $this->actingAsAdmin()->getJson('/api/v1/audit-logs');

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_admin_can_view_single_audit_log(): void
    {
        $log = Activity::first();

        // If no log exists (e.g. ActivityLog disabled in tests), skip
        if (!$log) {
            $this->markTestSkipped('No activity logs found.');
        }

        $response = $this->actingAsAdmin()->getJson("/api/v1/audit-logs/{$log->id}");

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => ['id', 'description', 'created_at']]);
    }

    public function test_admin_can_filter_logs_by_user(): void
    {
        $response = $this->actingAsAdmin()->getJson("/api/v1/audit-logs/user/{$this->admin->id}");

        $response->assertStatus(200);
    }

    public function test_admin_can_get_audit_statistics(): void
    {
        $response = $this->actingAsAdmin()->getJson('/api/v1/audit-logs/statistics?days=30');

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => ['total_activities', 'by_event', 'by_day']]);
    }

    public function test_admin_can_get_activity_timeline(): void
    {
        $response = $this->actingAsAdmin()->getJson('/api/v1/audit-logs/timeline');

        $response->assertStatus(200);
    }

    public function test_admin_can_request_export(): void
    {
        $response = $this->actingAsAdmin()->postJson('/api/v1/audit-logs/export', [
            'format' => 'json',
        ]);

        $this->assertApiResponse($response);
    }

    public function test_admin_can_filter_logs_by_model(): void
    {
        $response = $this->actingAsAdmin()->getJson('/api/v1/audit-logs/model?' . http_build_query([
            'model_type' => User::class,
            'model_id' => $this->admin->id,
        ]));

        $response->assertStatus(200);
    }

    public function test_unauthorized_user_cannot_view_logs(): void
    {
        $response = $this->actingAsUser()->getJson('/api/v1/audit-logs');

        $response->assertStatus(403);
    }
}
