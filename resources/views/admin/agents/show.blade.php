@extends('admin.layouts.app')

@section('content')
    <!-- En-tête de la page : Description globale -->
    <div class="row align-items-center mb-4 g-3">
        <!-- Colonne Texte -->
        <div class="col-12 col-md-9">
            <h2 class="h3 mb-1 text-dark"><i class="bi bi-person-badge me-2"></i>Détails et Gestion de l'Agent</h2>
            <p class="text-muted mb-0">
                Espace centralisé de suivi : consultez les informations personnelles, analysez les performances (graphiques
                de gains),
                suivez l'historique des attributions de carnets et les prêts et avances liés à la paie.
            </p>
        </div>

        <!-- Colonne Bouton -->
        {{-- <div class="col-12 col-md-3">
            <a href="{{ route('admin.agents.index') }}" class="btn btn-outline-secondary btn-sm text-nowrap">
                <i class="bi bi-arrow-left me-1"></i> Retour à la liste
            </a>
        </div> --}}
    </div>

    <!-- Carte d'Informations de l'Agent -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Agent : {{ $agent->code_agent }}</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 text-center">
                    @if ($agent->image)
                        <img src="{{ asset('storage/' . $agent->image) }}" alt="Photo de l'agent"
                            class="img-fluid rounded-circle border shadow"
                            style="width: 150px; height: 150px; object-fit: cover; cursor: pointer;" data-bs-toggle="modal"
                            data-bs-target="#imageModal">
                    @else
                        <div class="bg-light border rounded-circle d-inline-flex align-items-center justify-content-center"
                            style="width: 150px; height: 150px;">
                            <i class="bi bi-person-circle" style="font-size: 80px; color: #ccc;"></i>
                        </div>
                    @endif
                </div>
                <div class="col-md-8">
                    <h4 class="text-primary">{{ \Illuminate\Support\Str::upper($agent->nom) }}</h4>
                    <hr>
                    <div class="row">
                        <div class="col-sm-6">
                            <p><strong>Email :</strong> {{ $agent->user->email ?? 'Pas d\'email' }}</p>
                            <p><strong>Téléphone :</strong> {{ $agent->telephone }}</p>
                            <p><strong>Actif :</strong>
                                <span class="badge {{ $agent->actif ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $agent->actif ? 'Oui' : 'Non' }}
                                </span>
                            </p>
                        </div>
                        <div class="col-sm-6">
                            <p><strong>Carnets Gérés :</strong> {{ $carnetsCount }}</p>
                            <p><strong>Créé le :</strong> {{ $agent->created_at->format('d/m/Y') }}</p>
                            <p><strong>Mis à jour :</strong> {{ $agent->updated_at->format('d/m/Y') }}</p>
                        </div>
                    </div>
                    <div class="modal fade" id="salaryAdvanceModal" tabindex="-1" aria-labelledby="salaryAdvanceModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <form id="salaryAdvanceForm" action="{{ route('admin.agents.salary-advances.store', $agent->id) }}" method="POST" class="modal-content">
                                @csrf
                                <div class="modal-header bg-light">
                                    <h5 class="modal-title" id="salaryAdvanceModalLabel">Avance sur salaire · {{ $agent->code_agent }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="alert alert-info small">Récupération intégrale en une seule fois sur la prochaine paie après décaissement. Aucun intérêt.</div>
                                    <label for="salary-advance-amount" class="form-label">Montant (FCFA)</label>
                                    <input type="number" step="0.01" min="1" max="1000000000" class="form-control mb-3" id="salary-advance-amount" name="montant" required>
                                    <label for="salary-advance-reason" class="form-label">Motif</label>
                                    <input type="text" minlength="3" maxlength="1000" class="form-control" id="salary-advance-reason" name="motif" required>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                    <button type="submit" class="btn btn-primary">Soumettre la demande</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="row mt-3">
                        @can('agents.reset-pin')
                        <div class="col-12 mb-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm"
                                onclick="resetPin({{ $agent->id }})">
                                <i class="bi bi-shield-lock"></i> Réinitialiser le code PIN
                            </button>
                            <span class="small text-muted ms-2">L'agent devra définir un nouveau code à sa prochaine
                                connexion.</span>
                        </div>
                        @endcan
                        <div class="mb-3">
                            @php
                                $hasPendingLoan = collect($avancesList ?? [])->contains(function ($loan) {
                                    return $loan->statut === 'en_attente' && $loan->approval_status === 'pending';
                                });

                            @endphp

                            @if ($hasPendingLoan && auth()->user()->can('personnel_loans.create'))
                                <div class="alert alert-warning py-2 px-3 mb-0 small d-inline-flex align-items-center">
                                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                    <span>Une demande de prêt est en attente de décision.</span>
                                </div>
                            @endif
                            @if(auth()->user()->can('personnel_loans.create'))
                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal"
                                    data-bs-target="#avanceModal">
                                    <i class="bi bi-cash-stack me-1"></i> Demander un prêt au personnel
                                </button>
                            @endif
                            @if(auth()->user()->can('salary_advances.create'))
                                <button type="button" class="btn btn-outline-secondary btn-sm ms-1" data-bs-toggle="modal"
                                    data-bs-target="#salaryAdvanceModal">
                                    <i class="bi bi-wallet2 me-1"></i> Demander une avance sur salaire
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Carte : Performance et Évolution (Graphique) -->
    <div class="card mb-4">
        <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0 text-dark"><i class="bi bi-graph-up me-2"></i>Performance et Évolution</h5>

            <!-- Filtres et champs personnalisés -->
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <select id="chartFilter" class="form-select form-select-sm" style="width: auto;"
                    onchange="handleFilterChange(this.value)">
                    <option value="7_days">7 derniers jours</option>
                    <option value="this_month">Ce mois-ci</option>
                    <option value="12_months">12 derniers mois</option>
                    <option value="custom">Période personnalisée...</option>
                </select>

                <!-- Inputs de dates (masqués par défaut) -->
                <div id="customDateContainer" class="d-none align-items-center gap-1">
                    <input type="date" id="startDate" class="form-control form-control-sm">
                    <input type="date" id="endDate" class="form-control form-control-sm">
                    <button type="button" class="btn btn-outline-secondary btn-sm"
                        onclick="fetchChartData('custom')">Ok</button>
                </div>
            </div>
        </div>
        <div class="card-body">
            <canvas id="gainsChart" width="400" height="150"></canvas>
        </div>
    </div>

    <!-- Carte : Historique des Attributions de Carnets -->
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0 text-dark"><i class="bi bi-journal-text me-2"></i>Historique des Attributions de Carnets</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped align-middle" id="agentsTable">
                    <thead>
                        <tr>
                            <th class="text-start">N° de Carnet</th>
                            <th>Client Propriétaire</th>
                            <th>Date d'Attribution</th>
                            <th>Date de Désattribution</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($history as $entry)
                            <tr>
                                <td class="text-start">
                                    <strong>{{ $entry->carnet ? $entry->carnet->numero : 'Carnet supprimé' }}</strong>
                                </td>
                                <td>
                                    @if ($entry->carnet && $entry->carnet->client)
                                        {{ \Illuminate\Support\Str::upper($entry->carnet->client->nom) }}
                                        {{ \Illuminate\Support\Str::upper($entry->carnet->client->prenom) }}
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </td>
                                <td>{{ optional($entry->assigned_at)->format('d/m/Y H:i') ?? 'N/A' }}</td>
                                <td>{{ optional($entry->unassigned_at)->format('d/m/Y H:i') ?? 'En cours' }}</td>
                                <td>
                                    @if ($entry->unassigned_at)
                                        <span class="badge bg-secondary">Désassigné</span>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-warning btn-reassign"
                                            data-ulid="{{ $entry->ulid }}" data-numero="{{ $entry->carnet->numero }}">
                                            <i class="bi bi-arrow-left-right"></i> Réattribuer
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Historique des prêts au personnel -->
    <div class="card mb-4">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h5 class="mb-0 text-dark"><i class="bi bi-cash-stack me-2"></i>Prêts au personnel</h5>
            <span class="badge bg-secondary">Solde restant :
                {{ number_format($avancesList->where('statut', 'en_cours')->sum('montant_restant'), 0, ',', ' ') }} FCFA
            </span>
        </div>
        <div class="card-body">
            <!-- Tableau de l'historique -->
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Principal</th>
                            <th>Taux / intérêt</th>
                            <th>Total dû</th>
                            <th>Échéance</th>
                            <th>Solde</th>
                            <th>Motif</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($avancesList ?? [] as $avance)
                            <tr>
                                <td>{{ $avance->created_at->format('d/m/Y H:i') }}</td>
                                <td class="fw-bold">{{ number_format($avance->montant_principal, 0, ',', ' ') }} FCFA</td>
                                <td>{{ number_format($avance->taux_interet, 2, ',', ' ') }} % · {{ number_format($avance->interet_total, 0, ',', ' ') }} FCFA</td>
                                <td>{{ number_format($avance->montant_total, 0, ',', ' ') }} FCFA</td>
                                <td>{{ number_format($avance->montant_mensuel, 0, ',', ' ') }} × {{ $avance->nombre_tranches }}</td>
                                <td>{{ number_format($avance->montant_restant, 0, ',', ' ') }} FCFA</td>
                                <td>{{ $avance->motif ?? 'N/A' }}</td>
                                <td>
                                    @if ($avance->statut == 'en_attente' && $avance->approval_status === 'approved')
                                        <span class="badge bg-primary">Approuvée - à décaisser</span>
                                    @elseif ($avance->statut == 'en_cours')
                                        <span class="badge bg-success">Décaissée - en remboursement</span>
                                    @elseif ($avance->statut == 'soldee')
                                        <span class="badge bg-secondary">Soldé</span>
                                    @elseif($avance->statut == 'rejetee')
                                        <span class="badge bg-danger">Rejeté</span>
                                    @else
                                        <span class="badge bg-warning text-dark">En attente</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-3">Aucun prêt au personnel enregistré pour cet
                                    agent.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0 text-dark"><i class="bi bi-wallet2 me-2"></i>Historique des avances sur salaire</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Date</th><th>Montant</th><th>Prochaine paie</th><th>Motif</th><th>Statut</th></tr>
                </thead>
                <tbody>
                    @forelse ($salaryAdvances as $salaryAdvance)
                        <tr>
                            <td>{{ $salaryAdvance->created_at->format('d/m/Y') }}</td>
                            <td>{{ number_format($salaryAdvance->montant, 0, ',', ' ') }} FCFA</td>
                            <td>{{ $salaryAdvance->mois_recuperation ? str_pad((string) $salaryAdvance->mois_recuperation, 2, '0', STR_PAD_LEFT) . '/' . $salaryAdvance->annee_recuperation : '—' }}</td>
                            <td>{{ $salaryAdvance->motif }}</td>
                            <td>{{ $salaryAdvance->statut === 'soldee' ? 'Récupérée' : ($salaryAdvance->statut === 'en_cours' ? 'À récupérer sur la prochaine paie' : ucfirst(str_replace('_', ' ', $salaryAdvance->statut))) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Aucune avance sur salaire enregistrée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Actions globales de bas de page -->
    <div class="mb-3 mt-3">
        Statut actuel :
        @if ($agent->actif)
            <span class="badge bg-success">Actif</span>
        @else
            <span class="badge bg-danger">Inactif / Suspendu</span>
        @endif
    </div>

    <div class="d-flex gap-2 mt-3 mb-5">
        @can('agents.activate')
            <button type="button" class="btn {{ $agent->actif ? 'btn-outline-warning' : 'btn-outline-success' }}"
                onclick="confirmerToggleStatus({{ $agent->id }}, {{ $agent->actif ? 'true' : 'false' }})">
                {{ $agent->actif ? 'Désactiver' : 'Activer' }} Agent
            </button>

            <form id="form-toggle-status-{{ $agent->id }}" method="POST"
                action="{{ route('admin.agents.toggleStatus', $agent->id) }}" style="display: none;">
                @csrf
                @method('PATCH')
            </form>
        @endcan
        {{-- <a href="{{ route('admin.agents.index') }}" class="btn btn-secondary">Retour à la liste</a> --}}
        @can('agents.update')
            <a href="{{ route('admin.agents.edit', $agent->ulid) }}" class="btn btn-primary">Modifier les info de l'agent</a>
        @endcan
    </div>

    <div class="modal fade" id="reassignModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <form id="reassignForm">
                @csrf
                <input type="hidden" id="history_ulid" name="history_ulid">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Réattribuer le carnet: <span id="numCarnet"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label fw-bold mb-2">Sélectionner le nouvel agent :</label>
                        <!-- Conteneur scrollable pour les radios -->
                        <div id="agentsRadioContainer" class="border rounded p-3 overflow-auto row"
                            style="max-height: 250px;">
                            <span class="text-muted">Chargement des agents...</span>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary" id="btnSubmitReassign">Enregistrer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <!-- Modal de demande de prêt au personnel -->
    <div class="modal fade" id="avanceModal" tabindex="-1" aria-labelledby="avanceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title" id="avanceModalLabel">
                        <i class="bi bi-cash-stack me-2"></i> <span id="modal-title-text">Demande de prêt au personnel</span> -
                        {{ $agent->code_agent }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form id="formAvance" action="{{ route('admin.agents.personnel-loans.store', $agent->id) }}" method="POST">
                    @csrf
                    <div id="method_override_container"></div>
                    <!-- Insérera @method('PUT') dynamiquement en mode édition -->
                    <input type="hidden" name="agent_id" value="{{ $agent->id }}">

                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-6 mb-3">
                                <label for="montant_principal" class="form-label small">Principal demandé (FCFA) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="1" class="form-control form-control-sm"
                                    id="montant_principal" name="montant_principal" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="taux_interet" class="form-label small">Taux forfaitaire à l’octroi (%)</label>
                                <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm" id="taux_interet" name="taux_interet" value="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="nombre_tranches" class="form-label small">Échéances mensuelles <span
                                        class="text-danger">*</span></label>
                                <input type="number" class="form-control form-control-sm" id="nombre_tranches"
                                    name="nombre_tranches" required value="1" min="1">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="montant_total_apercu" class="form-label small">Total dû, principal + intérêt</label>
                                <input type="text" class="form-control form-control-sm bg-white" id="montant_total_apercu" readonly placeholder="Calculé automatiquement">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="montant_mensuel_apercu" class="form-label small">Échéance mensuelle indicative</label>
                                <input type="text" class="form-control form-control-sm bg-white"
                                    id="montant_mensuel_apercu" readonly placeholder="Auto">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="motif" class="form-label small">Motif <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="motif"
                                    name="motif" required minlength="3" maxlength="1000">
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary btn-sm" id="btnSubmitAvance">
                            <i class="bi bi-check-lg"></i> <span id="btn-submit-text">Enregistrer</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Scripts pour Chart.js et actions diverses -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        let gainsChart;

        document.addEventListener("DOMContentLoaded", function() {
            // Initialisation du graphique vide au chargement
            const ctx = document.getElementById('gainsChart').getContext('2d');
            gainsChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                            label: 'Collectes (F)',
                            data: [],
                            borderColor: '#0d6efd',
                            backgroundColor: 'rgba(13, 110, 253, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.3
                        },
                        {
                            label: 'Gains / Commissions (F)',
                            data: [],
                            borderColor: '#198754',
                            backgroundColor: 'rgba(25, 135, 84, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            const salaryAdvanceModal = document.getElementById('salaryAdvanceModal');
            const salaryAdvanceForm = document.getElementById('salaryAdvanceForm');
            salaryAdvanceForm.addEventListener('submit', function(event) {
                event.preventDefault();
                fetch(this.action, {
                    method: 'POST',
                    body: new FormData(this),
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                }).then(async response => {
                    const body = await response.json();
                    if (!response.ok) throw new Error(body.message || 'Impossible d’enregistrer la demande.');
                    return body;
                }).then(body => {
                    bootstrap.Modal.getInstance(salaryAdvanceModal).hide();
                    Swal.fire({ icon: 'success', title: 'Demande enregistrée', text: body.message }).then(() => location.reload());
                }).catch(error => Swal.fire('Action impossible', error.message, 'error'));
            });

            // Charger les données par défaut (7 derniers jours)
            fetchChartData('7_days');
        });

        function handleFilterChange(value) {
            const customContainer = document.getElementById('customDateContainer');
            if (value === 'custom') {
                customContainer.classList.remove('d-none');
                customContainer.classList.add('d-flex');
            } else {
                customContainer.classList.remove('d-flex');
                customContainer.classList.add('d-none');
                fetchChartData(value);
            }
        }

        async function fetchChartData(filter) {
            let url = `{{ route('admin.agents.chartData', $agent->id) }}?filter=${filter}`;

            if (filter === 'custom') {
                const start = document.getElementById('startDate').value;
                const end = document.getElementById('endDate').value;
                if (!start || !end) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Attention',
                        text: 'Veuillez sélectionner les deux dates'
                    });
                    return;
                }

                if (start > end) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur de période',
                        text: 'La date de début ne peut pas être postérieure à la date de fin.'
                    });
                    return;
                }
                url += `&start_date=${start}&end_date=${end}`;
            }

            try {
                const response = await fetch(url);
                const data = await response.json();

                // Mettre à jour les données du graphique sans recharger la page
                gainsChart.data.labels = data.dates;
                gainsChart.data.datasets[0].data = data.collecte;
                gainsChart.data.datasets[1].data = data.gains;
                gainsChart.update();
            } catch (error) {
                console.error('Erreur lors du chargement des données du graphique', error);
            }
        }
    </script>
    <script>
        // Fonction de réinitialisation du PIN
        async function resetPin(agentId) {
            const {
                isConfirmed
            } = await Swal.fire({
                title: 'Réinitialiser le PIN ?',
                text: "L'agent ne pourra plus utiliser son ancien code pour les collectes hors ligne.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Oui, réinitialiser',
                cancelButtonText: 'Annuler'
            });

            if (isConfirmed) {
                try {
                    const response = await fetch(`/admin/agents/${agentId}/reset-pin`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        }
                    });

                    const result = await response.json();

                    if (response.ok) {
                        Swal.fire('Réinitialisé !', 'Le code PIN a été réinitialisé.', 'success');
                    } else {
                        Swal.fire('Erreur', result.message || 'Une erreur est survenue', 'error');
                    }
                } catch (error) {
                    Swal.fire('Erreur', 'Impossible de contacter le serveur', 'error');
                }
            }
        }

        // Fonction de confirmation pour Activer/Désactiver
        function confirmerToggleStatus(agentId, isActif) {
            const actionText = isActif ? 'désactiver' : 'activer';
            const confirmButtonColor = isActif ? '#ffc107' : '#198754';
            Swal.fire({
                title: `Êtes-vous sûr ?`,
                text: `Vous allez ${actionText} cet agent.`,
                icon: isActif ? 'warning' : 'info',
                showCancelButton: true,
                confirmButtonColor: confirmButtonColor,
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Oui, ${actionText} !`,
                cancelButtonText: 'Annuler',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById(`form-toggle-status-${agentId}`).submit();
                }
            });
        }
        $(document).ready(function() {
            $('#agentsTable').DataTable({
                dom: "<'row mb-3'<'col-md-6'B><'col-md-6 d-flex justify-content-end'f>>" +
                    "<'row'<'col-md-12'tr>>" +
                    "<'row mt-3'<'col-md-5'i><'col-md-7 d-flex justify-content-end'p>>",
                buttons: [
                    'copy', 'excel', 'csv', 'pdf', 'print'
                ],
                pagingType: "simple_numbers",
                language: {
                    processing: "Traitement en cours...",
                    search: "Rechercher&nbsp;:",
                    lengthMenu: "Afficher _MENU_ éléments",
                    info: "Affichage de l'historique _START_ à _END_ sur _TOTAL_",
                    infoEmpty: "Affichage de l'historique 0 à 0 sur 0 élément",
                    infoFiltered: "(filtré de _MAX_ éléments au total)",
                    loadingRecords: "Chargement en cours...",
                    zeroRecords: "Aucun élément trouvé",
                    emptyTable: "Aucune donnée disponible dans le tableau",
                    paginate: {
                        first: "Premier",
                        previous: "Précédent",
                        next: "Suivant",
                        last: "Dernier"
                    }
                },
                responsive: true,
                pageLength: 25
            });
        });
        $(document).ready(function() {
            // 1. Clic sur le bouton de réattribution : charge les agents sous forme de radios
            $(document).on('click', '.btn-reassign', function() {
                let historyUlid = $(this).data('ulid');
                $('#history_ulid').val(historyUlid);
                $("#numCarnet").text($(this).data('numero'));
                $.ajax({
                    url: `/admin/agents-list/${historyUlid}`,
                    type: 'GET',
                    success: function(response) {
                        let html = '';
                        if (response.length === 0) {
                            html =
                                '<p class="text-muted mb-0">Aucun autre agent disponible.</p>';
                        } else {
                            // Ouverture de la ligne Bootstrap
                            html += '<div class="row">';
                            response.forEach((agent, index) => {
                                html += `
                                    <div class="col-md-4 mb-2">
                                        <div class="form-check border p-2 rounded h-100 d-flex align-items-center">
                                            <input class="form-check-input ms-0 me-2" type="radio" name="new_agent_ulid" id="agent_${index}" value="${agent.ulid}" required>
                                            <label class="form-check-label w-100" for="agent_${index}" style="cursor: pointer;">
                                                <strong>${agent.nom}</strong>
                                                <span class="badge bg-light text-dark border">${agent.code_agent}</span>
                                            </label>
                                        </div>
                                    </div>
                                `;
                            });

                            html += '</div>';
                        }
                        $('#agentsRadioContainer').html(html);
                        $('#reassignModal').modal('show');
                    },
                    error: function() {
                        alert("Impossible de charger la liste des agents.");
                    }
                });
            });

            // 2. Soumission du formulaire en AJAX
            $('#reassignForm').on('submit', function(e) {
                e.preventDefault();
                let historyUlid = $('#history_ulid').val();
                // Récupérer la valeur du radio coché
                let newAgentUlid = $('input[name="new_agent_ulid"]:checked').val();
                let $submitBtn = $('#btnSubmitReassign');

                if (!newAgentUlid) {
                    alert("Veuillez sélectionner un agent.");
                    return;
                }

                $submitBtn.prop('disabled', true).text('En cours...');

                $.ajax({
                    url: `/admin/carnet-historique/${historyUlid}/reassign`,
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        new_agent_ulid: newAgentUlid
                    },
                    success: function(response) {
                        $('#reassignModal').modal('hide');

                        Swal.fire({
                            icon: 'success',
                            title: 'Succès !',
                            text: response.message ||
                                'Le carnet a été réattribué avec succès.',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        alert("Erreur : " + ("Une erreur est survenue"));
                        $submitBtn.prop('disabled', false).text('Enregistrer');
                    }
                });
            });
        });


        document.addEventListener('DOMContentLoaded', function() {
            const principalInput = document.getElementById('montant_principal');
            const rateInput = document.getElementById('taux_interet');
            const tranchesInput = document.getElementById('nombre_tranches');
            const totalDuePreview = document.getElementById('montant_total_apercu');
            const apercuInput = document.getElementById('montant_mensuel_apercu');
            const formAvance = document.getElementById('formAvance');
            let modalEl = document.getElementById('avanceModal');

            // Affiche le montant dû après application unique du taux forfaitaire.
            function calculerMensuel() {
                let principal = parseFloat(principalInput.value) || 0;
                let rate = parseFloat(rateInput.value) || 0;
                let total = principal + Math.round((principal * rate / 100) * 100) / 100;
                let tranches = parseInt(tranchesInput.value) || 1;
                totalDuePreview.value = total > 0 ? total.toLocaleString('fr-FR') + ' FCFA' : '';
                if (tranches > 0) {
                    let mensuel = total / tranches;
                    apercuInput.value = mensuel.toLocaleString('fr-FR') + ' FCFA';
                } else {
                    apercuInput.value = '0 FCFA';
                }
            }

            if (principalInput && rateInput && tranchesInput) {
                principalInput.addEventListener('input', calculerMensuel);
                rateInput.addEventListener('input', calculerMensuel);
                tranchesInput.addEventListener('input', calculerMensuel);
            }

            // Gestion du clic sur "Modifier" (Récupération directe via data- attributes)
            document.addEventListener('click', function(e) {
                let btnEdit = e.target.closest('.btn-edit-avance');
                if (btnEdit) {
                    let uid = btnEdit.getAttribute('data-id');
                    let montant = btnEdit.getAttribute('data-principal');
                    let taux = btnEdit.getAttribute('data-taux');
                    let tranches = btnEdit.getAttribute('data-tranches');
                    let motif = btnEdit.getAttribute('data-motif');

                    // 1. Changer l'action du formulaire vers la route de mise à jour avec l'UID
                    formAvance.action = `/admin/personnel-loans/${uid}`;

                    // 2. Injecter ou mettre à jour la méthode PUT
                    let methodContainer = formAvance.querySelector('#method_override_container');
                    if (!methodContainer) {
                        methodContainer = document.createElement('div');
                        methodContainer.id = 'method_override_container';
                        formAvance.prepend(methodContainer);
                    }
                    methodContainer.innerHTML = '<input type="hidden" name="_method" value="PUT">';

                    // 3. Pré-remplir les champs du formulaire instantanément
                    if (principalInput) principalInput.value = montant;
                    if (rateInput) rateInput.value = taux;
                    if (tranchesInput) tranchesInput.value = tranches;

                    let motifInput = document.getElementById('motif');
                    if (motifInput) motifInput.value = (motif !== 'null' && motif !== '') ? motif : '';

                    // Recalculer l'aperçu
                    calculerMensuel();

                    // 4. Mettre à jour les textes du modal
                    let titleEl = document.getElementById('avanceModalLabel');
                    if (titleEl) titleEl.innerHTML =
                        `<i class="bi bi-pencil-square me-2"></i> Modifier l'avance`;

                    let btnSubmitText = document.getElementById('btn-submit-text');
                    if (btnSubmitText) btnSubmitText.textContent = 'Mettre à jour';

                    // 5. Afficher le modal Bootstrap
                    let modalObj = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                    modalObj.show();
                }
            });

            // Réinitialiser le modal en mode "Création" lorsqu'il est fermé
            if (modalEl) {
                modalEl.addEventListener('hidden.bs.modal', function() {
                    formAvance.reset();
                    formAvance.action = "{{ route('admin.agents.personnel-loans.store', $agent->id) }}";
                    let methodContainer = document.getElementById('method_override_container');
                    if (methodContainer) methodContainer.innerHTML = '';

                    if (apercuInput) apercuInput.value = '';
                    if (totalDuePreview) totalDuePreview.value = '';
                    let titleEl = document.getElementById('avanceModalLabel');
                    if (titleEl) titleEl.innerHTML =
                        `<i class="bi bi-plus-circle me-2"></i> Nouvelle avance`;
                    let btnSubmitText = document.getElementById('btn-submit-text');
                    if (btnSubmitText) btnSubmitText.textContent = 'Enregistrer';
                });
            }

            // Soumission du formulaire en AJAX (Création ou Modification)
            if (formAvance) {
                formAvance.addEventListener('submit', function(e) {
                    e.preventDefault();
                    let formData = new FormData(formAvance);
                    let btn = document.getElementById('btnSubmitAvance');
                    btn.disabled = true;

                    let urlAction = formAvance.action;

                    fetch(urlAction, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            btn.disabled = false;
                            if (data.success) {
                                // Fermer le modal proprement
                                let modalObj = bootstrap.Modal.getInstance(modalEl) || new bootstrap
                                    .Modal(modalEl);
                                modalObj.hide();

                                // Afficher le SweetAlert de succès avant de recharger la page
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Succès !',
                                    text: data.message || 'Opération effectuée avec succès.',
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire('Erreur', data.message || 'Erreur lors de l\'enregistrement.',
                                    'error');
                            }
                        })
                        .catch(error => {
                            btn.disabled = false;
                            console.error('Erreur:', error);
                            Swal.fire('Erreur', 'Une erreur est survenue sur le serveur.', 'error');
                        });
                });
            }

            // Suppression d'une avance en AJAX avec SweetAlert2
            document.addEventListener('click', function(e) {
                let btn = e.target.closest('.btn-delete-avance');
                if (btn) {
                    let id = btn.getAttribute('data-id');

                    Swal.fire({
                        title: 'Êtes-vous sûr ?',
                        text: "Voulez-vous vraiment supprimer cette avance sur salaire ?",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Oui, supprimer',
                        cancelButtonText: 'Annuler'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch(`/admin/personnel-loans/${id}`, {
                                    method: 'DELETE',
                                    headers: {
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json'
                                    }
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.success) {
                                        let row = document.getElementById(`row-avance-${id}`);
                                        if (row) {
                                            row.remove();
                                        }

                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Supprimé !',
                                            text: 'L\'avance a bien été supprimée.',
                                            timer: 1500,
                                            showConfirmButton: false
                                        }).then(() => {
                                            if (!row) location.reload();
                                        });
                                    } else {
                                        Swal.fire('Erreur', data.message ||
                                            'Une erreur est survenue.', 'error');
                                    }
                                })
                                .catch(error => {
                                    console.error('Erreur:', error);
                                    Swal.fire('Erreur', 'Impossible de joindre le serveur.',
                                        'error');
                                });
                        }
                    });
                }
            });
        });
    </script>
@endsection
