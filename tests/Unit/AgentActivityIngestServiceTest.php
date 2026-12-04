<?php

namespace Tests\Unit;

use App\Models\Agent;
use App\Models\AgentActivityLog;
use App\Models\SyncBatch;
use App\Models\User;
use App\Http\Controllers\Api\AgentActivityController;
use App\Services\AgentActivityIngestService;
use App\Support\AuditValueSanitizer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AgentActivityIngestServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'agent_activity_test',
            'database.connections.agent_activity_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('agent_activity_test');

        Schema::create('agent_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_uuid')->unique();
            $table->unsignedBigInteger('agent_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event');
            $table->string('connectivity')->nullable();
            $table->string('entity_type')->nullable();
            $table->string('entity_uid')->nullable();
            $table->string('device_id')->nullable();
            $table->unsignedBigInteger('sequence')->nullable();
            $table->string('sync_uuid')->nullable();
            $table->json('payload')->nullable();
            $table->dateTime('occurred_at')->nullable();
            $table->dateTime('received_at');
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('audits', function (Blueprint $table) {
            $table->id();
            $table->string('user_type')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event');
            $table->string('auditable_type');
            $table->unsignedBigInteger('auditable_id');
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->text('url')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('tags')->nullable();
            $table->timestamps();
        });

        Schema::create('sync_batches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agent_id');
            $table->string('sync_uuid')->unique();
            $table->string('status');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('agent_activity_test');
        parent::tearDown();
    }

    public function test_offline_event_is_sanitized_and_retries_are_idempotent(): void
    {
        $agent = new Agent();
        $agent->setRawAttributes([
            'id' => 7,
            'user_id' => null,
            'code_agent' => 'NEC-00007',
        ], true);

        $event = [
            'uuid' => '0f22c8a9-9b67-4e16-a3d2-e62a52182580',
            'event' => 'agent_collecte_updated',
            'occurred_at' => now()->subMinutes(3)->toIso8601String(),
            'connectivity' => 'offline',
            'device_id' => 'test-device',
            'sequence' => 12,
            'entity_type' => 'collecte',
            'entity_uid' => 'collecte-1',
            'payload' => [
                'amount' => 500,
                'pin_hash' => 'must-not-be-stored',
            ],
        ];
        $service = new AgentActivityIngestService(new AuditValueSanitizer());
        $request = Request::create('/pwa/activity-events', 'POST');

        $this->assertSame([$event['uuid']], $service->ingest($agent, [$event], $request, 'sync-1'));
        $this->assertSame([$event['uuid']], $service->ingest($agent, [$event], $request, 'sync-1'));
        $this->assertSame(1, AgentActivityLog::query()->count());
        $this->assertSame('[MASQUÉ]', AgentActivityLog::query()->first()->payload['pin_hash']);
        $this->assertSame(1, DB::table('audits')->count());

        $expiredEvent = array_merge($event, [
            'uuid' => '0f22c8a9-9b67-4e16-a3d2-e62a52182581',
            'event' => 'agent_offline_session_expired',
        ]);
        $this->assertSame(
            [$expiredEvent['uuid']],
            $service->ingest($agent, [$expiredEvent], $request, 'sync-1')
        );
        $this->assertSame(2, AgentActivityLog::query()->count());
    }

    public function test_activity_events_are_not_accepted_without_sync_permission(): void
    {
        $agent = new Agent();
        $agent->setRawAttributes([
            'id' => 7,
            'user_id' => 3,
            'code_agent' => 'NEC-00007',
            'actif' => true,
            'can_sync' => false,
        ], true);

        $user = new User();
        $user->setRelation('agent', $agent);

        $request = Request::create('/pwa/activity-events', 'POST', [
            'events' => [[
                'uuid' => '0f22c8a9-9b67-4e16-a3d2-e62a52182580',
                'event' => 'agent_collecte_updated',
                'occurred_at' => now()->toIso8601String(),
                'connectivity' => 'offline',
                'device_id' => 'test-device',
                'sequence' => 1,
            ]],
        ]);
        $request->setUserResolver(fn () => $user);

        $response = (new AgentActivityController())->store(
            $request,
            new AgentActivityIngestService(new AuditValueSanitizer())
        );

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame(0, AgentActivityLog::query()->count());
        $this->assertSame(0, DB::table('audits')->count());
    }

    public function test_agent_can_submit_audit_events_for_its_existing_batch_while_sync_is_locked(): void
    {
        SyncBatch::query()->create([
            'agent_id' => 7,
            'sync_uuid' => 'sync-batch-7',
            'status' => 'pending_review',
        ]);

        $agent = new Agent();
        $agent->setRawAttributes([
            'id' => 7,
            'user_id' => 3,
            'code_agent' => 'NEC-00007',
            'actif' => true,
            'can_sync' => false,
        ], true);
        $user = new User();
        $user->setRawAttributes(['id' => 3], true);
        $agent->setRelation('user', $user);

        $event = [
            'uuid' => '0f22c8a9-9b67-4e16-a3d2-e62a52182582',
            'event' => 'agent_sync_submitted',
            'occurred_at' => now()->toIso8601String(),
            'connectivity' => 'online',
            'device_id' => 'test-device',
            'sequence' => 2,
        ];
        $request = Request::create('/pwa/activity-events', 'POST', [
            'events' => [$event],
            'sync_uuid' => 'sync-batch-7',
        ]);
        $request->setUserResolver(function () use ($user, $agent) {
            $user->setRelation('agent', $agent);
            return $user;
        });

        $response = (new AgentActivityController())->store(
            $request,
            new AgentActivityIngestService(new AuditValueSanitizer())
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame([$event['uuid']], $response->getData(true)['accepted_event_uuids']);
        $this->assertSame('sync-batch-7', AgentActivityLog::query()->first()->sync_uuid);
    }
}
