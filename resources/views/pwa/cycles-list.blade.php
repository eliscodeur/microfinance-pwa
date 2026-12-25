@extends('pwa.layouts.app')

@section('header')
    <div class="d-flex align-items-center w-100 bg-white py-1">

        <div id="header-default-mode" class="d-flex align-items-center justify-content-between w-100 px-2">
            <div class="d-flex align-items-center ">
                <button type="button" onclick="toggleSidebar()" class="btn btn-link text-dark p-0 me-3 border-0"
                        aria-label="Ouvrir le menu">
                    <i class="bi bi-list fs-3" aria-hidden="true"></i>
                </button>
                <h1 class="fw-bold fs-5 mb-0" style="color:var(--nana-blue)">Cycles</h1>
            </div>

            <button type="button" onclick="activerModeRecherche()" class="btn btn-link text-dark p-0 border-0"
                    aria-label="Rechercher un client">
                <i class="bi bi-search fs-4" aria-hidden="true"></i>
            </button>
        </div>

        <div id="header-search-mode" class="d-flex align-items-center w-100 d-none px-2">
            <button type="button" onclick="desactiverModeRecherche()" class="btn btn-link text-dark p-0 me-3 border-0"
                    aria-label="Fermer la recherche">
                <i class="bi bi-arrow-left fs-3" aria-hidden="true"></i>
            </button>

            <div class="position-relative flex-grow-1">
                <input class="form-control border-0 bg-light pe-5 custom-search-input" list="datalistClientsCycles"
                    id="inputSearchClient" placeholder="Chercher un client..." aria-label="Rechercher un client"
                    style="border-radius: 8px; font-size: 1rem; height: 45px;"
                    oninput="gererAffichageCroix(); afficherCyclesRegroupes();">

                <button type="button" id="btnViderRecherche" onclick="viderRecherche()" aria-label="Effacer la recherche"
                    class="btn position-absolute end-0 top-50 translate-middle-y border-0 text-muted d-none"
                    style="z-index: 10; padding-right: 12px;">
                    <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <datalist id="datalistClientsCycles"></datalist>

    </div>

    <script>
        /**
         * Bascule l'en-tête vers le champ de saisie actif en pleine largeur
         */
        function activerModeRecherche() {
            document.getElementById('header-default-mode').classList.add('d-none');
            const searchMode = document.getElementById('header-search-mode');
            searchMode.classList.remove('d-none');

            const input = document.getElementById('inputSearchClient');
            if (input) input.focus();
        }

        /**
         * Quitte le mode recherche, nettoie les filtres et réaffiche le titre
         */
        function desactiverModeRecherche() {
            document.getElementById('header-search-mode').classList.add('d-none');
            document.getElementById('header-default-mode').classList.remove('d-none');

            if (typeof window.viderRecherche === 'function') {
                window.viderRecherche();
            } else {
                const input = document.getElementById('inputSearchClient');
                if (input) input.value = '';
                const btnCroix = document.getElementById('btnViderRecherche');
                if (btnCroix) btnCroix.classList.add('d-none');
            }
        }
    </script>

    <style>
        .custom-search-input:focus {
            background-color: #fff !important;
            border-color: var(--nana-blue, #134e5e) !important;
            box-shadow: 0 0 0 .2rem rgba(19, 78, 94, .12) !important;
        }

        .custom-search-input::placeholder {
            color: #64736f !important;
            opacity: 1;
        }

        .cycles-page {
            max-width: 900px;
            padding-bottom: max(6rem, env(safe-area-inset-bottom));
        }

        .cycle-card {
            border: 1px solid #e5ecea;
            border-radius: 16px;
            overflow: hidden;
        }

        .cycle-card__header {
            color: var(--nana-blue, #134e5e);
            background: #edf3f3;
        }

        .cycle-client__avatar {
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            color: #fff;
            background: var(--nana-blue, #134e5e);
            font-weight: 700;
        }

        .cycle-action {
            width: 40px;
            height: 40px;
            border: 0;
            border-radius: 10px;
            background: transparent;
        }

        .cycle-action:hover,
        .cycle-action:focus-visible {
            background: #f1f6f4;
        }

        .cycle-action:focus-visible,
        .custom-search-input:focus-visible {
            outline: 3px solid var(--nana-green, #78b13f);
            outline-offset: 2px;
        }
    </style>
@endsection

@section('content')
    <div class="container cycles-page px-3 py-3">
        <div id="cycles-master-container">
            <div class="text-center py-5 text-muted" role="status">
                <div class="spinner-border spinner-border-sm mb-2" style="color:var(--nana-blue)" aria-hidden="true"></div>
                <p class="mt-2 small mb-0">Chargement de vos cycles...</p>
            </div>
        </div>
    </div>

    <script type="module">
        import {
            getAgentDB
        } from '/js/db-manager.js';

        // --- 1. EXPOSITION SYSTÉMATIQUE ---
        window.initialiserRecherche = initialiserRecherche;
        window.afficherCyclesRegroupes = afficherCyclesRegroupes;
        window.viderRecherche = viderRecherche;
        window.gererAffichageCroix = gererAffichageCroix;

        // Fonctions liées aux actions SweetAlert2
        window.ouvrirModif = ouvrirModif;
        window.supprimerCycle = supprimerCycle;

        const pointageShellUrl = @json(route('pwa.shell'));
        let renderRequestId = 0;

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, character => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[character]);
        }

        function getClientName(client) {
            return [client.nom, client.prenom].filter(Boolean).join(' ').trim() || 'Client';
        }

        function parseAmount(value) {
            const amount = Number(value);
            return Number.isFinite(amount) ? amount : 0;
        }

        function countPointages(collectes) {
            return collectes.reduce((total, collecte) => {
                const pointage = Number(collecte.pointage);
                return total + (Number.isFinite(pointage) ? Math.max(0, pointage) : 0);
            }, 0);
        }

        function getCollectesCycle(cycle, collectes) {
            const references = new Set(
                [cycle.cycle_uid, cycle.id]
                    .filter(value => value !== null && value !== undefined)
                    .map(String)
            );
            return collectes.filter(collecte =>
                [collecte.cycle_uid, collecte.cycle_id]
                    .some(reference => reference !== null && reference !== undefined
                        && references.has(String(reference)))
            );
        }

        function formatDate(value) {
            const date = new Date(value);
            return Number.isNaN(date.getTime()) ? 'Date inconnue' : date.toLocaleDateString('fr-FR');
        }

        function showListError(container, message) {
            container.removeAttribute('aria-busy');
            container.innerHTML = `
                <div class="text-center bg-white border rounded-4 shadow-sm p-4 my-4">
                    <i class="bi bi-exclamation-circle fs-2" style="color:var(--nana-blue)" aria-hidden="true"></i>
                    <p class="fw-semibold mt-2 mb-1">${escapeHtml(message)}</p>
                    <button type="button" class="btn btn-sm text-white mt-2" id="retry-cycles"
                            style="background:var(--nana-blue)">Réessayer</button>
                </div>
            `;
            container.querySelector('#retry-cycles')?.addEventListener('click', afficherCyclesRegroupes);
        }

        // --- 2. RENDU DYNAMIQUE ET FILTRAGE ---
        async function afficherCyclesRegroupes() {
            const requestId = ++renderRequestId;
            const input = document.getElementById('inputSearchClient');
            const container = document.getElementById('cycles-master-container');
            const val = input ? input.value.trim() : '';

            if (!container) return;

            const activeDB = getAgentDB();
            if (!activeDB) {
                showListError(container, 'La base locale de cet agent est indisponible.');
                return;
            }

            container.setAttribute('aria-busy', 'true');
            container.innerHTML = `
                <div class="text-center bg-white border rounded-4 shadow-sm py-5 my-3" role="status">
                    <div class="spinner-border spinner-border-sm mb-2" style="color:var(--nana-blue)" aria-hidden="true"></div>
                    <div class="text-muted small">Chargement de vos cycles...</div>
                </div>
            `;

            try {
                const [clients, carnets, cycles, collectesBrutes] = await Promise.all([
                    activeDB.clients.toArray(),
                    activeDB.carnets.toArray(),
                    activeDB.cycles.toArray(),
                    activeDB.collectes.toArray()
                ]);
                if (requestId !== renderRequestId) return;

                const collectes = collectesBrutes.filter(collecte => !collecte.cancelled_at);
                const clientsTries = clients.sort((a, b) =>
                    getClientName(a).localeCompare(getClientName(b), 'fr')
                );
                const carnetsParClient = new Map();
                const cyclesParCarnet = new Map();
                const collectesParReference = new Map();

                for (const carnet of carnets) {
                    const key = String(carnet.client_id);
                    if (!carnetsParClient.has(key)) carnetsParClient.set(key, []);
                    carnetsParClient.get(key).push(carnet);
                }

                for (const cycle of cycles) {
                    const key = String(cycle.carnet_id);
                    if (!cyclesParCarnet.has(key)) cyclesParCarnet.set(key, []);
                    cyclesParCarnet.get(key).push(cycle);
                }

                for (const collecte of collectes) {
                    const references = new Set([collecte.cycle_uid, collecte.cycle_id]
                        .filter(value => value !== null && value !== undefined)
                        .map(String));
                    for (const reference of references) {
                        if (!collectesParReference.has(reference)) collectesParReference.set(reference, []);
                        collectesParReference.get(reference).push(collecte);
                    }
                }

                for (const carnetCycles of cyclesParCarnet.values()) {
                    carnetCycles.sort((a, b) => {
                        const dateA = Date.parse(a.date_debut) || 0;
                        const dateB = Date.parse(b.date_debut) || 0;
                        return dateB - dateA;
                    });
                }

                let html = `<div class="d-flex justify-content-between align-items-center px-1 mb-3">
                    <span class="text-muted small">${val
                        ? `Résultats pour « ${escapeHtml(val)} »`
                        : 'Tous les cycles'}</span>
                    <span id="cycles-visible-count" class="badge rounded-pill" style="color:var(--nana-blue);background:#e8f0f1">
                        Chargement...
                    </span>
                </div>`;
                let auMoinsUnMatch = false;
                let cyclesAffiches = 0;

                for (const client of clientsTries) {
                    const clientName = getClientName(client);
                    if (val && !clientName.toLocaleLowerCase('fr').includes(val.toLocaleLowerCase('fr'))) continue;

                    let clientHtml = '';
                    const clientCarnets = carnetsParClient.get(String(client.id)) || [];

                    for (const carnet of clientCarnets) {
                        const carnetCycles = cyclesParCarnet.get(String(carnet.id)) || [];
                        if (carnetCycles.length === 0) continue;

                        const carnetId = encodeURIComponent(String(carnet.id));
                        const pointageUrl = `${pointageShellUrl}?carnet_id=${carnetId}`;
                        clientHtml += `
                            <section class="cycle-card card shadow-sm mb-3">
                                <div class="cycle-card__header px-3 py-2 d-flex align-items-center gap-2">
                                    <i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i>
                                    <span class="small fw-semibold">Carnet ${escapeHtml(carnet.numero || '—')}</span>
                                </div>
                                <div class="card-body p-0">`;

                        carnetCycles.forEach((cycle, index) => {
                            cyclesAffiches++;
                            const references = new Set(
                                [cycle.cycle_uid, cycle.id]
                                    .filter(value => value !== null && value !== undefined)
                                    .map(String)
                            );
                            const cycleCollectes = new Map();
                            for (const reference of references) {
                                for (const collecte of collectesParReference.get(reference) || []) {
                                    cycleCollectes.set(String(collecte.collecte_uid ?? collecte.id ?? cycleCollectes.size), collecte);
                                }
                            }
                            const collectesCycle = [...cycleCollectes.values()];
                            const nbrPointages = countPointages(collectesCycle);
                            const objectifBrut = Number(cycle.nombre_jours_objectif);
                            const objectif = Number.isFinite(objectifBrut) && objectifBrut > 0
                                ? objectifBrut
                                : 31;
                            const progression = Math.max(0, Math.min(
                                Math.round((nbrPointages / objectif) * 100),
                                100
                            ));
                            const brut = collectesCycle.reduce((sum, collecte) =>
                                sum + parseAmount(collecte.montant), 0);
                            const mise = parseAmount(cycle.montant_journalier);
                            const estTermine = cycle.statut === 'termine' || nbrPointages >= objectif;
                            const estSynchro = Number(cycle.synced) === 1;
                            const afficherSomme = estTermine && (!cycle.retire_at || cycle.retire_at === 'null');
                            const peutAgir = nbrPointages === 0;
                            const bordure = index !== carnetCycles.length - 1 ? 'border-bottom' : '';
                            const montantJournalier = escapeHtml(cycle.montant_journalier ?? '—');
                            const cycleId = escapeHtml(cycle.id);

                            clientHtml += `
                                <article class="px-3 py-3 ${bordure}">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                        <div class="min-w-0">
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <a href="${pointageUrl}" class="text-decoration-none fw-bold"
                                                   style="color:var(--nana-blue);font-size:1.08rem">
                                                    ${montantJournalier} F
                                                </a>
                                                ${estTermine
                                                    ? '<span class="badge bg-success">Clôturé</span>'
                                                    : `<span class="badge border" style="color:var(--nana-blue);background:#f4f7f6">${nbrPointages} / ${objectif} pts</span>`
                                                }
                                                <span class="small" title="${estSynchro ? 'Synchronisé' : 'En attente de synchronisation'}">
                                                    <i class="bi ${estSynchro ? 'bi-cloud-check-fill text-success' : 'bi-cloud-arrow-up text-warning'}"
                                                       aria-hidden="true"></i>
                                                    <span class="visually-hidden">${estSynchro ? 'Synchronisé' : 'En attente de synchronisation'}</span>
                                                </span>
                                            </div>
                                            <div class="text-muted small mt-1">
                                                <i class="bi bi-cash-stack me-1" aria-hidden="true"></i>
                                                Cumul : <strong>${brut.toLocaleString('fr-FR')} F</strong>
                                            </div>
                                        </div>

                                        <div class="text-end flex-shrink-0">
                                            ${afficherSomme ? `
                                                <div class="fw-bold text-white px-2 py-1 rounded-3 mb-1"
                                                     style="font-size:.82rem;background:var(--nana-blue)">
                                                    Net : ${parseAmount(cycle.solde_restant_net).toLocaleString('fr-FR')} F
                                                </div>
                                                <div class="small text-danger">Commission : −${mise.toLocaleString('fr-FR')} F</div>
                                            ` : peutAgir ? `
                                                <div class="d-flex gap-1">
                                                    <button type="button" class="cycle-action text-secondary"
                                                            data-cycle-action="edit" data-cycle-id="${cycleId}"
                                                            aria-label="Modifier le cycle de ${montantJournalier} francs">
                                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                    </button>
                                                    <button type="button" class="cycle-action text-danger"
                                                            data-cycle-action="delete" data-cycle-id="${cycleId}"
                                                            aria-label="Supprimer le cycle de ${montantJournalier} francs">
                                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            ` : '<span class="small text-muted"><i class="bi bi-lock-fill me-1" aria-hidden="true"></i>En cours</span>'}
                                        </div>
                                    </div>

                                    <div class="progress" style="height:7px;background:#e8eeec"
                                         role="progressbar" aria-label="Progression du cycle"
                                         aria-valuenow="${progression}" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar ${progression >= 100 ? 'bg-success' : ''}"
                                             style="width:${progression}%;background-color:var(--nana-blue)"></div>
                                    </div>

                                    <div class="mt-2 d-flex justify-content-between align-items-center gap-2">
                                        <small class="text-muted">
                                            <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                                            Début : ${escapeHtml(formatDate(cycle.date_debut))}
                                        </small>
                                        <a href="${pointageUrl}" class="btn btn-sm fw-semibold text-decoration-none"
                                           style="color:var(--nana-blue)">
                                            Ouvrir <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </article>
                            `;
                        });

                        clientHtml += '</div></section>';
                    }

                    if (clientHtml) {
                        auMoinsUnMatch = true;
                        const initiale = escapeHtml(clientName.charAt(0).toLocaleUpperCase('fr'));
                        html += `
                            <section class="mb-4">
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <div class="cycle-client__avatar rounded-circle d-flex align-items-center justify-content-center"
                                         aria-hidden="true">${initiale}</div>
                                    <h2 class="h6 fw-bold mb-0 text-dark">${escapeHtml(clientName)}</h2>
                                </div>
                                ${clientHtml}
                            </section>
                        `;
                    }
                }

                if (requestId !== renderRequestId) return;
                container.removeAttribute('aria-busy');
                if (!auMoinsUnMatch) {
                    container.innerHTML = `
                        <div class="text-center bg-white border rounded-4 shadow-sm py-5 px-3">
                            <span class="d-inline-flex rounded-circle align-items-center justify-content-center mb-3"
                                  style="width:56px;height:56px;color:var(--nana-blue);background:#edf3f3">
                                <i class="bi ${val ? 'bi-search' : 'bi-journal-x'} fs-4" aria-hidden="true"></i>
                            </span>
                            <h2 class="h6 fw-bold text-dark">${val ? 'Aucun résultat' : 'Aucun cycle disponible'}</h2>
                            <p class="small text-muted mb-0">${val
                                ? 'Essayez un autre nom de client.'
                                : 'Les cycles apparaîtront ici après le chargement des données.'}</p>
                        </div>
                    `;
                    return;
                }

                container.innerHTML = html;
                const countElement = container.querySelector('#cycles-visible-count');
                if (countElement) {
                    countElement.textContent = `${cyclesAffiches} ${cyclesAffiches === 1 ? 'cycle' : 'cycles'}`;
                }
            } catch (error) {
                if (requestId !== renderRequestId) return;
                console.error('Erreur d’affichage des cycles :', error);
                container.removeAttribute('aria-busy');
                showListError(container, 'Impossible de charger les cycles pour le moment.');
            }
        }

        document.getElementById('cycles-master-container')?.addEventListener('click', event => {
            if (!(event.target instanceof Element)) return;
            const action = event.target.closest('[data-cycle-action]');
            if (!action) return;

            const id = Number(action.dataset.cycleId);
            if (!Number.isSafeInteger(id) || id <= 0) {
                console.error('Identifiant de cycle local invalide.');
                return;
            }

            if (action.dataset.cycleAction === 'edit') ouvrirModif(id);
            if (action.dataset.cycleAction === 'delete') supprimerCycle(id);
        });

        // --- 3. ACTIONS DE MODIFICATION SWEETALERT2 ---
        async function ouvrirModif(id) {
            const activeDB = getAgentDB();
            try {
                if (!activeDB) throw new Error('Base locale indisponible.');
                let cycle;
                try {
                    cycle = await activeDB.cycles.get(id);
                } catch (error) {
                    console.error('Erreur de lecture du cycle avant suppression :', error);
                    return Swal.fire({
                        icon: 'error',
                        title: 'Cycle inaccessible',
                        text: 'Impossible de vérifier ce cycle sur cet appareil.'
                    });
                }
                if (!cycle) return;

                const {
                    value: nouveauMontant
                } = await Swal.fire({
                    title: 'Modifier le cycle',
                    html: `
                    <div class="p-2 text-start">
                        <label class="form-label small fw-bold text-muted mb-1">Montant journalier (F)</label>
                        <input type="number" id="swal-edit-montant" class="form-control p-3 text-center fw-bold"
                               min="100" step="1" inputmode="numeric" value="${escapeHtml(cycle.montant_journalier)}"
                               style="border-radius: 12px; font-size: 1.2rem;">
                        <div id="swal-error-montant" class="text-danger mt-1 d-none" style="font-size: 0.75rem;">
                            <i class="bi bi-exclamation-circle me-1"></i> Entrez un montant entier d’au moins 100 F.
                        </div>
                    </div>
                `,
                    showCancelButton: true,
                    confirmButtonText: 'Enregistrer',
                    cancelButtonText: 'Annuler',
                    confirmButtonColor: '#134E5E',
                    reverseButtons: true,
                    didOpen: () => {
                        const input = document.getElementById('swal-edit-montant');
                        if (input) input.focus();
                    },
                    preConfirm: () => {
                        const montant = Number(document.getElementById('swal-edit-montant').value);
                        if (!Number.isSafeInteger(montant) || montant < 100) {
                            document.getElementById('swal-error-montant').classList.remove('d-none');
                            return false;
                        }
                        return montant;
                    }
                });

                if (nouveauMontant !== undefined) {
                    await activeDB.cycles.update(id, {
                        montant_journalier: nouveauMontant,
                        synced: 0
                    });

                    Swal.fire({
                        icon: 'success',
                        title: 'Mis à jour !',
                        confirmButtonColor: '#134E5E',
                        timer: 1000,
                        showConfirmButton: false
                    });
                    await afficherCyclesRegroupes();
                }
            } catch (error) {
                console.error('Erreur de modification du cycle :', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Modification impossible',
                    text: 'Le cycle n’a pas pu être modifié sur cet appareil.'
                });
            }
        }

        // --- 4. ACTION DE SUPPRESSION SWEETALERT2 ---
        async function supprimerCycle(id) {
            const activeDB = getAgentDB();
            if (!activeDB) {
                return Swal.fire({
                    icon: 'error',
                    title: 'Base locale indisponible',
                    text: 'Reconnectez-vous à votre espace agent puis réessayez.'
                });
            }

            const cycle = await activeDB.cycles.get(id);
            if (!cycle) {
                return Swal.fire({
                    icon: 'error',
                    title: 'Cycle introuvable',
                    text: 'La liste va être actualisée.'
                }).then(afficherCyclesRegroupes);
            }

            const result = await Swal.fire({
                title: 'Supprimer ce cycle ?',
                text: 'Le cycle et ses collectes seront retirés de cet appareil. La suppression ne sera pas envoyée au serveur : un cycle déjà synchronisé peut réapparaître au prochain chargement.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler',
                reverseButtons: true
            });

            if (result.isConfirmed) {
                try {
                    await activeDB.transaction('rw', activeDB.cycles, activeDB.collectes, async () => {
                        const cycleActuel = await activeDB.cycles.get(id);
                        if (!cycleActuel) throw new Error('Cycle introuvable.');

                        const collectesAssociees = getCollectesCycle(
                            cycleActuel,
                            await activeDB.collectes.toArray()
                        );
                        const pointages = collectesAssociees.filter(collecte => !collecte.cancelled_at);
                        if (countPointages(pointages) > 0) {
                            throw new Error('Un cycle avec des pointages ne peut pas être supprimé.');
                        }

                        await activeDB.collectes.bulkDelete(
                            collectesAssociees.map(collecte => collecte.id)
                        );
                        await activeDB.cycles.delete(id);
                    });
                    Swal.fire({
                        title: 'Supprimé !',
                        icon: 'success',
                        confirmButtonColor: '#134E5E',
                        timer: 1000,
                        showConfirmButton: false
                    });
                    await afficherCyclesRegroupes();
                } catch (error) {
                    console.error('Erreur de suppression du cycle :', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Suppression impossible',
                        text: error.message === 'Un cycle avec des pointages ne peut pas être supprimé.'
                            ? error.message
                            : 'Le cycle local n’a pas pu être supprimé.'
                    });
                }
            }
        }

        // --- 5. ENGINES DE RECHERCHE & DATALIST ---
        async function viderRecherche() {
            const input = document.getElementById('inputSearchClient');
            if (!input) return;
            input.value = '';
            gererAffichageCroix();
            await afficherCyclesRegroupes();
        }

        function gererAffichageCroix() {
            const input = document.getElementById('inputSearchClient');
            const clearButton = document.getElementById('btnViderRecherche');
            if (!input || !clearButton) return;
            const val = input.value.trim();
            clearButton.classList.toggle('d-none', val.length === 0);
        }

        async function initialiserRecherche() {
            const activeDB = getAgentDB();
            const container = document.getElementById('cycles-master-container');
            if (!activeDB) {
                if (container) showListError(container, 'La base locale de cet agent est indisponible.');
                return;
            }

            try {
                const clients = await activeDB.clients.toArray();
                const dl = document.getElementById('datalistClientsCycles');
                if (dl) {
                    dl.replaceChildren(...clients.map(client => {
                        const option = document.createElement('option');
                        option.value = getClientName(client);
                        return option;
                    }));
                }

                await afficherCyclesRegroupes();
            } catch (error) {
                console.error('Erreur d’initialisation de la recherche des cycles :', error);
                if (container) showListError(container, 'Impossible de charger les données des clients.');
            }
        }

        // Chargement initial au boot de la PWA
        initialiserRecherche();
    </script>
@endsection
