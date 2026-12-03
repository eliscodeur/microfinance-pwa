<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AgentActivityLog;
use App\Models\AuditLogAccess;
use App\Support\AuditValueSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AgentAuditLogController extends Controller
{
    private const EVENT_LABELS = [
        'agent_session_opened' => 'Connexion réussie',
        'agent_session_denied' => 'Connexion serveur refusée',
        'agent_session_closed' => 'Déconnexion',
        'agent_session_locked' => 'Verrouillage de session',
        'agent_local_unlock_failed' => 'Échec du PIN local',
        'agent_offline_session_expired' => 'Expiration de l’accès hors ligne',
        'agent_pin_changed' => 'Modification du PIN',
        'agent_collecte_recorded' => 'Collecte enregistrée',
        'agent_collecte_updated' => 'Collecte corrigée',
        'agent_collecte_cancelled' => 'Collecte annulée',
        'agent_cycle_opened' => 'Cycle ouvert',
        'agent_cycle_closed' => 'Cycle clôturé',
        'agent_sync_started' => 'Synchronisation démarrée',
        'agent_sync_submitted' => 'Synchronisation transmise',
        'agent_sync_completed' => 'Synchronisation confirmée',
        'agent_sync_failed' => 'Échec de synchronisation',
        'agent_connectivity_changed' => 'État de connexion modifié',
    ];

    private const SECURITY_EVENTS = [
        'agent_session_denied',
        'agent_local_unlock_failed',
        'agent_offline_session_expired',
        'agent_sync_failed',
    ];

    public function index(Request $request, AuditValueSanitizer $sanitizer)
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredActivities($filters);

        $total = (clone $query)->count();
        $agentCount = (clone $query)->distinct()->count('agent_id');
        $offlineCount = (clone $query)->where('connectivity', 'offline')->count();
        $securityCount = (clone $query)->whereIn('event', self::SECURITY_EVENTS)->count();

        $activities = (clone $query)
            ->with(['agent.user'])
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $activities->getCollection()->transform(function (AgentActivityLog $activity) use ($sanitizer) {
            $activity->safe_payload = $sanitizer->sanitize((array) $activity->payload);
            $activity->event_label = self::EVENT_LABELS[$activity->event] ?? $activity->event;

            return $activity;
        });

        $filtersQuery = AgentActivityLog::query();

        return view('admin.audit-logs.agents', [
            'activities' => $activities,
            'filters' => $filters,
            'total' => $total,
            'agentCount' => $agentCount,
            'offlineCount' => $offlineCount,
            'securityCount' => $securityCount,
            'securityEvents' => self::SECURITY_EVENTS,
            'agents' => Agent::query()->with('user')->orderBy('code_agent')->get(),
            'events' => self::EVENT_LABELS,
            'entityTypes' => (clone $filtersQuery)->whereNotNull('entity_type')->distinct()->orderBy('entity_type')->pluck('entity_type'),
            'recentAccesses' => AuditLogAccess::query()
                ->with('user')
                ->whereIn('action', ['agents_view', 'agents_export'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(10)
                ->get(),
        ]);
    }

    public function export(Request $request, AuditValueSanitizer $sanitizer)
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredActivities($filters);
        $total = (clone $query)->count();

        $this->recordAccess($request, 'agents_export', $filters, $total);

        return response()->streamDownload(function () use ($query, $sanitizer) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, [
                'Reçu par le serveur',
                'Date de l’événement sur l’appareil',
                'Agent',
                'Action',
                'État de connexion',
                'Type d’opération',
                'Référence opération',
                'Référence synchronisation',
                'Appareil',
                'Séquence appareil',
                'Adresse IP',
                'Détails',
            ], ';', '"', '');

            (clone $query)
                ->with('agent.user')
                ->orderBy('received_at')
                ->orderBy('id')
                ->chunk(500, function ($activities) use ($output, $sanitizer) {
                    foreach ($activities as $activity) {
                        $payload = $sanitizer->sanitize((array) $activity->payload);
                        $agent = $activity->agent;
                        $agentName = $agent?->nom ?: ($agent?->user?->name ?? 'Compte indisponible');

                        fputcsv($output, [
                            optional($activity->received_at)->toIso8601String(),
                            optional($activity->occurred_at)->toIso8601String(),
                            $this->csvSafe(($agent?->code_agent ?? 'Agent supprimé') . ' — ' . $agentName),
                            $this->csvSafe(self::EVENT_LABELS[$activity->event] ?? $activity->event),
                            $this->csvSafe($activity->connectivity ?? ''),
                            $this->csvSafe($activity->entity_type ?? ''),
                            $this->csvSafe($activity->entity_uid ?? ''),
                            $this->csvSafe($activity->sync_uuid ?? ''),
                            $this->csvSafe($activity->device_id ?? ''),
                            (string) ($activity->sequence ?? ''),
                            $this->csvSafe($activity->ip_address ?? ''),
                            $this->csvSafe(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)),
                        ], ';', '"', '');
                    }
                });

            fclose($output);
        }, 'journal-agents-terrain-' . now()->format('Y-m-d_H-i-s') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $dateToRules = ['nullable', 'date'];
        if ($request->filled('date_from')) {
            $dateToRules[] = 'after_or_equal:date_from';
        }

        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => $dateToRules,
            'agent_id' => ['nullable', 'integer', 'exists:agents,id'],
            'event' => ['nullable', 'string', Rule::in(array_keys(self::EVENT_LABELS))],
            'entity_type' => ['nullable', 'string', 'max:64'],
            'connectivity' => ['nullable', Rule::in(['online', 'offline'])],
            'reference' => ['nullable', 'string', 'max:191'],
            'group_by' => ['nullable', Rule::in(['agent', 'event'])],
        ]);

        return [
            'date_from' => $validated['date_from'] ?? now()->subDays(30)->toDateString(),
            'date_to' => $validated['date_to'] ?? now()->toDateString(),
            'agent_id' => $validated['agent_id'] ?? null,
            'event' => $validated['event'] ?? null,
            'entity_type' => $validated['entity_type'] ?? null,
            'connectivity' => $validated['connectivity'] ?? null,
            'reference' => $validated['reference'] ?? null,
            'group_by' => $validated['group_by'] ?? 'agent',
        ];
    }

    private function filteredActivities(array $filters): Builder
    {
        $receivedFrom = Carbon::parse($filters['date_from'])->startOfDay();
        $receivedUntil = Carbon::parse($filters['date_to'])->addDay()->startOfDay();

        return AgentActivityLog::query()
            ->where('received_at', '>=', $receivedFrom)
            ->where('received_at', '<', $receivedUntil)
            ->when($filters['agent_id'], function (Builder $query, $agentId) {
                $query->where('agent_id', $agentId);
            })
            ->when($filters['event'], function (Builder $query, $event) {
                $query->where('event', $event);
            })
            ->when($filters['entity_type'], function (Builder $query, $entityType) {
                $query->where('entity_type', $entityType);
            })
            ->when($filters['connectivity'], function (Builder $query, $connectivity) {
                $query->where('connectivity', $connectivity);
            })
            ->when($filters['reference'], function (Builder $query, string $reference) {
                $query->where(function (Builder $query) use ($reference) {
                    $query->where('entity_uid', 'like', '%' . $reference . '%')
                        ->orWhere('sync_uuid', 'like', '%' . $reference . '%');
                });
            });
    }

    private function recordAccess(Request $request, string $action, array $filters, int $resultCount): void
    {
        AuditLogAccess::create([
            'user_id' => $request->user()->id,
            'actor_name' => $request->user()->name,
            'actor_email' => $request->user()->email,
            'action' => $action,
            'filters' => $filters,
            'result_count' => $resultCount,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

    private function csvSafe(?string $value): string
    {
        if ($value !== '' && preg_match('/^[\s]*[=+\-@]/u', $value)) {
            return "'" . $value;
        }

        return $value ?? '';
    }
}
