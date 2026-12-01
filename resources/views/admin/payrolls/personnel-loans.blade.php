@extends('admin.layouts.app')

@section('content')
    <div class="container-fluid px-4">
        @php $cashWarningMessage = "Le décaissement est impossible sans une caisse ouverte. L’approbation ne décaisse pas le prêt."; @endphp
        @include('admin.partials.cash-warning-banner')
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="d-flex justify-content-between align-items-center my-4">
            <div>
                <h1 class="h3 text-dark fw-bold mb-0">Prêts au personnel</h1>
                <p class="text-muted small mb-0">Agents et employés administratifs · intérêt forfaitaire calculé à l’octroi.</p>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.personnel-loans.index') }}" class="row g-2 align-items-center">
                    <div class="col-auto"><label for="statut" class="form-label mb-0 fw-semibold">Statut</label></div>
                    <div class="col-auto">
                        <select name="statut" id="statut" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Tous</option>
                            @foreach (['en_attente' => 'En attente', 'en_cours' => 'En remboursement', 'soldee' => 'Soldé', 'rejetee' => 'Rejeté'] as $value => $label)
                                <option value="{{ $value }}" @selected(request('statut') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>
        </div>

        @inject('sessionService', 'App\Services\CashSessionService')
        @php $hasCashOpen = auth()->check() && $sessionService->hasActiveSession(auth()->id()); @endphp
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Bénéficiaire</th>
                            <th class="text-end">Principal</th>
                            <th class="text-end">Taux</th>
                            <th class="text-end">Intérêt</th>
                            <th class="text-end">Total à rembourser</th>
                            <th class="text-end">Échéance</th>
                            <th class="text-end">Solde dû</th>
                            <th>Statut</th>
                            <th>Traçabilité</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($loans as $loan)
                            @php
                                $beneficiary = $loan->agent?->nom
                                    ?? trim(($loan->employe?->nom ?? '') . ' ' . ($loan->employe?->prenoms ?? ''))
                                    ?: '—';
                            @endphp
                            <tr>
                                <td>{{ optional($loan->date_demande)->format('d/m/Y') ?? '—' }}</td>
                                <td>{{ $beneficiary }}</td>
                                <td class="text-end">{{ number_format($loan->montant_principal, 0, ',', ' ') }}</td>
                                <td class="text-end">{{ number_format($loan->taux_interet, 2, ',', ' ') }} %</td>
                                <td class="text-end">{{ number_format($loan->interet_total, 0, ',', ' ') }}</td>
                                <td class="text-end fw-bold">{{ number_format($loan->montant_total, 0, ',', ' ') }}</td>
                                <td class="text-end">{{ number_format($loan->montant_mensuel, 0, ',', ' ') }} × {{ $loan->nombre_tranches }}</td>
                                <td class="text-end fw-semibold">{{ number_format($loan->montant_restant, 0, ',', ' ') }}</td>
                                <td>
                                    @if ($loan->statut === 'en_attente' && $loan->approval_status === 'approved')
                                        <span class="badge bg-primary">Approuvé · à décaisser</span>
                                    @elseif ($loan->statut === 'en_attente')
                                        <span class="badge bg-warning text-dark">En attente</span>
                                    @elseif ($loan->statut === 'en_cours')
                                        <span class="badge bg-info text-dark">En remboursement</span>
                                    @elseif ($loan->statut === 'soldee')
                                        <span class="badge bg-success">Soldé</span>
                                    @elseif ($loan->statut === 'rejetee')
                                        <span class="badge bg-danger">Rejeté</span>
                                    @endif
                                </td>
                                <td class="small">
                                    <div>Demande : {{ $loan->creator?->name ?? '—' }}</div>
                                    @if ($loan->approved_at)
                                        <div>Approbation : {{ $loan->approver?->name ?? '—' }} · {{ $loan->approved_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                    @if ($loan->disbursed_at)
                                        <div>Décaissement : {{ $loan->disburser?->name ?? '—' }} · {{ $loan->disbursed_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                    @if ($loan->rejection_reason)
                                        <div>Motif du rejet : {{ $loan->rejection_reason }}</div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($loan->statut === 'en_attente' && $loan->approval_status === 'pending')
                                        @can('personnel_loans.approve')
                                            <button class="btn btn-outline-primary btn-sm js-approve" data-id="{{ $loan->loan_uid }}">Approuver</button>
                                        @endcan
                                        @can('personnel_loans.reject')
                                            <button class="btn btn-outline-danger btn-sm js-reject" data-id="{{ $loan->loan_uid }}">Rejeter</button>
                                        @endcan
                                    @elseif ($loan->statut === 'en_attente' && $loan->approval_status === 'approved' && auth()->user()->can('personnel_loans.disburse'))
                                        @if ($hasCashOpen)
                                            <button class="btn btn-success btn-sm js-disburse" data-id="{{ $loan->loan_uid }}">Décaisser</button>
                                        @else
                                            <span class="small text-muted">Caisse à ouvrir</span>
                                        @endif
                                    @else
                                        <span class="small text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center text-muted py-4">Aucun prêt au personnel.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-body">{{ $loans->withQueryString()->links() }}</div>
        </div>

        @foreach ($loans as $loan)
            @if ($loan->statut === 'en_attente' && $loan->approval_status === 'pending')
                <form id="approve-{{ $loan->loan_uid }}" action="{{ route('admin.personnel-loans.approve', $loan->loan_uid) }}" method="POST" class="d-none">@csrf @method('PATCH')</form>
                <form id="reject-{{ $loan->loan_uid }}" action="{{ route('admin.personnel-loans.reject', $loan->loan_uid) }}" method="POST" class="d-none">@csrf @method('PATCH')<input name="motif_rejet"></form>
            @elseif ($loan->statut === 'en_attente' && $loan->approval_status === 'approved')
                <form id="disburse-{{ $loan->loan_uid }}" action="{{ route('admin.personnel-loans.disburse', $loan->loan_uid) }}" method="POST" class="d-none">@csrf @method('PATCH')</form>
            @endif
        @endforeach
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.querySelectorAll('.js-approve').forEach(button => button.addEventListener('click', () => {
            const id = button.dataset.id;
            Swal.fire({ title: 'Approuver ce prêt ?', text: 'L’approbation autorise le décaissement, mais ne le réalise pas.', icon: 'question', showCancelButton: true, confirmButtonText: 'Approuver', cancelButtonText: 'Annuler' })
                .then(result => { if (result.isConfirmed) document.getElementById(`approve-${id}`).submit(); });
        }));
        document.querySelectorAll('.js-reject').forEach(button => button.addEventListener('click', () => {
            const id = button.dataset.id;
            Swal.fire({ title: 'Rejeter la demande ?', input: 'textarea', inputLabel: 'Motif obligatoire', inputValidator: value => !value || value.trim().length < 3 ? 'Saisissez un motif (3 caractères minimum).' : undefined, showCancelButton: true, confirmButtonText: 'Rejeter', cancelButtonText: 'Annuler' })
                .then(result => { if (result.isConfirmed) { document.querySelector(`#reject-${id} [name="motif_rejet"]`).value = result.value.trim(); document.getElementById(`reject-${id}`).submit(); } });
        }));
        document.querySelectorAll('.js-disburse').forEach(button => button.addEventListener('click', () => {
            const id = button.dataset.id;
            Swal.fire({ title: 'Confirmer le décaissement ?', text: 'Le principal sera enregistré comme créance sur le bénéficiaire.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Décaisser', cancelButtonText: 'Annuler' })
                .then(result => { if (result.isConfirmed) document.getElementById(`disburse-${id}`).submit(); });
        }));
    </script>
@endpush
