@extends('pwa.layouts.app')

@section('header')
    <style>
        body {
            background: var(--nana-bg, #f4f7f6);
        }

        .collectes-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            width: 100%;
            padding: .25rem .5rem;
        }

        .collectes-header__title {
            min-width: 0;
            margin: 0;
            color: var(--nana-blue, #134e5e);
            font-size: 1.08rem;
            font-weight: 750;
        }

        .collectes-header__button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            flex: 0 0 auto;
            padding: 0;
            color: var(--nana-blue, #134e5e);
            border: 0;
            border-radius: 12px;
        }

        .collectes-header__button:hover {
            color: var(--nana-blue, #134e5e);
            background: rgba(19, 78, 94, .08);
        }

        .collectes-header__button:focus-visible,
        .collectes-search__input:focus-visible,
        .collectes-filter:focus-visible,
        .collecte-action:focus-visible {
            outline: 3px solid var(--nana-blue, #134e5e);
            outline-offset: 3px;
            box-shadow: none;
        }

        .collectes-search {
            display: flex;
            align-items: center;
            gap: .65rem;
            width: 100%;
        }

        #header-search-mode[hidden],
        #header-default-mode[hidden] {
            display: none !important;
        }

        .collectes-search__input {
            min-width: 0;
            height: 44px;
            border: 1px solid #dce5e6;
            border-radius: 12px;
            background: #f8faf9;
            font-size: 1rem;
        }

        .collectes-search__input:focus {
            border-color: var(--nana-blue, #134e5e);
            box-shadow: 0 0 0 .2rem rgba(19, 78, 94, .12);
        }

        .collectes-page {
            padding-bottom: max(5rem, env(safe-area-inset-bottom));
        }

        .collectes-filter-bar {
            position: sticky;
            z-index: 1020;
            top: 0;
            padding: .75rem 0;
            background: rgba(255, 255, 255, .97);
            border-bottom: 1px solid #e4ebe8;
            box-shadow: 0 3px 12px rgba(27, 55, 47, .05);
            backdrop-filter: blur(8px);
        }

        .collectes-filter-group {
            display: flex;
            gap: .5rem;
        }

        .collectes-filter {
            min-height: 42px;
            flex: 1;
            padding: .45rem .6rem;
            color: #53645f;
            background: #fff;
            border: 1px solid #dce5e2;
            border-radius: 999px;
            font-size: .84rem;
            font-weight: 650;
            white-space: nowrap;
        }

        .collectes-filter[aria-pressed="true"] {
            color: #fff;
            background: var(--nana-blue, #134e5e);
            border-color: var(--nana-blue, #134e5e);
            box-shadow: 0 3px 8px rgba(19, 78, 94, .16);
        }

        .collectes-filter[aria-pressed="true"] i {
            color: var(--nana-green, #78b13f);
        }

        .collectes-filter__count {
            margin-left: .2rem;
            font-size: .75rem;
            opacity: .85;
        }

        .collectes-view-label {
            padding: .25rem .15rem .65rem;
            color: #687872;
            font-size: .8rem;
            font-weight: 650;
        }

        .client-group {
            margin-bottom: 1.1rem;
        }

        .client-group__heading {
            display: flex;
            align-items: center;
            gap: .65rem;
            margin: 0 0 .55rem;
            padding: 0 .15rem;
            color: #293a35;
            font-size: .98rem;
            font-weight: 700;
        }

        .client-group__avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            color: var(--nana-blue, #134e5e);
            background: #eaf1f2;
            border-radius: 11px;
            font-size: .8rem;
            font-weight: 750;
        }

        .client-group__collection-count {
            margin-left: auto;
            color: #687872;
            font-size: .77rem;
            font-weight: 500;
        }

        .cycle-card {
            overflow: hidden;
            margin-bottom: .65rem;
            background: #fff;
            border: 1px solid #e4ebe8;
            border-radius: 15px;
            box-shadow: 0 3px 12px rgba(27, 55, 47, .045);
        }

        .cycle-card__header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: .75rem;
            padding: .85rem .9rem;
            background: #f8faf9;
            border-bottom: 1px solid #edf1ef;
        }

        .cycle-card__carnet {
            min-width: 0;
            color: #344840;
            font-size: .87rem;
            font-weight: 700;
        }

        .cycle-card__status {
            display: inline-block;
            margin-top: .2rem;
            color: #64736f;
            font-size: .76rem;
            font-weight: 500;
        }

        .cycle-card__total {
            flex: 0 0 auto;
            text-align: right;
        }

        .cycle-card__total-label {
            display: block;
            color: #687872;
            font-size: .73rem;
        }

        .cycle-card__total-amount {
            display: block;
            color: var(--nana-blue, #134e5e);
            font-size: .96rem;
            font-weight: 750;
            white-space: nowrap;
        }

        .collection-list {
            display: grid;
        }

        .collection-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            min-width: 0;
            padding: .7rem .85rem;
        }

        .collection-row + .collection-row {
            border-top: 1px solid #edf1ef;
        }

        .collection-row__details {
            min-width: 0;
        }

        .collection-row__amount {
            color: #273832;
            font-size: .94rem;
            font-weight: 700;
        }

        .collection-row__meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .25rem .55rem;
            margin-top: .15rem;
            color: #687872;
            font-size: .8rem;
        }

        .collection-row__days {
            color: var(--nana-blue, #134e5e);
            font-weight: 650;
        }

        .collection-row__sync {
            display: inline-flex;
            align-items: center;
            gap: .25rem;
            padding: .2rem .45rem;
            color: #805400;
            background: #fff3d6;
            border-radius: 999px;
            font-size: .75rem;
            font-weight: 650;
        }

        .collection-row__sync--done {
            color: #35631f;
            background: #edf5e7;
        }

        .collection-actions {
            display: flex;
            align-items: center;
            gap: .4rem;
            flex: 0 0 auto;
        }

        .collecte-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            padding: 0;
            background: #fff;
            border: 1px solid #e1e8e5;
            border-radius: 12px;
            font-size: 1rem;
        }

        .collecte-action--edit {
            color: var(--nana-blue, #134e5e);
        }

        .collecte-action--cancel {
            color: #a63b3b;
        }

        .collecte-action:hover {
            background: #f7faf8;
        }

        .collectes-empty,
        .collectes-loading {
            padding: 2.75rem 1rem;
            text-align: center;
        }

        .collectes-empty__icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 60px;
            height: 60px;
            margin-bottom: .8rem;
            color: var(--nana-blue, #134e5e);
            background: #eaf1f2;
            border-radius: 50%;
            font-size: 1.5rem;
        }

        .collectes-error {
            border-radius: 14px;
        }

        @media (max-width: 360px) {
            .collectes-filter {
                padding-right: .4rem;
                padding-left: .4rem;
                font-size: .77rem;
            }

            .collection-row {
                padding-right: .65rem;
                padding-left: .65rem;
            }

            .collecte-action {
                width: 40px;
                height: 40px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
                animation-duration: .01ms !important;
            }
        }
    </style>

    <div class="collectes-header" id="header-default-mode">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <button type="button" onclick="toggleSidebar()" class="btn btn-light collectes-header__button"
                aria-label="Ouvrir le menu">
                <i class="bi bi-list fs-4" aria-hidden="true"></i>
            </button>
            <h1 class="collectes-header__title text-truncate">Liste des collectes</h1>
        </div>
        <button type="button" id="searchOpenButton" class="btn btn-light collectes-header__button"
            aria-label="Rechercher une collecte" aria-expanded="false" aria-controls="header-search-mode">
            <i class="bi bi-search fs-5" aria-hidden="true"></i>
        </button>
    </div>

    <div class="collectes-search px-2" id="header-search-mode" hidden>
        <button type="button" id="searchCloseButton" class="btn btn-light collectes-header__button"
            aria-label="Fermer la recherche">
            <i class="bi bi-arrow-left fs-5" aria-hidden="true"></i>
        </button>
        <div class="position-relative flex-grow-1">
            <label for="inputSearchClient" class="visually-hidden">
                Rechercher par nom, prénom, téléphone ou numéro de carnet
            </label>
            <input type="search" class="form-control collectes-search__input pe-5"
                list="datalistClients" id="inputSearchClient" placeholder="Client, téléphone ou n° de carnet"
                autocomplete="off" autocapitalize="none" spellcheck="false">
            <button type="button" id="btnViderRecherche"
                class="btn position-absolute end-0 top-50 translate-middle-y border-0 text-muted d-none"
                aria-label="Effacer la recherche">
                <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
            </button>
        </div>
        <datalist id="datalistClients"></datalist>
    </div>
@endsection

@section('content')
    <div class="collectes-filter-bar">
        <div class="container-fluid px-3">
            <div class="collectes-filter-group" id="filter-group" role="group"
                aria-label="Filtrer par état de synchronisation">
                <button type="button" data-filter="non_synchro" id="btn-filter-non-synchro"
                    class="collectes-filter" aria-pressed="true">
                    <i class="bi bi-cloud-arrow-up me-1" aria-hidden="true"></i>À synchroniser
                </button>
                <button type="button" data-filter="synchro" id="btn-filter-synchro"
                    class="collectes-filter" aria-pressed="false">
                    <i class="bi bi-cloud-check me-1" aria-hidden="true"></i>Synchronisées
                </button>
                <button type="button" data-filter="tous" id="btn-filter-tous"
                    class="collectes-filter" aria-pressed="false">
                    Toutes
                </button>
            </div>
        </div>
    </div>

    <main class="container-fluid px-3 py-3 collectes-page">
        <p id="collectes-announcement" class="visually-hidden" aria-live="polite" aria-atomic="true"></p>
        <div id="collectes-master-container" aria-busy="true">
            <div class="collectes-loading" role="status">
                <div class="spinner-border spinner-border-sm" style="color: var(--nana-blue, #134e5e);"
                    aria-hidden="true"></div>
                <p class="text-muted small mt-2 mb-0">Chargement des collectes...</p>
            </div>
        </div>
    </main>

    <script type="module">
        import { getAgentDB, appendActivityEvent } from '/js/db-manager.js';

        let filtreActuel = 'non_synchro';
        let toutesLesCollectes = [];
        let tousLesClients = [];
        let clientsParId = new Map();
        let carnetsParId = new Map();
        let cyclesParId = new Map();
        let cyclesParUid = new Map();
        let rechercheTimer;

        const container = document.getElementById('collectes-master-container');
        const annonceCollectes = document.getElementById('collectes-announcement');
        const inputRecherche = document.getElementById('inputSearchClient');
        const boutonEffacer = document.getElementById('btnViderRecherche');
        const nombreFormatter = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });

        function keyOf(value) {
            const numeric = Number(value);
            return Number.isSafeInteger(numeric) ? String(numeric) : String(value ?? '');
        }

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, character => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[character]);
        }

        function normaliserTexte(value) {
            return String(value ?? '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        }

        function chiffresSeulement(value) {
            return String(value ?? '').replace(/\D/g, '');
        }

        function montantValide(value) {
            const montant = Number(value);
            return Number.isFinite(montant) ? montant : 0;
        }

        function formaterMontant(value) {
            return nombreFormatter.format(montantValide(value));
        }

        function formatDate(value) {
            if (value == null || value === '') return 'Date indisponible';
            const date = value instanceof Date ? value : new Date(value);
            if (Number.isNaN(date.getTime())) return 'Date indisponible';
            return new Intl.DateTimeFormat('fr-FR', {
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            }).format(date);
        }

        function datePourTri(collecte) {
            const valeur = collecte.created_at || collecte.date_saisie;
            if (valeur == null || valeur === '') return 0;
            const date = valeur instanceof Date ? valeur : new Date(valeur);
            return Number.isNaN(date.getTime()) ? 0 : date.getTime();
        }

        function cyclePourCollecte(collecte) {
            const cycleUid = collecte.cycle_uid == null ? null : String(collecte.cycle_uid);
            return (cycleUid ? cyclesParUid.get(cycleUid) : null) ||
                cyclesParId.get(keyOf(collecte.cycle_id)) ||
                null;
        }

        function carnetPourCycle(cycle) {
            return cycle ? carnetsParId.get(keyOf(cycle.carnet_id)) ?? null : null;
        }

        function collectesCorrespondantes(query) {
            const termes = normaliserTexte(query).split(/\s+/).filter(Boolean);
            if (termes.length === 0) return toutesLesCollectes;

            return toutesLesCollectes.filter(collecte => {
                const client = clientsParId.get(keyOf(collecte.client_id));
                const carnet = carnetPourCycle(cyclePourCollecte(collecte));
                const texteIndexe = normaliserTexte([
                    client?.nom,
                    client?.prenom,
                    client?.telephone,
                    carnet?.numero
                ].join(' '));
                const indexNumerique = [
                    chiffresSeulement(client?.telephone),
                    chiffresSeulement(carnet?.numero)
                ];
                return termes.every(terme => {
                    if (texteIndexe.includes(terme)) return true;
                    const chiffres = chiffresSeulement(terme);
                    return chiffres.length > 0 && indexNumerique.some(valeur => valeur.includes(chiffres));
                });
            });
        }

        function collectesSelonFiltre(collectes) {
            if (filtreActuel === 'non_synchro') {
                return collectes.filter(collecte => Number(collecte.synced) === 0);
            }
            if (filtreActuel === 'synchro') {
                return collectes.filter(collecte => Number(collecte.synced) === 1);
            }
            return collectes;
        }

        function remplirDatalist() {
            const datalist = document.getElementById('datalistClients');
            datalist.replaceChildren();
            tousLesClients.forEach(client => {
                const option = document.createElement('option');
                option.value = `${client.nom ?? ''} ${client.prenom ?? ''}`.trim();
                datalist.append(option);
            });
        }

        function mettreAJourBoutonEffacer() {
            boutonEffacer.classList.toggle('d-none', inputRecherche.value.trim().length === 0);
        }

        function afficherVide(query, collectesCorrespondantesAuClient) {
            let titre = 'Aucune collecte';
            let message = 'Aucun pointage n’a encore été enregistré.';
            let icone = 'bi-inbox';

            if (query.trim()) {
                titre = 'Aucun résultat';
                message = `Aucune collecte ne correspond à « ${escapeHtml(query.trim())} » avec le filtre sélectionné.`;
                icone = 'bi-search';
            } else if (filtreActuel === 'non_synchro') {
                if (toutesLesCollectes.length === 0) {
                    titre = 'Aucune collecte enregistrée';
                    message = 'Les collectes enregistrées sur cet appareil apparaîtront ici.';
                } else {
                    titre = 'Tout est synchronisé';
                    message = 'Aucune collecte ne reste à envoyer depuis cet appareil.';
                    icone = 'bi-cloud-check';
                }
            } else if (filtreActuel === 'synchro') {
                titre = 'Aucune collecte synchronisée';
                message = 'Les collectes synchronisées apparaîtront ici.';
                icone = 'bi-cloud-arrow-up';
            } else if (collectesCorrespondantesAuClient.length === 0 && toutesLesCollectes.length > 0) {
                titre = 'Aucun résultat';
                message = 'Aucune collecte ne correspond à la recherche.';
                icone = 'bi-search';
            }

            container.innerHTML = `
                <section class="collectes-empty">
                    <div class="collectes-empty__icon" aria-hidden="true"><i class="bi ${icone}"></i></div>
                    <h2 class="h6 fw-bold text-dark mb-1">${titre}</h2>
                    <p class="text-muted small mb-0">${message}</p>
                </section>`;
        }

        function afficherCollectes() {
            const query = inputRecherche.value.trim();
            const rechercheClient = collectesCorrespondantes(query);
            const collectesAffichees = collectesSelonFiltre(rechercheClient);
            annonceCollectes.textContent =
                `${collectesAffichees.length} collecte${collectesAffichees.length === 1 ? '' : 's'} affichée${collectesAffichees.length === 1 ? '' : 's'}.`;
            const libelleVue = filtreActuel === 'non_synchro'
                ? 'À synchroniser'
                : filtreActuel === 'synchro'
                    ? 'Synchronisées'
                    : 'Toutes les collectes';

            if (collectesAffichees.length === 0) {
                afficherVide(query, rechercheClient);
                container.setAttribute('aria-busy', 'false');
                return;
            }

            let html = `<div class="collectes-view-label">${escapeHtml(query || libelleVue)}</div>`;
            const groupesClients = new Map();
            collectesAffichees.forEach(collecte => {
                const clientKey = keyOf(collecte.client_id);
                if (!groupesClients.has(clientKey)) groupesClients.set(clientKey, []);
                groupesClients.get(clientKey).push(collecte);
            });

            const groupesTries = [...groupesClients.entries()].sort((a, b) => {
                const clientA = clientsParId.get(a[0]);
                const clientB = clientsParId.get(b[0]);
                const nomA = `${clientA?.nom ?? ''} ${clientA?.prenom ?? ''}`.trim();
                const nomB = `${clientB?.nom ?? ''} ${clientB?.prenom ?? ''}`.trim();
                return nomA.localeCompare(nomB, 'fr', { sensitivity: 'base' });
            });

            for (const [clientKey, collectesClient] of groupesTries) {
                const client = clientsParId.get(clientKey);
                const nomClient = client
                    ? `${client.nom ?? ''} ${client.prenom ?? ''}`.trim() || 'Client sans nom'
                    : 'Client introuvable';
                const initiales = Array.from(nomClient.trim())[0]?.toLocaleUpperCase('fr-FR') ?? '?';
                const groupesCycles = new Map();

                collectesClient.forEach(collecte => {
                    const cycle = cyclePourCollecte(collecte);
                    const groupKey = cycle?.cycle_uid != null
                        ? `uid:${String(cycle.cycle_uid)}`
                        : cycle?.id != null
                            ? `id:${keyOf(cycle.id)}`
                            : collecte.cycle_uid != null
                                ? `uid:${String(collecte.cycle_uid)}`
                                : collecte.cycle_id != null
                                    ? `id:${keyOf(collecte.cycle_id)}`
                                    : `collecte:${keyOf(collecte.id)}`;
                    if (!groupesCycles.has(groupKey)) groupesCycles.set(groupKey, []);
                    groupesCycles.get(groupKey).push(collecte);
                });

                const totalClient = collectesClient.length;
                html += `
                    <section class="client-group" aria-label="Collectes de ${escapeHtml(nomClient)}">
                        <h2 class="client-group__heading">
                            <span class="client-group__avatar" aria-hidden="true">${escapeHtml(initiales)}</span>
                            <span class="text-truncate">${escapeHtml(nomClient)}</span>
                            <span class="client-group__collection-count">
                                ${totalClient} collecte${totalClient === 1 ? '' : 's'}
                            </span>
                        </h2>`;

                for (const collectesCycle of groupesCycles.values()) {
                    collectesCycle.sort((a, b) => datePourTri(b) - datePourTri(a));
                    const cycleData = cyclePourCollecte(collectesCycle[0]);
                    const carnetData = carnetPourCycle(cycleData);
                    const totalMontant = collectesCycle.reduce(
                        (total, collecte) => total + montantValide(collecte.montant),
                        0
                    );
                    const carnetLabel = carnetData?.numero != null
                        ? `Carnet n° ${carnetData.numero}`
                        : 'Carnet indisponible';
                    const cycleLabel = cycleData?.statut === 'en_cours'
                        ? 'Cycle en cours'
                        : cycleData?.statut === 'termine'
                            ? Number(cycleData.synced) === 0
                                ? 'Clôturé · à synchroniser'
                                : 'Cycle clôturé'
                            : cycleData?.statut === 'annule'
                                ? 'Cycle annulé'
                                : 'Cycle indisponible';

                    html += `
                        <article class="cycle-card">
                            <div class="cycle-card__header">
                                <div class="min-w-0">
                                    <div class="cycle-card__carnet">${escapeHtml(carnetLabel)}</div>
                                    <div class="cycle-card__status">${cycleLabel}</div>
                                </div>
                                <div class="cycle-card__total">
                                    <span class="cycle-card__total-label">Total affiché · ${collectesCycle.length} collecte${collectesCycle.length === 1 ? '' : 's'}</span>
                                    <span class="cycle-card__total-amount">${formaterMontant(totalMontant)} FCFA</span>
                                </div>
                            </div>
                            <div class="collection-list" role="list">`;

                    collectesCycle.forEach(collecte => {
                        const date = formatDate(collecte.created_at || collecte.date_saisie);
                        const pointage = Number(collecte.pointage);
                        const joursLabel = Number.isSafeInteger(pointage) && pointage > 0
                            ? `${pointage} jour${pointage === 1 ? '' : 's'}`
                            : 'Journées indisponibles';
                        const collecteId = Number(collecte.id);
                        const idActionnable = Number.isSafeInteger(collecteId) && collecteId > 0;
                        const nonSynchronisee = Number(collecte.synced) === 0;
                        const syncLabel = nonSynchronisee
                            ? '<span class="collection-row__sync"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>À synchroniser</span>'
                            : Number(collecte.synced) === 1
                                ? '<span class="collection-row__sync collection-row__sync--done"><i class="bi bi-cloud-check" aria-hidden="true"></i>Synchronisée</span>'
                                : '<span class="collection-row__sync">État inconnu</span>';
                        const actions = nonSynchronisee && idActionnable
                            ? `
                                <div class="collection-actions">
                                    <button type="button" class="collecte-action collecte-action--edit"
                                        data-collecte-action="edit" data-collecte-id="${collecteId}"
                                        aria-label="Modifier le pointage du ${escapeHtml(date)}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" class="collecte-action collecte-action--cancel"
                                        data-collecte-action="cancel" data-collecte-id="${collecteId}"
                                        aria-label="Annuler la collecte du ${escapeHtml(date)}">
                                        <i class="bi bi-trash3" aria-hidden="true"></i>
                                    </button>
                                </div>`
                            : `<span class="collection-actions" aria-label="${nonSynchronisee ? 'Actions indisponibles' : 'Collecte synchronisée'}">
                                ${nonSynchronisee ? '' : '<i class="bi bi-cloud-check-fill text-success fs-5" aria-hidden="true"></i>'}
                            </span>`;

                        html += `
                            <div class="collection-row" role="listitem">
                                <div class="collection-row__details">
                                    <div class="collection-row__amount">${formaterMontant(collecte.montant)} FCFA</div>
                                    <div class="collection-row__meta">
                                        <span>${escapeHtml(date)}</span>
                                        <span class="collection-row__days">${escapeHtml(joursLabel)}</span>
                                        ${syncLabel}
                                    </div>
                                </div>
                                ${actions}
                            </div>`;
                    });

                    html += `</div></article>`;
                }

                html += `</section>`;
            }

            container.innerHTML = html;
            container.setAttribute('aria-busy', 'false');
        }

        function mettreAJourFiltres() {
            document.querySelectorAll('[data-filter]').forEach(button => {
                const selected = button.dataset.filter === filtreActuel;
                button.setAttribute('aria-pressed', String(selected));
            });
        }

        function viderRecherche() {
            inputRecherche.value = '';
            mettreAJourBoutonEffacer();
            afficherCollectes();
        }

        async function cyclePourCollecteDansBase(database, collecte) {
            if (collecte.cycle_uid != null) {
                const cycleParUid = await database.cycles
                    .where('cycle_uid').equals(String(collecte.cycle_uid)).first();
                if (cycleParUid) return cycleParUid;
            }
            const cycleId = Number(collecte.cycle_id);
            return Number.isSafeInteger(cycleId) && cycleId > 0
                ? database.cycles.get(cycleId)
                : null;
        }

        async function collectesDuCycle(database, collecte) {
            const cycle = await cyclePourCollecteDansBase(database, collecte);
            const cycleUid = cycle?.cycle_uid ?? collecte.cycle_uid;
            const cycleId = cycle?.id ?? collecte.cycle_id;
            const requetes = [];

            if (cycleUid != null && String(cycleUid) !== '') {
                requetes.push(database.collectes
                    .where('cycle_uid').equals(String(cycleUid)).toArray());
            }
            if (cycleId != null && String(cycleId) !== '') {
                const numericId = Number(cycleId);
                const idKeys = [String(cycleId)];
                if (Number.isSafeInteger(numericId) && numericId > 0) idKeys.push(numericId);
                requetes.push(database.collectes.where('cycle_id').anyOf(idKeys).toArray());
            }

            const uniques = new Map();
            (await Promise.all(requetes)).flat().forEach(item => {
                const key = item.id != null ? `id:${keyOf(item.id)}` : `uid:${String(item.collecte_uid)}`;
                uniques.set(key, item);
            });
            return [...uniques.values()];
        }

        async function chargerDonneesClient() {
            container.setAttribute('aria-busy', 'true');
            container.innerHTML = `
                <div class="collectes-loading" role="status" aria-live="polite">
                    <div class="spinner-border spinner-border-sm" style="color: var(--nana-blue, #134e5e);"
                        aria-hidden="true"></div>
                    <p class="text-muted small mt-2 mb-0">Mise à jour des collectes...</p>
                </div>`;

            try {
                const database = getAgentDB();
                if (!database) throw new Error('Base locale indisponible.');
                if (!database.isOpen()) await database.open();

                const [collectes, clients, cycles, carnets] = await Promise.all([
                    database.collectes.toArray(),
                    database.clients.orderBy('nom').toArray(),
                    database.cycles.toArray(),
                    database.carnets.toArray()
                ]);

                toutesLesCollectes = collectes.filter(collecte => !collecte.cancelled_at);
                tousLesClients = clients;
                clientsParId = new Map(clients.map(client => [keyOf(client.id), client]));
                carnetsParId = new Map(carnets.map(carnet => [keyOf(carnet.id), carnet]));
                cyclesParId = new Map(cycles.map(cycle => [keyOf(cycle.id), cycle]));
                cyclesParUid = new Map(cycles
                    .filter(cycle => cycle.cycle_uid != null)
                    .map(cycle => [String(cycle.cycle_uid), cycle]));

                remplirDatalist();
                mettreAJourBoutonEffacer();
                mettreAJourFiltres();
                afficherCollectes();
            } catch (error) {
                console.error('Erreur lors du chargement des collectes locales :', error);
                container.innerHTML = `
                    <div class="alert alert-danger collectes-error" role="alert">
                        <strong>Chargement impossible</strong>
                        <p class="small mt-1 mb-2">Les collectes locales n’ont pas pu être lues. Vérifiez le stockage de cet appareil puis réessayez.</p>
                        <button type="button" class="btn btn-outline-danger" data-action="retry">
                            Réessayer
                        </button>
                    </div>`;
                container.setAttribute('aria-busy', 'false');
            }
        }

        async function confirmerSuppression(id) {
            const result = await Swal.fire({
                title: 'Annuler cette collecte ?',
                input: 'textarea',
                inputLabel: 'Motif de l’annulation',
                inputPlaceholder: 'Expliquez brièvement la raison',
                inputAttributes: { maxlength: 500 },
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#a63b3b',
                cancelButtonColor: '#64736f',
                confirmButtonText: 'Oui, annuler',
                cancelButtonText: 'Retour',
                reverseButtons: true,
                preConfirm: reason => {
                    if (!reason || !reason.trim()) {
                        Swal.showValidationMessage('Le motif est obligatoire.');
                        return false;
                    }
                    return reason.trim();
                }
            });

            if (!result.isConfirmed || !result.value) return;

            const activeDB = getAgentDB();
            if (!activeDB) throw new Error('Base locale indisponible.');
            const collecteInitiale = await activeDB.collectes.get(id);
            if (!collecteInitiale) throw new Error('Collecte introuvable.');
            const cycleInitial = await cyclePourCollecteDansBase(activeDB, collecteInitiale);
            if (!cycleInitial) throw new Error('Cycle associé introuvable.');

            let raisonRefusAnnulation = null;
            let cycleReouvert = false;
            await activeDB.transaction(
                'rw',
                activeDB.collectes,
                activeDB.cycles,
                activeDB.activity_events,
                async () => {
                    const collecteActuelle = await activeDB.collectes.get(id);
                    const cycleActuel = await activeDB.cycles.get(cycleInitial.id);
                    if (!collecteActuelle || collecteActuelle.cancelled_at ||
                        Number(collecteActuelle.synced) !== 0 || !cycleActuel) {
                        raisonRefusAnnulation = 'stale';
                        return;
                    }

                    const collectesRestantes = (await collectesDuCycle(activeDB, collecteActuelle))
                        .filter(item => item.id !== id && !item.cancelled_at);
                    const pointagesRestants = collectesRestantes.map(item => Number(item.pointage));
                    const joursRestants = pointagesRestants.reduce((sum, value) => sum + value, 0);
                    if (pointagesRestants.some(value => !Number.isSafeInteger(value) || value <= 0) ||
                        !Number.isSafeInteger(joursRestants) || joursRestants > 31) {
                        raisonRefusAnnulation = 'invalid_data';
                        return;
                    }

                    const cyclesCarnet = await activeDB.cycles
                        .where('carnet_id').equals(Number(cycleActuel.carnet_id))
                        .toArray();
                    const autreCycleActif = cyclesCarnet.some(item =>
                        keyOf(item.id) !== keyOf(cycleActuel.id) && item.statut === 'en_cours'
                    );
                    let statut = cycleActuel.statut;
                    if (cycleActuel.statut === 'en_cours') {
                        statut = autreCycleActif || joursRestants >= 31 ? 'termine' : 'en_cours';
                    } else if (cycleActuel.statut === 'termine' &&
                        Number(cycleActuel.synced) === 0 && !autreCycleActif && joursRestants < 31) {
                        statut = 'en_cours';
                    }
                    const fermeture = cycleActuel.statut === 'en_cours' && statut === 'termine'
                        ? new Date().toISOString()
                        : null;
                    cycleReouvert = cycleActuel.statut === 'termine' && statut === 'en_cours';

                    await activeDB.collectes.update(id, {
                        cancelled_at: new Date().toISOString(),
                        cancellation_reason: result.value,
                        synced: 0
                    });
                    await activeDB.cycles.update(cycleActuel.id, {
                        statut,
                        ...(fermeture ? { date_cloture_reelle: fermeture } : {}),
                        ...(cycleReouvert ? { date_cloture_reelle: null, completed_at: null } : {}),
                        synced: 0
                    });
                    await appendActivityEvent(activeDB, {
                        event: 'agent_collecte_cancelled',
                        entity_type: 'collecte',
                        entity_uid: String(collecteActuelle.collecte_uid ?? collecteActuelle.id),
                        payload: {
                            cycle_uid: collecteActuelle.cycle_uid,
                            client_id: collecteActuelle.client_id,
                            before: { montant: collecteActuelle.montant, pointage: collecteActuelle.pointage },
                            reason: result.value,
                            cycle_status_before: cycleActuel.statut,
                            cycle_status_after: statut
                        }
                    });
                    if (fermeture) {
                        await appendActivityEvent(activeDB, {
                            event: 'agent_cycle_closed',
                            entity_type: 'cycle',
                            entity_uid: String(cycleActuel.cycle_uid ?? cycleActuel.id),
                            payload: {
                                reason: autreCycleActif ? 'cycle_superseded' : 'collection_target_reached',
                                closed_at: fermeture
                            }
                        });
                    }
                }
            );

            if (raisonRefusAnnulation) {
                const message = raisonRefusAnnulation === 'invalid_data'
                    ? 'Les journées enregistrées sont incohérentes. Aucune modification n’a été appliquée.'
                    : 'Cette collecte a déjà été annulée ou synchronisée. Actualisez puis réessayez.';
                await Swal.fire(
                    raisonRefusAnnulation === 'invalid_data' ? 'Données incohérentes' : 'Collecte indisponible',
                    message,
                    raisonRefusAnnulation === 'invalid_data' ? 'error' : 'info'
                );
                await chargerDonneesClient();
                return;
            }

            await Swal.fire({
                title: 'Collecte annulée',
                text: cycleReouvert
                    ? 'Le total restant est inférieur à 31 jours : le cycle est de nouveau actif.'
                    : undefined,
                icon: 'success',
                timer: 1400,
                showConfirmButton: false
            });
            await chargerDonneesClient();
        }

        async function ouvrirModifCollecte(id) {
            const activeDB = getAgentDB();
            if (!activeDB) throw new Error('Base locale indisponible.');
            const collecte = await activeDB.collectes.get(id);
            if (!collecte) throw new Error('Collecte introuvable.');
            if (Number(collecte.synced) !== 0 || collecte.cancelled_at) {
                await Swal.fire('Modification impossible', 'Cette collecte est déjà synchronisée ou annulée.', 'info');
                return;
            }

            const cycle = await cyclePourCollecteDansBase(activeDB, collecte);
            if (!cycle) throw new Error('Cycle associé introuvable.');
            const collectesCycle = await collectesDuCycle(activeDB, collecte);
            const joursAutres = collectesCycle
                .filter(item => keyOf(item.id) !== keyOf(id) && !item.cancelled_at)
                .map(item => Number(item.pointage));
            if (joursAutres.some(value => !Number.isSafeInteger(value) || value <= 0)) {
                await Swal.fire(
                    'Données incohérentes',
                    'Les journées déjà pointées doivent être vérifiées avant cette correction.',
                    'error'
                );
                return;
            }

            const joursDejaPointes = joursAutres.reduce((sum, value) => sum + value, 0);
            const maxAutorise = 31 - joursDejaPointes;
            const pointageInitial = Number(collecte.pointage);
            const miseJournaliere = Number(cycle.montant_journalier);
            if (!Number.isSafeInteger(pointageInitial) || pointageInitial < 1 ||
                !Number.isSafeInteger(joursDejaPointes) || maxAutorise < 1 ||
                !Number.isSafeInteger(miseJournaliere) || miseJournaliere <= 0 ||
                !Number.isSafeInteger(pointageInitial * miseJournaliere)) {
                await Swal.fire(
                    'Modification impossible',
                    'Les valeurs de cette collecte ne permettent pas une correction sûre.',
                    'warning'
                );
                return;
            }

            const { value: formValues } = await Swal.fire({
                title: 'Modifier le pointage',
                html: `
                    <div class="p-3 bg-light rounded-4 border mb-3">
                        <span class="text-muted fw-bold d-block mb-2">Nombre de jours (maximum ${maxAutorise})</span>
                        <div class="d-flex justify-content-center align-items-center gap-3 mb-3">
                            <button type="button" id="swal-minus" class="btn btn-light border"
                                aria-label="Retirer une journée" style="width:44px;height:44px;border-radius:12px;">−</button>
                            <output id="swal-nb" class="h2 mb-0 fw-bold" aria-live="polite">${pointageInitial}</output>
                            <button type="button" id="swal-plus" class="btn btn-light border"
                                aria-label="Ajouter une journée" style="width:44px;height:44px;border-radius:12px;">+</button>
                        </div>
                        <div class="h4 text-primary fw-bold mb-0">
                            <span id="swal-total">${formaterMontant(pointageInitial * miseJournaliere)}</span> FCFA
                        </div>
                    </div>
                    <label class="form-label small fw-bold text-muted" for="swal-reason">Motif de la correction</label>
                    <textarea id="swal-reason" class="form-control" maxlength="500"
                        placeholder="Expliquez brièvement la correction"></textarea>`,
                showCancelButton: true,
                confirmButtonText: 'Enregistrer',
                cancelButtonText: 'Annuler',
                confirmButtonColor: '#134e5e',
                didOpen: () => {
                    const nombre = document.getElementById('swal-nb');
                    const total = document.getElementById('swal-total');
                    const moins = document.getElementById('swal-minus');
                    const plus = document.getElementById('swal-plus');
                    const mettreAJourStepper = () => {
                        const valeur = Number(nombre.textContent);
                        total.textContent = formaterMontant(valeur * miseJournaliere);
                        moins.disabled = valeur <= 1;
                        plus.disabled = valeur >= maxAutorise;
                    };
                    moins.addEventListener('click', () => {
                        nombre.textContent = String(Math.max(1, Number(nombre.textContent) - 1));
                        mettreAJourStepper();
                    });
                    plus.addEventListener('click', () => {
                        nombre.textContent = String(Math.min(maxAutorise, Number(nombre.textContent) + 1));
                        mettreAJourStepper();
                    });
                    mettreAJourStepper();
                },
                preConfirm: () => {
                    const reason = document.getElementById('swal-reason').value.trim();
                    const pointage = Number(document.getElementById('swal-nb').textContent);
                    if (!Number.isSafeInteger(pointage) || pointage < 1 || pointage > maxAutorise) {
                        Swal.showValidationMessage('Le nombre de journées dépasse le plafond autorisé.');
                        return false;
                    }
                    if (!Number.isSafeInteger(pointage * miseJournaliere)) {
                        Swal.showValidationMessage('Le montant calculé dépasse la limite autorisée.');
                        return false;
                    }
                    if (!reason) {
                        Swal.showValidationMessage('Le motif de correction est obligatoire.');
                        return false;
                    }
                    return { pointage, reason };
                }
            });

            if (formValues) {
                await enregistrerModif(id, formValues.pointage, cycle, formValues.reason);
            }
        }

        async function enregistrerModif(id, points, cycle, reason) {
            const activeDB = getAgentDB();
            const pointage = Number(points);
            const motif = typeof reason === 'string' ? reason.trim() : '';
            if (!activeDB || !Number.isSafeInteger(pointage) || pointage < 1 || pointage > 31 || !motif) {
                await Swal.fire(
                    'Modification invalide',
                    'Vérifiez le nombre de journées et le motif de correction.',
                    'warning'
                );
                return;
            }

            let modificationRefusee = false;
            let cycleResteCloture = false;
            let cycleReouvert = false;
            await activeDB.transaction(
                'rw',
                activeDB.collectes,
                activeDB.cycles,
                activeDB.activity_events,
                async () => {
                    const collecteActuelle = await activeDB.collectes.get(id);
                    const cycleActuel = await activeDB.cycles.get(Number(cycle.id));
                    if (!collecteActuelle || collecteActuelle.cancelled_at ||
                        Number(collecteActuelle.synced) !== 0 || !cycleActuel) {
                        modificationRefusee = true;
                        return;
                    }

                    const toutesCols = await collectesDuCycle(activeDB, collecteActuelle);
                    const pointagesAutres = toutesCols
                        .filter(item => keyOf(item.id) !== keyOf(id) && !item.cancelled_at)
                        .map(item => Number(item.pointage));
                    const joursAutres = pointagesAutres.reduce((sum, value) => sum + value, 0);
                    if (pointagesAutres.some(value => !Number.isSafeInteger(value) || value <= 0) ||
                        !Number.isSafeInteger(joursAutres) || joursAutres + pointage > 31) {
                        modificationRefusee = true;
                        return;
                    }

                    const mise = Number(cycleActuel.montant_journalier);
                    const montant = pointage * mise;
                    if (!Number.isSafeInteger(mise) || mise <= 0 || !Number.isSafeInteger(montant)) {
                        modificationRefusee = true;
                        return;
                    }

                    const joursCycle = joursAutres + pointage;
                    const cyclesCarnet = await activeDB.cycles
                        .where('carnet_id').equals(Number(cycleActuel.carnet_id))
                        .toArray();
                    const autreCycleActif = cyclesCarnet.some(item =>
                        keyOf(item.id) !== keyOf(cycleActuel.id) && item.statut === 'en_cours'
                    );
                    let nouveauStatut = cycleActuel.statut;
                    if (cycleActuel.statut === 'en_cours') {
                        nouveauStatut = autreCycleActif || joursCycle >= 31 ? 'termine' : 'en_cours';
                    } else if (cycleActuel.statut === 'termine' &&
                        Number(cycleActuel.synced) === 0 && !autreCycleActif && joursCycle < 31) {
                        nouveauStatut = 'en_cours';
                    }
                    cycleResteCloture = nouveauStatut !== 'en_cours';
                    cycleReouvert = cycleActuel.statut === 'termine' && nouveauStatut === 'en_cours';
                    const fermeture = cycleActuel.statut === 'en_cours' && nouveauStatut === 'termine'
                        ? new Date().toISOString()
                        : null;

                    await activeDB.collectes.update(id, {
                        pointage,
                        montant,
                        synced: 0
                    });
                    await activeDB.cycles.update(cycleActuel.id, {
                        statut: nouveauStatut,
                        ...(fermeture ? { date_cloture_reelle: fermeture } : {}),
                        ...(cycleReouvert ? { date_cloture_reelle: null, completed_at: null } : {}),
                        synced: 0
                    });
                    await appendActivityEvent(activeDB, {
                        event: 'agent_collecte_updated',
                        entity_type: 'collecte',
                        entity_uid: String(collecteActuelle.collecte_uid ?? collecteActuelle.id),
                        payload: {
                            before: { montant: collecteActuelle.montant, pointage: collecteActuelle.pointage },
                            after: { montant, pointage },
                            reason: motif,
                            cycle_status_before: cycleActuel.statut,
                            cycle_status_after: nouveauStatut
                        }
                    });
                    if (fermeture) {
                        await appendActivityEvent(activeDB, {
                            event: 'agent_cycle_closed',
                            entity_type: 'cycle',
                            entity_uid: String(cycleActuel.cycle_uid ?? cycleActuel.id),
                            payload: {
                                reason: autreCycleActif ? 'cycle_superseded' : 'collection_target_reached',
                                closed_at: fermeture
                            }
                        });
                    }
                }
            );

            if (modificationRefusee) {
                await Swal.fire(
                    'Modification refusée',
                    'Les données ont changé ou le plafond de 31 journées serait dépassé. Actualisez puis réessayez.',
                    'warning'
                );
                await chargerDonneesClient();
                return;
            }

            await Swal.fire({
                icon: 'success',
                title: 'Pointage mis à jour',
                text: cycleReouvert
                    ? 'Le total est inférieur à 31 journées : le cycle est de nouveau actif.'
                    : cycleResteCloture
                        ? 'Le cycle reste clôturé après cette correction.'
                        : undefined,
                timer: 1400,
                showConfirmButton: false
            });
            await chargerDonneesClient();
        }

        document.getElementById('filter-group').addEventListener('click', event => {
            const button = event.target.closest('[data-filter]');
            if (!button) return;
            filtreActuel = button.dataset.filter;
            mettreAJourFiltres();
            afficherCollectes();
        });

        inputRecherche.addEventListener('input', () => {
            clearTimeout(rechercheTimer);
            mettreAJourBoutonEffacer();
            rechercheTimer = setTimeout(afficherCollectes, 100);
        });

        boutonEffacer.addEventListener('click', () => {
            viderRecherche();
            inputRecherche.focus();
        });

        const modeRecherche = document.getElementById('header-search-mode');
        const modeStandard = document.getElementById('header-default-mode');
        const boutonOuvertureRecherche = document.getElementById('searchOpenButton');
        boutonOuvertureRecherche.addEventListener('click', () => {
            modeStandard.hidden = true;
            modeRecherche.hidden = false;
            boutonOuvertureRecherche.setAttribute('aria-expanded', 'true');
            inputRecherche.focus();
        });
        document.getElementById('searchCloseButton').addEventListener('click', () => {
            viderRecherche();
            modeRecherche.hidden = true;
            modeStandard.hidden = false;
            boutonOuvertureRecherche.setAttribute('aria-expanded', 'false');
            boutonOuvertureRecherche.focus();
        });
        inputRecherche.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                viderRecherche();
                modeRecherche.hidden = true;
                modeStandard.hidden = false;
                boutonOuvertureRecherche.setAttribute('aria-expanded', 'false');
                boutonOuvertureRecherche.focus();
            }
        });

        container.addEventListener('click', async event => {
            const button = event.target.closest('[data-collecte-action], [data-action="retry"]');
            if (!button) return;
            if (button.dataset.action === 'retry') {
                await chargerDonneesClient();
                return;
            }

            const id = Number(button.dataset.collecteId);
            if (!Number.isSafeInteger(id) || id <= 0) {
                await Swal.fire('Collecte indisponible', 'Identifiant de collecte invalide.', 'error');
                return;
            }

            button.disabled = true;
            try {
                if (button.dataset.collecteAction === 'edit') {
                    await ouvrirModifCollecte(id);
                } else if (button.dataset.collecteAction === 'cancel') {
                    await confirmerSuppression(id);
                }
            } catch (error) {
                console.error('Erreur lors de l’action sur la collecte :', error);
                await Swal.fire(
                    'Action impossible',
                    'La collecte n’a pas pu être modifiée. Aucune modification locale n’a été conservée.',
                    'error'
                );
            } finally {
                if (button.isConnected) button.disabled = false;
            }
        });

        chargerDonneesClient();
    </script>
@endsection
