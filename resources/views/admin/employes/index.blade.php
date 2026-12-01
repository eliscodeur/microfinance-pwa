@extends('admin.layouts.app')

@section('content')
    <div class="container-fluid px-4 py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">Personnel administratif</h1>
                <p class="text-muted small mb-0">Consultez les dossiers, les contrats et les rémunérations du personnel.</p>
            </div>
            @can('employees.create')
                <a href="{{ route('admin.employes.create') }}" class="btn btn-primary shadow-sm">
                    <i class="bi bi-person-plus me-1"></i> Enregistrer un employé
                </a>
            @endcan
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        @endif

        <div class="alert alert-info border-0 shadow-sm">
            <i class="bi bi-info-circle me-2"></i>
            Les informations détaillées, les prêts au personnel et les avances sur salaire sont accessibles depuis la fiche de chaque employé.
        </div>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase fs-7 text-secondary">
                            <tr>
                                <th class="ps-4">Employé</th>
                                <th>Fonction</th>
                                <th>Contact</th>
                                <th>Contrat</th>
                                <th class="text-end">Salaire de base effectif</th>
                                <th class="text-center">Statut</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($employes as $employe)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark">{{ $employe->nom }} {{ $employe->prenoms }}</div>
                                        <div class="text-muted small">
                                            Embauche : {{ $employe->date_embauche?->format('d/m/Y') ?? 'Non renseignée' }}
                                        </div>
                                    </td>
                                    <td>{{ $employe->fonction->libelle ?? 'Non définie' }}</td>
                                    <td>
                                        <div>{{ $employe->telephone ?: 'Téléphone non renseigné' }}</div>
                                        <div class="text-muted small">{{ $employe->email ?: 'E-mail non renseigné' }}</div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            {{ ['essai' => 'Période d’essai', 'confirme' => 'Confirmé', 'cdd' => 'CDD', 'cdi' => 'CDI'][$employe->statut_contrat] ?? ucfirst($employe->statut_contrat) }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="fw-bold text-primary">
                                            {{ number_format($employe->salaire_effectif, 0, ',', ' ') }} FCFA
                                        </div>
                                        <div class="text-muted small">
                                            {{ $employe->salaire_base ? 'Salaire individualisé' : 'Base de la fonction' }}
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @can('employees.update')
                                            <button type="button" id="btn-status-{{ $employe->ulid }}"
                                                class="btn btn-link p-0 border-0 shadow-none"
                                                aria-label="{{ $employe->actif ? 'Désactiver' : 'Activer' }} {{ $employe->nom }}"
                                                onclick="fastToggleStatus('{{ route('admin.employes.toggle-status', $employe->ulid) }}')">
                                                <i class="bi {{ $employe->actif ? 'bi-toggle2-on text-success' : 'bi-toggle2-off text-secondary' }}"
                                                    style="font-size: 1.8rem;" id="icon-status-{{ $employe->ulid }}"></i>
                                            </button>
                                        @else
                                            <span class="badge {{ $employe->actif ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $employe->actif ? 'Actif' : 'Inactif' }}
                                            </span>
                                        @endcan
                                    </td>
                                    <td class="text-end pe-4 text-nowrap">
                                        @can('employees.view')
                                            <a href="{{ route('admin.employes.show', $employe->ulid) }}"
                                                class="btn btn-sm btn-outline-primary" title="Consulter le dossier">
                                                <i class="bi bi-person-vcard me-1"></i> Fiche
                                            </a>
                                        @endcan
                                        @can('employees.update')
                                            <a href="{{ route('admin.employes.edit', $employe->ulid) }}"
                                                class="btn btn-sm btn-light text-primary ms-1" title="Modifier">
                                                <i class="bi bi-pencil me-1"></i> Modifier
                                            </a>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">Aucun employé administratif enregistré.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function fastToggleStatus(updateUrl) {
            Swal.fire({
                title: 'Confirmer le changement de statut',
                text: 'Voulez-vous modifier le statut de cet employé ?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Oui, modifier',
                cancelButtonText: 'Annuler'
            }).then((result) => {
                if (!result.isConfirmed) return;

                fetch(updateUrl, {
                    method: 'PATCH',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json().then(data => ({ response, data })))
                .then(({ response, data }) => {
                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Impossible de modifier le statut.');
                    }
                    Swal.fire({
                        icon: 'success',
                        title: 'Statut mis à jour',
                        text: data.message,
                        timer: 1200,
                        showConfirmButton: false
                    }).then(() => location.reload());
                })
                .catch(error => Swal.fire('Erreur', error.message, 'error'));
            });
        }
    </script>
@endpush
