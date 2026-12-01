@extends('admin.layouts.app')

@section('content')
    @php
        $contractLabels = [
            'essai' => 'Période d’essai',
            'confirme' => 'Confirmé',
            'cdd' => 'CDD',
            'cdi' => 'CDI',
        ];
    @endphp

    <div class="container-fluid px-4 py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <a href="{{ route('admin.employes.index') }}" class="btn btn-link text-decoration-none px-0 mb-2">
                    <i class="bi bi-arrow-left me-1"></i> Retour au personnel
                </a>
                <h1 class="h3 fw-bold text-dark mb-1">Dossier de l’employé</h1>
                <p class="text-muted mb-0">Vue consolidée de la situation administrative, salariale et des engagements liés à la paie.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @can('employees.update')
                    <a href="{{ route('admin.employes.edit', $employe->ulid) }}" class="btn btn-outline-primary">
                        <i class="bi bi-pencil me-1"></i> Modifier le dossier
                    </a>
                @endcan
                @can('personnel_loans.create')
                    @if ($pendingLoanRequest)
                        <button class="btn btn-outline-secondary" disabled title="Une demande est déjà en attente de décision.">
                            <i class="bi bi-hourglass-split me-1"></i> Prêt en attente
                        </button>
                    @else
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#personnelLoanModal">
                            <i class="bi bi-cash-stack me-1"></i> Demander un prêt
                        </button>
                    @endif
                @endcan
                @can('salary_advances.create')
                    <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#salaryAdvanceModal">
                        <i class="bi bi-wallet2 me-1"></i> Demander une avance
                    </button>
                @endcan
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        @endif

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center"
                            style="width: 64px; height: 64px;">
                            <i class="bi bi-person-badge fs-2"></i>
                        </div>
                        <div>
                            <h2 class="h4 fw-bold text-dark mb-1">{{ $employe->nom }} {{ $employe->prenoms }}</h2>
                            <div class="text-muted">
                                {{ $employe->fonction->libelle ?? 'Fonction non définie' }}
                                <span class="mx-1">·</span>
                                {{ $contractLabels[$employe->statut_contrat] ?? ucfirst($employe->statut_contrat) }}
                            </div>
                        </div>
                    </div>
                    <span class="badge rounded-pill {{ $employe->actif ? 'bg-success' : 'bg-secondary' }} px-3 py-2">
                        {{ $employe->actif ? 'Employé actif' : 'Employé inactif' }}
                    </span>
                </div>

                <hr class="my-4">

                <div class="row g-3">
                    <div class="col-md-6 col-xl-3">
                        <div class="small text-muted">Téléphone</div>
                        <div class="fw-semibold">{{ $employe->telephone ?: 'Non renseigné' }}</div>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="small text-muted">E-mail</div>
                        <div class="fw-semibold text-break">{{ $employe->email ?: 'Non renseigné' }}</div>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="small text-muted">Date d’embauche</div>
                        <div class="fw-semibold">{{ $employe->date_embauche?->format('d/m/Y') ?? 'Non renseignée' }}</div>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="small text-muted">Adresse</div>
                        <div class="fw-semibold">{{ $employe->adresse ?: 'Non renseignée' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Salaire de base effectif</div>
                        <div class="h4 fw-bold text-primary mb-1">{{ number_format($employe->salaire_effectif, 0, ',', ' ') }} FCFA</div>
                        <div class="small text-muted">{{ $employe->salaire_base ? 'Montant individualisé' : 'Barème de la fonction' }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Solde des prêts décaissés</div>
                        <div class="h4 fw-bold text-danger mb-1">{{ number_format($activeLoans->sum('montant_restant'), 0, ',', ' ') }} FCFA</div>
                        <div class="small text-muted">{{ $activeLoans->count() }} prêt(s) en cours</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Échéances mensuelles indicatives</div>
                        <div class="h4 fw-bold text-warning mb-1">{{ number_format($monthlyLoanRepayment, 0, ',', ' ') }} FCFA</div>
                        <div class="small text-muted">Remboursement des prêts en cours</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Avances à récupérer</div>
                        <div class="h4 fw-bold text-info mb-1">{{ number_format($activeSalaryAdvances->sum('montant'), 0, ',', ' ') }} FCFA</div>
                        <div class="small text-muted">{{ $activeSalaryAdvances->count() }} récupération(s) intégrale(s) programmée(s)</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-xl-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-briefcase me-2 text-primary"></i>Situation professionnelle et rémunération</h2>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-5 text-muted fw-normal">Fonction</dt>
                            <dd class="col-sm-7 fw-semibold">{{ $employe->fonction->libelle ?? 'Non définie' }}</dd>
                            <dt class="col-sm-5 text-muted fw-normal">Salaire de base personnalisé</dt>
                            <dd class="col-sm-7 fw-semibold">
                                {{ $employe->salaire_base ? number_format($employe->salaire_base, 0, ',', ' ') . ' FCFA' : 'Aucun' }}
                            </dd>
                            <dt class="col-sm-5 text-muted fw-normal">Barème de la fonction</dt>
                            <dd class="col-sm-7 fw-semibold">
                                {{ $employe->fonction?->salaire_base_defaut !== null ? number_format($employe->fonction->salaire_base_defaut, 0, ',', ' ') . ' FCFA' : 'Non défini' }}
                            </dd>
                            <dt class="col-sm-5 text-muted fw-normal">Salaire de base appliqué</dt>
                            <dd class="col-sm-7 fw-bold text-primary">{{ number_format($employe->salaire_effectif, 0, ',', ' ') }} FCFA</dd>
                            <dt class="col-sm-5 text-muted fw-normal">Type de contrat</dt>
                            <dd class="col-sm-7 fw-semibold">{{ $contractLabels[$employe->statut_contrat] ?? ucfirst($employe->statut_contrat) }}</dd>
                            <dt class="col-sm-5 text-muted fw-normal">Date de naissance</dt>
                            <dd class="col-sm-7 fw-semibold">{{ $employe->date_naissance?->format('d/m/Y') ?? 'Non renseignée' }}</dd>
                            <dt class="col-sm-5 text-muted fw-normal">Sexe</dt>
                            <dd class="col-sm-7 fw-semibold">{{ $employe->sexe ?: 'Non renseigné' }}</dd>
                        </dl>
                        @if ($employe->fonction?->description)
                            <div class="border-top pt-3 mt-2">
                                <div class="small text-muted mb-1">Description de la fonction</div>
                                <p class="mb-0">{{ $employe->fonction->description }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Informations complémentaires</h2>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-5 text-muted fw-normal">Lieu de naissance</dt>
                            <dd class="col-sm-7 fw-semibold">{{ $employe->lieu_naissance ?: 'Non renseigné' }}</dd>
                            <dt class="col-sm-5 text-muted fw-normal">Contact d’urgence</dt>
                            <dd class="col-sm-7 fw-semibold">{{ $employe->contact_urgence_nom ?: 'Non renseigné' }}</dd>
                            <dt class="col-sm-5 text-muted fw-normal">Téléphone d’urgence</dt>
                            <dd class="col-sm-7 fw-semibold">{{ $employe->contact_urgence_telephone ?: 'Non renseigné' }}</dd>
                            <dt class="col-sm-5 text-muted fw-normal">Adresse</dt>
                            <dd class="col-sm-7 fw-semibold">{{ $employe->adresse ?: 'Non renseignée' }}</dd>
                            <dt class="col-sm-5 text-muted fw-normal">Dossier créé le</dt>
                            <dd class="col-sm-7 fw-semibold">{{ $employe->created_at?->format('d/m/Y') ?? '—' }}</dd>
                            <dt class="col-sm-5 text-muted fw-normal">Dernière mise à jour</dt>
                            <dd class="col-sm-7 fw-semibold">{{ $employe->updated_at?->format('d/m/Y') ?? '—' }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-cash-stack me-2 text-primary"></i>Portefeuille des prêts au personnel</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Demande / motif</th>
                            <th>Principal</th>
                            <th>Taux / intérêt forfaitaire</th>
                            <th>Total à rembourser</th>
                            <th>Échéance indicative</th>
                            <th>Remboursé</th>
                            <th>Solde</th>
                            <th>Décision et statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($loans as $loan)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $loan->date_demande?->format('d/m/Y') ?? $loan->created_at?->format('d/m/Y') }}</div>
                                    <div class="small text-muted">{{ $loan->motif ?: 'Motif non renseigné' }}</div>
                                </td>
                                <td>{{ number_format($loan->montant_principal, 0, ',', ' ') }} FCFA</td>
                                <td>{{ number_format($loan->taux_interet, 2, ',', ' ') }} %<div class="small text-muted">{{ number_format($loan->interet_total, 0, ',', ' ') }} FCFA</div></td>
                                <td class="fw-semibold">{{ number_format($loan->montant_total, 0, ',', ' ') }} FCFA</td>
                                <td>{{ number_format($loan->montant_mensuel, 0, ',', ' ') }} FCFA × {{ $loan->nombre_tranches }}</td>
                                <td>{{ number_format(max(0, (float) $loan->montant_total - (float) $loan->montant_restant), 0, ',', ' ') }} FCFA</td>
                                <td class="fw-semibold">{{ number_format($loan->montant_restant, 0, ',', ' ') }} FCFA</td>
                                <td>
                                    @if ($loan->statut === 'rejetee')
                                        <span class="badge bg-danger">Rejeté</span>
                                        <div class="small text-muted">{{ $loan->rejection_reason }}</div>
                                    @elseif ($loan->statut === 'soldee')
                                        <span class="badge bg-secondary">Soldé</span>
                                    @elseif ($loan->statut === 'en_cours')
                                        <span class="badge bg-success">En remboursement</span>
                                        <div class="small text-muted">Décaissé le {{ $loan->disbursed_at?->format('d/m/Y') ?? '—' }}</div>
                                    @elseif ($loan->approval_status === 'approved')
                                        <span class="badge bg-primary">Approuvé · à décaisser</span>
                                    @else
                                        <span class="badge bg-warning text-dark">En attente de décision</span>
                                    @endif
                                    @if ($loan->approver)
                                        <div class="small text-muted">Décision : {{ $loan->approver->name }} · {{ $loan->approved_at?->format('d/m/Y') }}</div>
                                    @endif
                                    @if ($loan->disburser)
                                        <div class="small text-muted">Décaissé par : {{ $loan->disburser->name }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Aucun prêt au personnel enregistré pour cet employé.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-wallet2 me-2 text-info"></i>Avances sur salaire</h2>
                <div class="small text-muted mt-1">Chaque avance est récupérée intégralement sur la paie programmée, sans intérêt.</div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date / motif</th>
                            <th>Montant</th>
                            <th>Paie de récupération</th>
                            <th>Statut</th>
                            <th>Suivi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($salaryAdvances as $advance)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $advance->created_at?->format('d/m/Y') ?? '—' }}</div>
                                    <div class="small text-muted">{{ $advance->motif ?: 'Motif non renseigné' }}</div>
                                </td>
                                <td class="fw-semibold">{{ number_format($advance->montant, 0, ',', ' ') }} FCFA</td>
                                <td>
                                    @if ($advance->mois_recuperation && $advance->annee_recuperation)
                                        {{ str_pad((string) $advance->mois_recuperation, 2, '0', STR_PAD_LEFT) }}/{{ $advance->annee_recuperation }}
                                    @else
                                        À programmer après décaissement
                                    @endif
                                </td>
                                <td>
                                    @if ($advance->statut === 'soldee')
                                        <span class="badge bg-secondary">Récupérée</span>
                                    @elseif ($advance->statut === 'en_cours')
                                        <span class="badge bg-info text-dark">À récupérer intégralement</span>
                                    @elseif ($advance->statut === 'rejetee')
                                        <span class="badge bg-danger">Rejetée</span>
                                    @elseif ($advance->approved_at)
                                        <span class="badge bg-primary">Approuvée · à décaisser</span>
                                    @else
                                        <span class="badge bg-warning text-dark">En attente de décision</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($advance->disbursed_at)
                                        <div class="small">Décaissée le {{ $advance->disbursed_at->format('d/m/Y') }}</div>
                                    @endif
                                    @if ($advance->rejection_reason)
                                        <div class="small text-danger">{{ $advance->rejection_reason }}</div>
                                    @endif
                                    @if ($advance->approver && $advance->approved_at)
                                        <div class="small text-muted">Approuvée par {{ $advance->approver->name }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Aucune avance sur salaire enregistrée pour cet employé.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-receipt me-2 text-success"></i>Historique des paies</h2>
                <div class="small text-muted mt-1">Les 12 derniers bulletins, retenues et montants nets versés.</div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Période</th>
                            <th>Salaire de base</th>
                            <th>Primes / indemnités</th>
                            <th>Salaire brut</th>
                            <th>Prêts / avances</th>
                            <th>Autres retenues</th>
                            <th>Salaire net</th>
                            <th>Statut / paiement</th>
                            @can('payroll.view')
                                <th></th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payrolls as $payroll)
                            <tr>
                                <td class="ps-4 fw-semibold">{{ str_pad((string) $payroll->mois, 2, '0', STR_PAD_LEFT) }}/{{ $payroll->annee }}</td>
                                <td>{{ number_format($payroll->salaire_base, 0, ',', ' ') }} FCFA</td>
                                <td>{{ number_format((float) $payroll->primes_totales + (float) $payroll->indemnites_totales, 0, ',', ' ') }} FCFA</td>
                                <td>{{ number_format($payroll->salaire_brut, 0, ',', ' ') }} FCFA</td>
                                <td class="text-danger">− {{ number_format($payroll->avances_prets, 0, ',', ' ') }} FCFA</td>
                                <td class="text-danger">− {{ number_format($payroll->autres_retenues, 0, ',', ' ') }} FCFA</td>
                                <td class="fw-bold text-success">{{ number_format($payroll->salaire_net, 0, ',', ' ') }} FCFA</td>
                                <td>
                                    @if (strtolower($payroll->statut) === 'paye')
                                        <span class="badge bg-success">Payé</span>
                                        <div class="small text-muted">{{ $payroll->paid_at?->format('d/m/Y') }}</div>
                                    @elseif (strtolower($payroll->statut) === 'valide')
                                        <span class="badge bg-primary">Validé · à payer</span>
                                    @elseif (strtolower($payroll->statut) === 'rejete')
                                        <span class="badge bg-danger">Rejeté</span>
                                    @else
                                        <span class="badge bg-warning text-dark">{{ ucfirst($payroll->statut) }}</span>
                                    @endif
                                </td>
                                @can('payroll.view')
                                    <td class="text-end pe-4">
                                        <a href="{{ route('admin.payrolls.employes.details', ['ulid' => $employe->ulid, 'mois' => $payroll->mois, 'annee' => $payroll->annee]) }}"
                                            class="btn btn-sm btn-outline-secondary">Bulletin</a>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->can('payroll.view') ? 9 : 8 }}" class="text-center text-muted py-4">Aucun bulletin de paie enregistré.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="{{ route('admin.employes.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Retour à la liste</a>
            @can('employees.update')
                <a href="{{ route('admin.employes.edit', $employe->ulid) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i> Modifier le dossier</a>
            @endcan
        </div>
    </div>

    @can('personnel_loans.create')
        @unless ($pendingLoanRequest)
            <div class="modal fade" id="personnelLoanModal" tabindex="-1" aria-labelledby="personnelLoanModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <form id="personnelLoanForm" action="{{ route('admin.employes.personnel-loans.store', $employe->id) }}" method="POST" class="modal-content">
                        @csrf
                        <div class="modal-header bg-light">
                            <h2 class="modal-title h5" id="personnelLoanModalLabel">Demande de prêt au personnel</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                        </div>
                        <div class="modal-body">
                            <p class="alert alert-info small">L’intérêt est forfaitaire, calculé une seule fois à l’octroi. Le principal et les intérêts sont remboursés selon l’échéancier retenu.</p>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="loan-principal" class="form-label">Principal demandé (FCFA)</label>
                                    <input id="loan-principal" type="number" name="montant_principal" min="1" max="1000000000" step="0.01" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="loan-rate" class="form-label">Taux forfaitaire à l’octroi (%)</label>
                                    <input id="loan-rate" type="number" name="taux_interet" min="0" max="100" step="0.01" value="0" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="loan-installments" class="form-label">Nombre d’échéances mensuelles</label>
                                    <input id="loan-installments" type="number" name="nombre_tranches" min="1" max="60" value="1" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Total dû estimatif</label>
                                    <input id="loan-total-preview" type="text" class="form-control bg-light" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Échéance indicative</label>
                                    <input id="loan-installment-preview" type="text" class="form-control bg-light" readonly>
                                </div>
                                <div class="col-12">
                                    <label for="loan-reason" class="form-label">Motif de la demande</label>
                                    <textarea id="loan-reason" name="motif" rows="2" minlength="3" maxlength="1000" class="form-control" required></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-primary">Soumettre à approbation</button>
                        </div>
                    </form>
                </div>
            </div>
        @endunless
    @endcan

    @can('salary_advances.create')
        <div class="modal fade" id="salaryAdvanceModal" tabindex="-1" aria-labelledby="salaryAdvanceModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form id="salaryAdvanceForm" action="{{ route('admin.employes.salary-advances.store', $employe->id) }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header bg-light">
                        <h2 class="modal-title h5" id="salaryAdvanceModalLabel">Demande d’avance sur salaire</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    </div>
                    <div class="modal-body">
                        <p class="alert alert-info small">Le montant sera récupéré intégralement, sans intérêt, sur la prochaine paie après décaissement.</p>
                        <div class="mb-3">
                            <label for="salary-advance-amount" class="form-label">Montant demandé (FCFA)</label>
                            <input id="salary-advance-amount" type="number" name="montant" min="1" max="1000000000" step="0.01" class="form-control" required>
                        </div>
                        <div>
                            <label for="salary-advance-reason" class="form-label">Motif de la demande</label>
                            <textarea id="salary-advance-reason" name="motif" rows="2" minlength="3" maxlength="1000" class="form-control" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Soumettre à approbation</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const loanForm = document.getElementById('personnelLoanForm');
            const advanceForm = document.getElementById('salaryAdvanceForm');
            const principalInput = document.getElementById('loan-principal');
            const rateInput = document.getElementById('loan-rate');
            const installmentCountInput = document.getElementById('loan-installments');

            function updateLoanPreview() {
                if (!principalInput || !rateInput || !installmentCountInput) return;
                const principal = Number(principalInput.value) || 0;
                const rate = Number(rateInput.value) || 0;
                const count = Number(installmentCountInput.value) || 0;
                const total = Math.round((principal + principal * rate / 100) * 100) / 100;
                const formatter = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 });
                document.getElementById('loan-total-preview').value = total > 0 ? `${formatter.format(total)} FCFA` : '';
                document.getElementById('loan-installment-preview').value = total > 0 && count > 0
                    ? `${formatter.format(total / count)} FCFA`
                    : '';
            }

            [principalInput, rateInput, installmentCountInput].forEach(input => {
                if (input) input.addEventListener('input', updateLoanPreview);
            });

            async function submitRequest(form, modalId) {
                const submitButton = form.querySelector('[type="submit"]');
                submitButton.disabled = true;
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        }
                    });
                    const body = await response.json();
                    if (!response.ok || !body.success) {
                        const validationMessage = body.errors ? Object.values(body.errors).flat()[0] : null;
                        throw new Error(validationMessage || body.message || 'Impossible d’enregistrer la demande.');
                    }

                    const modal = document.getElementById(modalId);
                    bootstrap.Modal.getInstance(modal)?.hide();
                    await Swal.fire({ icon: 'success', title: 'Demande enregistrée', text: body.message });
                    window.location.reload();
                } catch (error) {
                    Swal.fire({ icon: 'error', title: 'Action impossible', text: error.message });
                } finally {
                    submitButton.disabled = false;
                }
            }

            [loanForm, advanceForm].forEach(form => {
                if (form) {
                    form.addEventListener('submit', event => {
                        event.preventDefault();
                        submitRequest(form, form === loanForm ? 'personnelLoanModal' : 'salaryAdvanceModal');
                    });
                }
            });
        });
    </script>
@endpush
