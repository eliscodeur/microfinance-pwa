@extends('admin.layouts.app')

@section('content')
    @php
        $groupedActivities = $activities->getCollection()->groupBy(
            $filters['group_by'] === 'event' ? 'event' : 'agent_id',
        );
    @endphp

    <div class="container-fluid px-0">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="rounded-circle bg-primary-subtle text-primary p-2">
                        <i class="bi bi-person-lines-fill fs-5"></i>
                    </span>
                    <h1 class="h3 mb-0 fw-bold text-dark">Journal des agents de terrain</h1>
                </div>
                <p class="text-muted mb-0">Suivi des accès, opérations terrain et synchronisations hors ligne.</p>
            </div>
            @can('audits.export')
                <a class="btn btn-outline-primary px-3"
                    href="{{ route('admin.audit-logs.agents.export', request()->query()) }}">
                    <i class="bi bi-download me-2"></i>Exporter le résultat filtré
                </a>
            @endcan
        </div>

        @include('admin.audit-logs._navigation')

        <div class="alert alert-light border d-flex gap-3 align-items-start mb-4" role="note">
            <i class="bi bi-info-circle text-primary fs-5"></i>
            <div class="small text-muted">
                La période porte sur la réception serveur, horodatage de référence pour l’audit. Pour chaque activité,
                l’heure déclarée par l’appareil est également conservée et affichée séparément. Les détails sensibles,
                notamment PIN, mots de passe et jetons, sont masqués.
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-uppercase text-muted fw-semibold">Activités reçues</div>
                            <div class="fs-3 fw-bold text-dark">{{ number_format($total, 0, ',', ' ') }}</div>
                        </div>
                        <span class="rounded-3 bg-primary-subtle text-primary p-3"><i class="bi bi-list-check fs-4"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-uppercase text-muted fw-semibold">Agents concernés</div>
                            <div class="fs-3 fw-bold text-dark">{{ number_format($agentCount, 0, ',', ' ') }}</div>
                        </div>
                        <span class="rounded-3 bg-info-subtle text-info p-3"><i class="bi bi-people fs-4"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-uppercase text-muted fw-semibold">Activités hors ligne</div>
                            <div class="fs-3 fw-bold text-dark">{{ number_format($offlineCount, 0, ',', ' ') }}</div>
                        </div>
                        <span class="rounded-3 bg-warning-subtle text-warning p-3"><i class="bi bi-wifi-off fs-4"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-uppercase text-muted fw-semibold">Alertes de sécurité</div>
                            <div class="fs-3 fw-bold text-dark">{{ number_format($securityCount, 0, ',', ' ') }}</div>
                        </div>
                        <span class="rounded-3 bg-danger-subtle text-danger p-3"><i class="bi bi-shield-exclamation fs-4"></i></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-funnel me-2 text-primary"></i>Filtres et regroupement</h2>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.audit-logs.agents.index') }}" class="row g-3 align-items-end">
                    <div class="col-12 col-sm-6 col-xl-2">
                        <label for="date_from" class="form-label small fw-semibold">Reçu du</label>
                        <input type="date" id="date_from" name="date_from" class="form-control"
                            value="{{ $filters['date_from'] }}">
                    </div>
                    <div class="col-12 col-sm-6 col-xl-2">
                        <label for="date_to" class="form-label small fw-semibold">Reçu au</label>
                        <input type="date" id="date_to" name="date_to" class="form-control"
                            value="{{ $filters['date_to'] }}">
                    </div>
                    <div class="col-12 col-sm-6 col-xl-2">
                        <label for="agent_id" class="form-label small fw-semibold">Agent</label>
                        <select id="agent_id" name="agent_id" class="form-select">
                            <option value="">Tous les agents</option>
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}" @selected((string) $filters['agent_id'] === (string) $agent->id)>
                                    {{ $agent->code_agent }} — {{ $agent->nom ?: ($agent->user->name ?? 'Agent') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-2">
                        <label for="event" class="form-label small fw-semibold">Action</label>
                        <select id="event" name="event" class="form-select">
                            <option value="">Toutes les actions</option>
                            @foreach ($events as $event => $label)
                                <option value="{{ $event }}" @selected($filters['event'] === $event)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-2">
                        <label for="entity_type" class="form-label small fw-semibold">Type d’opération</label>
                        <select id="entity_type" name="entity_type" class="form-select">
                            <option value="">Toutes les opérations</option>
                            @foreach ($entityTypes as $entityType)
                                <option value="{{ $entityType }}" @selected($filters['entity_type'] === $entityType)>
                                    {{ ucfirst(str_replace('_', ' ', $entityType)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-2">
                        <label for="connectivity" class="form-label small fw-semibold">Connectivité déclarée</label>
                        <select id="connectivity" name="connectivity" class="form-select">
                            <option value="">En ligne et hors ligne</option>
                            <option value="online" @selected($filters['connectivity'] === 'online')>En ligne</option>
                            <option value="offline" @selected($filters['connectivity'] === 'offline')>Hors ligne</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <label for="reference" class="form-label small fw-semibold">Référence opération / synchronisation</label>
                        <input type="text" id="reference" name="reference" class="form-control"
                            value="{{ $filters['reference'] }}" placeholder="Référence ou UUID">
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <label for="group_by" class="form-label small fw-semibold">Regrouper les résultats par</label>
                        <select id="group_by" name="group_by" class="form-select">
                            <option value="agent" @selected($filters['group_by'] === 'agent')>Agent puis action</option>
                            <option value="event" @selected($filters['group_by'] === 'event')>Action puis agent</option>
                        </select>
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-2 justify-content-end">
                        <a href="{{ route('admin.audit-logs.agents.index') }}" class="btn btn-light border">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Réinitialiser
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-search me-2"></i>Appliquer les filtres
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 py-3">
                <div>
                    <h2 class="h6 fw-bold mb-1">Registre des activités terrain</h2>
                    <div class="small text-muted">
                        Réception serveur du {{ \Carbon\Carbon::parse($filters['date_from'])->format('d/m/Y') }}
                        au {{ \Carbon\Carbon::parse($filters['date_to'])->format('d/m/Y') }}
                    </div>
                </div>
                <span class="badge rounded-pill text-bg-light border">{{ number_format($total, 0, ',', ' ') }} résultat(s)</span>
            </div>

            <div class="card-body">
                @forelse ($groupedActivities as $groupKey => $group)
                    @php
                        $firstActivity = $group->first();
                        $groupAgent = $firstActivity->agent;
                        $groupLabel = $filters['group_by'] === 'event'
                            ? ($events[$groupKey] ?? $groupKey)
                            : (($groupAgent?->code_agent ?? 'Agent supprimé') . ' — ' . ($groupAgent?->nom ?: ($groupAgent?->user?->name ?? 'Compte indisponible')));
                        $actionGroups = $filters['group_by'] === 'agent'
                            ? $group->groupBy('event')
                            : collect([$groupKey => $group]);
                    @endphp
                    <section class="border rounded-3 mb-3 overflow-hidden">
                        <div class="bg-light px-3 py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                            <div>
                                <h3 class="h6 fw-bold mb-1">{{ $groupLabel }}</h3>
                                @if ($filters['group_by'] === 'agent' && $groupAgent?->user?->email)
                                    <div class="small text-muted">{{ $groupAgent->user->email }}</div>
                                @elseif ($filters['group_by'] === 'event')
                                    <div class="small text-muted">Action regroupée pour l’ensemble des agents filtrés</div>
                                @endif
                            </div>
                            <span class="badge text-bg-secondary">{{ $group->count() }} événement(s) sur cette page</span>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-3">Réception serveur</th>
                                        <th>Action / agent</th>
                                        <th>Opération</th>
                                        <th>Contexte</th>
                                        <th class="text-end pe-3">Détails</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($actionGroups as $actionKey => $actionActivities)
                                        @if ($filters['group_by'] === 'agent')
                                            <tr class="table-light">
                                                <th colspan="5" class="ps-3">
                                                    {{ $events[$actionKey] ?? $actionKey }}
                                                    <span class="badge text-bg-secondary ms-1">{{ $actionActivities->count() }}</span>
                                                </th>
                                            </tr>
                                        @endif
                                        @foreach ($actionActivities as $activity)
                                            @php
                                                $activityAgent = $activity->agent;
                                                $activityAgentName = $activityAgent?->nom ?: ($activityAgent?->user?->name ?? 'Compte indisponible');
                                                $detailId = 'agent-activity-' . $activity->id;
                                                $eventBadge = in_array($activity->event, $securityEvents, true)
                                                    ? 'text-bg-danger'
                                                    : ($activity->connectivity === 'offline' ? 'text-bg-warning' : 'text-bg-primary');
                                            @endphp
                                            <tr>
                                                <td class="ps-3 text-nowrap">
                                                    <div class="fw-semibold">{{ optional($activity->received_at)->format('d/m/Y H:i:s') }}</div>
                                                    <div class="small text-muted">
                                                        Appareil : {{ optional($activity->occurred_at)->format('d/m/Y H:i:s') ?: 'heure indisponible' }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge {{ $eventBadge }}">{{ $activity->event_label }}</span>
                                                    @if ($filters['group_by'] === 'event')
                                                        <div class="small fw-semibold mt-1">
                                                            {{ $activityAgent?->code_agent ?? 'Agent supprimé' }} — {{ $activityAgentName }}
                                                        </div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="fw-semibold">{{ $activity->entity_type ? ucfirst(str_replace('_', ' ', $activity->entity_type)) : '—' }}</div>
                                                    <div class="small text-primary text-break">{{ $activity->entity_uid ?: 'Référence non renseignée' }}</div>
                                                </td>
                                                <td class="small">
                                                    <div>
                                                        <span class="badge {{ $activity->connectivity === 'offline' ? 'text-bg-warning' : 'text-bg-success' }}">
                                                            {{ $activity->connectivity === 'offline' ? 'Hors ligne' : 'En ligne' }}
                                                        </span>
                                                    </div>
                                                    <div class="text-muted mt-1">
                                                        Appareil {{ $activity->device_id ?: '—' }} · Séquence {{ $activity->sequence ?? '—' }}
                                                    </div>
                                                    @if ($activity->sync_uuid)
                                                        <div class="text-muted text-break">Sync : {{ $activity->sync_uuid }}</div>
                                                    @endif
                                                </td>
                                                <td class="text-end pe-3">
                                                    <button class="btn btn-sm btn-outline-secondary" type="button"
                                                        data-bs-toggle="collapse" data-bs-target="#{{ $detailId }}"
                                                        aria-expanded="false" aria-controls="{{ $detailId }}">
                                                        <i class="bi bi-eye me-1"></i>Voir
                                                    </button>
                                                </td>
                                            </tr>
                                            <tr class="collapse bg-light" id="{{ $detailId }}">
                                                <td colspan="5" class="p-3">
                                                    <div class="row g-3">
                                                        <div class="col-12 col-lg-6">
                                                            <div class="small text-uppercase fw-bold text-muted mb-2">Données de l’événement</div>
                                                            <pre class="audit-values mb-0">{{ json_encode($activity->safe_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}' }}</pre>
                                                        </div>
                                                        <div class="col-12 col-lg-6">
                                                            <div class="small text-uppercase fw-bold text-muted mb-2">Traçabilité serveur</div>
                                                            <div class="small text-muted">IP à la réception : {{ $activity->ip_address ?: '—' }}</div>
                                                            <div class="small text-muted text-break">Navigateur : {{ $activity->user_agent ?: '—' }}</div>
                                                            <div class="small text-muted text-break">UUID événement : {{ $activity->event_uuid }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @empty
                    <div class="text-center py-5">
                        <i class="bi bi-inbox display-6 text-muted"></i>
                        <p class="fw-semibold mt-3 mb-1">Aucune activité pour ces critères</p>
                        <p class="small text-muted mb-0">Modifiez la période ou retirez certains filtres.</p>
                    </div>
                @endforelse
            </div>

            @if ($activities->hasPages())
                <div class="card-footer bg-white d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <small class="text-muted">
                        Affichage de {{ $activities->firstItem() }} à {{ $activities->lastItem() }} sur {{ $activities->total() }}
                    </small>
                    {{ $activities->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-1"><i class="bi bi-clock-history me-2 text-primary"></i>Accès récents à ce journal</h2>
                <p class="small text-muted mb-0">Les consultations et exports sont eux-mêmes tracés.</p>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date / heure</th>
                            <th>Utilisateur admin</th>
                            <th>Action</th>
                            <th>Filtres</th>
                            <th>Résultats</th>
                            <th class="pe-4">Adresse IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentAccesses as $access)
                            <tr>
                                <td class="ps-4 text-nowrap">{{ optional($access->created_at)->format('d/m/Y H:i:s') }}</td>
                                <td>
                                    <div>{{ optional($access->user)->name ?? $access->actor_name }}</div>
                                    <div class="small text-muted">{{ optional($access->user)->email ?? $access->actor_email }}</div>
                                </td>
                                <td>
                                    <span class="badge {{ $access->action === 'agents_export' ? 'text-bg-info' : 'text-bg-light border text-dark' }}">
                                        {{ $access->action === 'agents_export' ? 'Export' : 'Consultation' }}
                                    </span>
                                </td>
                                <td class="small text-muted">
                                    {{ $access->filters['date_from'] ?? '—' }} au {{ $access->filters['date_to'] ?? '—' }}
                                    @if (!empty($access->filters['agent_id']))
                                        · Agent #{{ $access->filters['agent_id'] }}
                                    @endif
                                    @if (!empty($access->filters['event']))
                                        · {{ $events[$access->filters['event']] ?? $access->filters['event'] }}
                                    @endif
                                </td>
                                <td>{{ number_format($access->result_count, 0, ',', ' ') }}</td>
                                <td class="pe-4 small text-muted">{{ $access->ip_address ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">Aucun accès enregistré.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <style>
        .audit-values {
            max-height: 260px;
            overflow: auto;
            padding: 1rem;
            border: 1px solid #e9ecef;
            border-radius: .5rem;
            background: #fff;
            color: #344054;
            font-size: .8rem;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }
    </style>
@endsection
