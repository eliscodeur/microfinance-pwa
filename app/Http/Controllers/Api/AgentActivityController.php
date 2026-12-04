<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SyncBatch;
use App\Services\AgentActivityIngestService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AgentActivityController extends Controller
{
    public function store(Request $request, AgentActivityIngestService $activityIngest)
    {
        $validated = $request->validate([
            'events' => ['required', 'array', 'min:1', 'max:200'],
            'events.*.uuid' => ['required', 'uuid'],
            'events.*.event' => ['required', 'string', Rule::in(AgentActivityIngestService::EVENTS)],
            'events.*.occurred_at' => ['required', 'date'],
            'events.*.connectivity' => ['required', Rule::in(['online', 'offline'])],
            'events.*.device_id' => ['required', 'string', 'max:64'],
            'events.*.sequence' => ['required', 'integer', 'min:1'],
            'events.*.entity_type' => ['nullable', 'string', 'max:64'],
            'events.*.entity_uid' => ['nullable', 'string', 'max:191'],
            'events.*.payload' => ['nullable', 'array'],
            'sync_uuid' => ['nullable', 'string', 'max:191'],
        ]);

        $agent = $request->user()->agent;
        if (! $agent || ! $agent->actif) {
            return response()->json([
                'success' => false,
                'message' => 'Le compte agent est introuvable ou désactivé.',
            ], 403);
        }

        $belongsToAgentBatch = ! empty($validated['sync_uuid'])
            && SyncBatch::query()
                ->where('sync_uuid', $validated['sync_uuid'])
                ->where('agent_id', $agent->id)
                ->exists();

        if (! $agent->can_sync && ! $belongsToAgentBatch) {
            return response()->json([
                'success' => false,
                'message' => 'La synchronisation n’est pas autorisée pour ce compte.',
            ], 403);
        }

        $accepted = $activityIngest->ingest(
            $agent,
            $validated['events'],
            $request,
            $validated['sync_uuid'] ?? null
        );

        return response()->json([
            'success' => true,
            'accepted_event_uuids' => $accepted,
            'server_time' => now()->toIso8601String(),
            'offline_access_until' => now()->addDays(7)->toIso8601String(),
        ]);
    }
}
