@extends('admin.layouts.app')

@section('content')
    <div class="container-fluid px-4">
        @php $cashWarningMessage = "Le décaissement est impossible sans une caisse ouverte. L’approbation ne décaisse pas l’avance."; @endphp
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

        <div class="my-4">
            <h1 class="h3 text-dark fw-bold mb-1">Avances sur salaire</h1>
            <p class="text-muted small mb-0">Récupération intégrale et unique sur la prochaine paie après décaissement. Aucun échéancier ni intérêt.</p>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.payrolls.avance') }}" class="row g-2 align-items-center">
                    <div class="col-auto"><label for="statut" class="form-label mb-0 fw-semibold">Statut</label></div>
                    <div class="col-auto">
                        <select name="statut" id="statut" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Tous</option>
                            @foreach (['en_attente' => 'En attente', 'en_cours' => 'À récupérer sur la paie', 'soldee' => 'Récupérée', 'rejetee' => 'Rejetée'] as $value => $label)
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
                            <th>Date de demande</th>
                            <th>Bénéficiaire</th>
                            <th class="text-end">Montant à récupérer</th>
                            <th>Prochaine paie</th>
                            <th>Motif</th>
                            <th>Statut</th>
                            <th>Traçabilité</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($avances as $avance)
                            @php
                                $beneficiary = $avance->agent?->nom
                                    ?? trim(($avance->employe?->nom ?? '') . ' ' . ($avance->employe?->prenoms ?? ''))
                                    ?: '—';
                            @endphp
                            <tr>
                                <td>{{ $avance->created_at->format('d/m/Y') }}</td>
                                <td>{{ $beneficiary }}</td>
                                <td class="text-end fw-bold">{{ number_format($avance->montant, 0, ',', ' ') }} FCFA</td>
                                <td>
                                    @if ($avance->mois_recuperation && $avance->annee_recuperation)
                                        {{ str_pad((string) $avance->mois_recuperation, 2, '0', STR_PAD_LEFT) }}/{{ $avance->annee_recuperation }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ $avance->motif }}</td>
                                <td>
                                    @if ($avance->statut === 'en_attente' && $avance->approved_at)
                                        <span class="badge bg-primary">Approuvée · à décaisser</span>
                                    @elseif ($avance->statut === 'en_attente')
                                        <span class="badge bg-warning text-dark">En attente</span>
                                    @elseif ($avance->statut === 'en_cours')
                                        <span class="badge bg-info text-dark">À récupérer intégralement</span>
                                    @elseif ($avance->statut === 'soldee')
                                        <span class="badge bg-success">Récupérée</span>
                                    @else
                                        <span class="badge bg-danger">Rejetée</span>
                                    @endif
                                </td>
                                <td class="small">
                                    <div>Demande : {{ $avance->creator?->name ?? '—' }}</div>
                                    @if ($avance->approved_at)
                                        <div>Approbation : {{ $avance->approver?->name ?? '—' }} · {{ $avance->approved_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                    @if ($avance->disbursed_at)
                                        <div>Décaissement : {{ $avance->disburser?->name ?? '—' }} · {{ $avance->disbursed_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                    @if ($avance->rejection_reason)
                                        <div>Rejet : {{ $avance->rejection_reason }}</div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($avance->statut === 'en_attente' && ! $avance->approved_at)
                                        @can('salary_advances.approve')
                                            <button class="btn btn-outline-primary btn-sm js-approve" data-id="{{ $avance->advance_uid }}">Approuver</button>
                                        @endcan
                                        @can('salary_advances.reject')
                                            <button class="btn btn-outline-danger btn-sm js-reject" data-id="{{ $avance->advance_uid }}">Rejeter</button>
                                        @endcan
                                    @elseif ($avance->statut === 'en_attente' && $avance->approved_at && auth()->user()->can('salary_advances.disburse'))
                                        @if ($hasCashOpen)
                                            <button class="btn btn-success btn-sm js-disburse" data-id="{{ $avance->advance_uid }}">Décaisser</button>
                                        @else
                                            <span class="small text-muted">Caisse à ouvrir</span>
                                        @endif
                                    @else
                                        <span class="small text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Aucune avance sur salaire.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-body">{{ $avances->withQueryString()->links() }}</div>
        </div>

        @foreach ($avances as $avance)
            @if ($avance->statut === 'en_attente' && ! $avance->approved_at)
                <form id="approve-{{ $avance->advance_uid }}" action="{{ route('admin.salary-advances.approve', $avance->advance_uid) }}" method="POST" class="d-none">@csrf @method('PATCH')</form>
                <form id="reject-{{ $avance->advance_uid }}" action="{{ route('admin.salary-advances.reject', $avance->advance_uid) }}" method="POST" class="d-none">@csrf @method('PATCH')<input name="motif_rejet"></form>
            @elseif ($avance->statut === 'en_attente' && $avance->approved_at)
                <form id="disburse-{{ $avance->advance_uid }}" action="{{ route('admin.salary-advances.disburse', $avance->advance_uid) }}" method="POST" class="d-none">@csrf @method('PATCH')</form>
            @endif
        @endforeach
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.querySelectorAll('.js-approve').forEach(button => button.addEventListener('click', () => {
            const id = button.dataset.id;
            Swal.fire({ title: 'Approuver cette avance ?', text: 'Elle sera récupérée en une seule fois sur la prochaine paie après son décaissement.', icon: 'question', showCancelButton: true, confirmButtonText: 'Approuver', cancelButtonText: 'Annuler' })
                .then(result => { if (result.isConfirmed) document.getElementById(`approve-${id}`).submit(); });
        }));
        document.querySelectorAll('.js-reject').forEach(button => button.addEventListener('click', () => {
            const id = button.dataset.id;
            Swal.fire({ title: 'Rejeter la demande ?', input: 'textarea', inputLabel: 'Motif obligatoire', inputValidator: value => !value || value.trim().length < 3 ? 'Saisissez un motif (3 caractères minimum).' : undefined, showCancelButton: true, confirmButtonText: 'Rejeter', cancelButtonText: 'Annuler' })
                .then(result => { if (result.isConfirmed) { document.querySelector(`#reject-${id} [name="motif_rejet"]`).value = result.value.trim(); document.getElementById(`reject-${id}`).submit(); } });
        }));
        document.querySelectorAll('.js-disburse').forEach(button => button.addEventListener('click', () => {
            const id = button.dataset.id;
            Swal.fire({ title: 'Confirmer le décaissement ?', text: 'Le montant sera intégralement retenu sur la prochaine paie disponible.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Décaisser', cancelButtonText: 'Annuler' })
                .then(result => { if (result.isConfirmed) document.getElementById(`disburse-${id}`).submit(); });
        }));
    </script>
@endpush
