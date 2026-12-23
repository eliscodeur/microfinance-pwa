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
        .collecte-action:focus-visible,
        .client-accordion__toggle:focus-visible {
            outline: 3px solid var(--nana-blue, #134e5e);
            outline-offset: 3px;
            box-shadow: none;
        }

        #header-default-mode[hidden],
        #header-search-mode[hidden] {
            display: none !important;
        }

        .collectes-search {
            display: flex;
            align-items: center;
            gap: .65rem;
            width: 100%;
            padding: 0 .5rem;
        }

        .collectes-search__input {
            min-width: 0;
            height: 44px;
            padding-right: 3rem;
            border: 1px solid #dce5e6;
            border-radius: 12px;
            background: #f8faf9;
            font-size: 1rem;
        }

        .collectes-search__input:focus {
            border-color: var(--nana-blue, #134e5e);
            box-shadow: 0 0 0 .2rem rgba(19, 78, 94, .12);
        }

        .collectes-filter-bar {
            position: sticky;
            z-index: 1020;
            top: 0;
            padding: .75rem 0;
            background: rgba(255, 255, 255, .97);
            border-bottom: 1px solid #e4ebe8;
            box-shadow: 0 3px 12px rgba(27, 55, 47, .05);
        }

        .collectes-filter-group {
            display: flex;
            gap: .45rem;
        }

        .collectes-filter {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 0;
            min-height: 44px;
            flex: 1 1 0;
            padding: .4rem .35rem;
            color: #53645f;
            background: #fff;
            border: 1px solid #dce5e2;
            border-radius: 999px;
            font-size: .82rem;
            font-weight: 650;
            white-space: nowrap;
        }

        .collectes-filter[aria-pressed="true"] {
            color: #fff;
            background: var(--nana-blue, #134e5e);
            border-color: var(--nana-blue, #134e5e);
        }

        .collectes-filter[aria-pressed="true"] i {
            color: var(--nana-green, #78b13f);
        }

        .collectes-page {
            padding-bottom: max(5rem, env(safe-area-inset-bottom));
        }

        .collectes-view-label {
            padding: .25rem .15rem .65rem;
            color: #687872;
            font-size: .82rem;
            font-weight: 650;
        }

        .client-accordion {
            overflow: hidden;
            margin-bottom: .75rem;
            background: #fff;
            border: 1px solid #e2eae7;
            border-radius: 16px;
            box-shadow: 0 3px 12px rgba(27, 55, 47, .045);
        }

        .client-accordion__toggle {
            display: flex;
            align-items: center;
            width: 100%;
            min-height: 70px;
            gap: .75rem;
            padding: .8rem .9rem;
            text-align: left;
            background: #fff;
            border: 0;
        }

        .client-accordion__toggle[aria-expanded="true"] {
            background: #f5f9f7;
            border-bottom: 1px solid #e7eeeb;
        }

        .client-accordion__avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            color: var(--nana-blue, #134e5e);
            background: #eaf1f2;
            border-radius: 13px;
            font-size: .9rem;
            font-weight: 750;
        }

        .client-accordion__main {
            min-width: 0;
            flex: 1;
        }

        .client-accordion__name {
            display: block;
            overflow: hidden;
            color: #293a35;
            font-size: .98rem;
            font-weight: 700;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .client-accordion__summary {
            display: block;
            margin-top: .2rem;
            color: #687872;
            font-size: .8rem;
        }

        .client-accordion__chevron {
            flex: 0 0 auto;
            color: var(--nana-blue, #134e5e);
            transition: transform .18s ease;
        }

        .client-accordion__toggle[aria-expanded="true"] .client-accordion__chevron {
            transform: rotate(180deg);
        }

        .client-accordion__panel {
            padding: .75rem;
            background: #f7faf8;
        }

        .client-accordion__panel[hidden] {
            display: none !important;
        }

        .carnet-group {
            overflow: hidden;
            margin-bottom: .7rem;
            background: #fff;
            border: 1px solid #dfe8e4;
            border-radius: 13px;
        }

        .carnet-group:last-child {
            margin-bottom: 0;
        }

        .carnet-group__header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: .65rem;
            padding: .8rem;
            background: #edf4f1;
            border-bottom: 1px solid #e0e9e5;
        }

        .carnet-group__title {
            color: var(--nana-blue, #134e5e);
            font-size: .9rem;
            font-weight: 750;
        }

        .carnet-group__limit {
            display: block;
            margin-top: .2rem;
            color: #586a63;
            font-size: .77rem;
        }

        .carnet-group__summary {
            flex: 0 0 auto;
            color: #53645f;
            font-size: .76rem;
            text-align: right;
        }

        .cycle-group {
            padding: .65rem .75rem .25rem;
        }

        .cycle-group + .cycle-group {
            border-top: 1px solid #e8eeeb;
        }

        .cycle-group__header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: .35rem .65rem;
            margin-bottom: .4rem;
            color: #53645f;
            font-size: .78rem;
        }

        .cycle-group__status {
            color: #53645f;
            font-weight: 650;
        }

        .cycle-group__contribution {
            color: var(--nana-blue, #134e5e);
            font-weight: 650;
        }

        .collection-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .65rem;
            min-width: 0;
            padding: .65rem 0;
            border-top: 1px solid #edf1ef;
        }

        .collection-row__details {
            min-width: 0;
            flex: 1;
        }

        .collection-row__amount {
            color: #273832;
            font-size: .92rem;
            font-weight: 700;
        }

        .collection-row__meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .25rem .5rem;
            margin-top: .15rem;
            color: #687872;
            font-size: .78rem;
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
            font-size: .74rem;
            font-weight: 650;
        }

        .collection-row__sync--done {
            color: #35631f;
            background: #edf5e7;
        }

        .collection-actions {
            display: flex;
            align-items: center;
            gap: .35rem;
            flex: 0 0 auto;
        }

        .collecte-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            padding: 0;
            background: #fff;
            border: 1px solid #e1e8e5;
            border-radius: 11px;
            font-size: .95rem;
        }

        .collecte-action--edit {
            color: var(--nana-blue, #134e5e);
        }

        .collecte-action--cancel {
            color: #a63b3b;
        }

        .collectes-empty,
        .collectes-loading {
            padding: 2.5rem 1rem;
            text-align: center;
        }

        .collectes-empty__icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 58px;
            height: 58px;
            margin-bottom: .75rem;
            color: var(--nana-blue, #134e5e);
            background: #eaf1f2;
            border-radius: 50%;
            font-size: 1.45rem;
        }

        @media (max-width: 360px) {
            .collectes-filter {
                padding-right: .25rem;
                padding-left: .25rem;
                font-size: .76rem;
            }

            .client-accordion__toggle {
                gap: .55rem;
                padding-right: .7rem;
                padding-left: .7rem;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .client-accordion__chevron {
                transition: none;
            }
        }
    </style>

    <div id="header-default-mode" class="collectes-header">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <button type="button" onclick="toggleSidebar()" class="btn btn-light collectes-header__button"
                aria-label="Ouvrir le menu">
                <i class="bi bi-list fs-4" aria-hidden="true"></i>
            </button>
            <h1 class="collectes-header__title text-truncate">Liste des collectes</h1>
        </div>
        <button type="button" id="btnOuvrirRecherche" class="btn btn-light collectes-header__button"
            aria-label="Rechercher une collecte" aria-expanded="false" aria-controls="header-search-mode">
            <i class="bi bi-search fs-5" aria-hidden="true"></i>
        </button>
    </div>

    <div id="header-search-mode" class="collectes-search" hidden>
        <button type="button" id="btnFermerRecherche" class="btn btn-light collectes-header__button"
            aria-label="Fermer la recherche">
            <i class="bi bi-arrow-left fs-5" aria-hidden="true"></i>
        </button>
        <div class="position-relative flex-grow-1">
            <label for="inputSearchClient" class="visually-hidden">
                Rechercher par client, téléphone ou numéro de carnet
            </label>
            <input type="text" class="form-control collectes-search__input" id="inputSearchClient"
                placeholder="Client, téléphone ou n° de carnet" autocomplete="off" autocapitalize="none"
                spellcheck="false">
            <button type="button" id="btnViderRecherche"
                class="btn position-absolute end-0 top-50 translate-middle-y border-0 text-muted d-none"
                aria-label="Effacer la recherche">
                <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
            </button>
        </div>
    </div>
@endsection

@section('content')
    <div class="collectes-filter-bar">
        <div class="container-fluid px-3">
            <div class="collectes-filter-group" id="filter-group" role="group"
                aria-label="Filtrer par synchronisation">
                <button type="button" data-filter="non_synchro" id="btn-filter-non-synchro"
                    class="collectes-filter" aria-pressed="true">
                    <i class="bi bi-cloud-arrow-up me-1" aria-hidden="true"></i>À envoyer
                </button>
                <button type="button" data-filter="synchro" id="btn-filter-synchro"
                    class="collectes-filter" aria-pressed="false">
                    <i class="bi bi-cloud-check me-1" aria-hidden="true"></i>Envoyées
                </button>
                <button type="button" data-filter="tous" id="btn-filter-tous"
                    class="collectes-filter" aria-pressed="false">
                    Toutes
                </button>
            </div>
        </div>
    </div>

    <main class="container-fluid px-3 py-3 collectes-page">
        <div id="collectes-announcement" class="visually-hidden" aria-live="polite" aria-atomic="true"></div>
        <div id="collectes-master-container" aria-busy="true">
            <div class="collectes-loading" role="status" aria-live="polite">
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
        let allCycles = [];
        let clientsParId = new Map();
        let carnetsParId = new Map();
        let cyclesParId = new Map();
        let cyclesParUid = new Map();
        let clientsOuverts = new Set();
        let rechercheTimer;

        const container = document.getElementById('collectes-master-container');
        const annonce = document.getElementById('collectes-announcement');
        const input = document.getElementById('inputSearchClient');
        const btnVider = document.getElementById('btnViderRecherche');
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

        function normaliser(value) {
            return String(value ?? '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        }

        function chiffresSeulement(value) {
            return String(value ?? '').replace(/\D/g, '');
        }

        function formaterMontant(value) {
            const montant = Number(value);
            return nombreFormatter.format(Number.isFinite(montant) ? montant : 0);
        }

        function datePourTri(collecte) {
            const value = collecte.created_at || collecte.date_saisie;
            if (value == null || value === '') return 0;
            const date = value instanceof Date ? value : new Date(value);
            return Number.isNaN(date.getTime()) ? 0 : date.getTime();
        }

        function formaterDate(collecte) {
            const value = collecte.created_at || collecte.date_saisie;
            if (value == null || value === '') return 'Date indisponible';
            const date = value instanceof Date ? value : new Date(value);
            if (Number.isNaN(date.getTime())) return 'Date indisponible';
            return new Intl.DateTimeFormat('fr-FR', {
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            }).format(date);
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

        function rechercheCorrespondante(collecte, termes) {
            if (termes.length === 0) return true;
            const client = clientsParId.get(keyOf(collecte.client_id));
            const cycle = cyclePourCollecte(collecte);
            const carnet = carnetPourCycle(cycle);
            const texte = normaliser([
                client?.nom,
                client?.prenom,
                client?.telephone,
                carnet?.numero
            ].join(' '));
            const numerique = [
                chiffresSeulement(client?.telephone),
                chiffresSeulement(carnet?.numero)
            ];
            return termes.every(terme => {
                if (texte.includes(terme)) return true;
                const chiffres = chiffresSeulement(terme);
                return chiffres.length > 0 && numerique.some(value => value.includes(chiffres));
            });
        }

        function collectesPourAffichage() {
            const termes = normaliser(input.value).split(/\s+/).filter(Boolean);
            let collectes = toutesLesCollectes.filter(collecte =>
                rechercheCorrespondante(collecte, termes)
            );
            if (filtreActuel === 'non_synchro') {
                collectes = collectes.filter(collecte => Number(collecte.synced) === 0);
            } else if (filtreActuel === 'synchro') {
                collectes = collectes.filter(collecte => Number(collecte.synced) === 1);
            }
            return collectes;
        }

        function mettreAJourFiltres() {
            document.querySelectorAll('[data-filter]').forEach(button => {
                button.setAttribute('aria-pressed', String(button.dataset.filter === filtreActuel));
            });
        }

        function afficherVide() {
            const query = input.value.trim();
            let title = 'Aucune collecte';
            let message = 'Aucun pointage ne correspond à cette sélection.';
            let icon = 'bi-inbox';

            if (query) {
                title = 'Aucun résultat';
                message = `Aucune collecte ne correspond à « ${escapeHtml(query)} » avec le filtre sélectionné.`;
                icon = 'bi-search';
            } else if (filtreActuel === 'non_synchro') {
                if (toutesLesCollectes.length === 0) {
                    title = 'Aucune collecte enregistrée';
                    message = 'Les collectes enregistrées sur cet appareil apparaîtront ici.';
                } else {
                    title = 'Tout est synchronisé';
                    message = 'Aucune collecte ne reste à envoyer depuis cet appareil.';
                    icon = 'bi-cloud-check';
                }
            } else if (filtreActuel === 'synchro') {
                title = 'Aucune collecte envoyée';
                message = 'Les collectes synchronisées apparaîtront ici.';
                icon = 'bi-cloud-arrow-up';
            }

            annonce.textContent = 'Aucune collecte affichée.';
            container.innerHTML = `
                <section class="collectes-empty" role="status">
                    <div class="collectes-empty__icon" aria-hidden="true"><i class="bi ${icon}"></i></div>
                    <h2 class="h6 fw-bold text-dark mb-1">${title}</h2>
                    <p class="text-muted small mb-0">${message}</p>
                </section>`;
        }

        function afficherCollectes() {
            const collectes = collectesPourAffichage();
            if (collectes.length === 0) {
                afficherVide();
                container.setAttribute('aria-busy', 'false');
                return;
            }

            const clientsGroupes = new Map();
            collectes.forEach(collecte => {
                const clientKey = keyOf(collecte.client_id);
                if (!clientsGroupes.has(clientKey)) clientsGroupes.set(clientKey, []);
                clientsGroupes.get(clientKey).push(collecte);
            });

            const groupesTries = [...clientsGroupes.entries()].sort((a, b) => {
                const clientA = clientsParId.get(a[0]);
                const clientB = clientsParId.get(b[0]);
                const nomA = `${clientA?.nom ?? ''} ${clientA?.prenom ?? ''}`.trim();
                const nomB = `${clientB?.nom ?? ''} ${clientB?.prenom ?? ''}`.trim();
                return nomA.localeCompare(nomB, 'fr', { sensitivity: 'base' });
            });

            let html = `<div class="collectes-view-label">${escapeHtml(input.value.trim() || (
                filtreActuel === 'non_synchro' ? 'Collectes à envoyer' :
                filtreActuel === 'synchro' ? 'Collectes envoyées' : 'Toutes les collectes'
            ))}</div>`;

            groupesTries.forEach(([clientKey, collectesClient], clientIndex) => {
                const client = clientsParId.get(clientKey);
                const nomClient = client
                    ? `${client.nom ?? ''} ${client.prenom ?? ''}`.trim() || 'Client sans nom'
                    : 'Client introuvable';
                const initiale = Array.from(nomClient.trim())[0]?.toLocaleUpperCase('fr-FR') ?? '?';
                const carnetGroupes = new Map();
                collectesClient.forEach(collecte => {
                    const cycle = cyclePourCollecte(collecte);
                    const carnet = carnetPourCycle(cycle);
                    const carnetKey = carnet
                        ? `carnet:${keyOf(carnet.id)}`
                        : cycle?.carnet_id != null
                            ? `carnet:${keyOf(cycle.carnet_id)}`
                            : `inconnu:${keyOf(collecte.id)}`;
                    if (!carnetGroupes.has(carnetKey)) {
                        carnetGroupes.set(carnetKey, {
                            carnet,
                            collectes: []
                        });
                    }
                    carnetGroupes.get(carnetKey).collectes.push(collecte);
                });

                const carnetCount = carnetGroupes.size;
                const totalClient = collectesClient.reduce(
                    (total, collecte) => total + (Number.isFinite(Number(collecte.montant)) ? Number(collecte.montant) : 0),
                    0
                );
                const panelId = `client-collectes-panel-${clientIndex}`;
                const clientEstOuvert = clientsOuverts.has(clientKey);

                html += `
                    <section class="client-accordion">
                        <button type="button" class="client-accordion__toggle"
                            data-client-toggle="${escapeHtml(clientKey)}"
                            aria-expanded="${clientEstOuvert}" aria-controls="${panelId}">
                            <span class="client-accordion__avatar" aria-hidden="true">${escapeHtml(initiale)}</span>
                            <span class="client-accordion__main">
                                <span class="client-accordion__name">${escapeHtml(nomClient)}</span>
                                <span class="client-accordion__summary">
                                    ${collectesClient.length} collecte${collectesClient.length === 1 ? '' : 's'}
                                    · ${carnetCount} carnet${carnetCount === 1 ? '' : 's'}
                                    · ${formaterMontant(totalClient)} FCFA
                                </span>
                            </span>
                            <i class="bi bi-chevron-down client-accordion__chevron" aria-hidden="true"></i>
                        </button>
                        <div class="client-accordion__panel" id="${panelId}" ${clientEstOuvert ? '' : 'hidden'}>`;

                for (const { carnet, collectes: collectesCarnet } of carnetGroupes.values()) {
                    const carnetId = carnet?.id ?? cyclePourCollecte(collectesCarnet[0])?.carnet_id;
                    const cyclesCarnet = allCycles.filter(cycle =>
                        carnetId != null && keyOf(cycle.carnet_id) === keyOf(carnetId)
                    );
                    const limiteBrute = carnet?.category_tontine?.nombre_cycles ??
                        carnet?.nombre_cycles ??
                        null;
                    const limite = Number(limiteBrute);
                    const cyclesUtilises = cyclesCarnet.filter(cycle =>
                        cycle.statut === 'en_cours' || cycle.statut === 'termine'
                    ).length;
                    const limiteLabel = limiteBrute != null && limiteBrute !== '' &&
                        Number.isSafeInteger(limite) && limite > 0
                        ? `Cycles : ${cyclesUtilises} / ${limite}`
                        : 'Limite non renseignée';
                    const totalCarnet = collectesCarnet.reduce(
                        (total, collecte) => total + (Number.isFinite(Number(collecte.montant)) ? Number(collecte.montant) : 0),
                        0
                    );
                    const cyclesGroupes = new Map();

                    collectesCarnet.forEach(collecte => {
                        const cycle = cyclePourCollecte(collecte);
                        const cycleKey = cycle?.cycle_uid != null
                            ? `uid:${String(cycle.cycle_uid)}`
                            : cycle?.id != null
                                ? `id:${keyOf(cycle.id)}`
                                : collecte.cycle_uid != null
                                    ? `uid:${String(collecte.cycle_uid)}`
                                    : collecte.cycle_id != null
                                        ? `id:${keyOf(collecte.cycle_id)}`
                                        : `collecte:${keyOf(collecte.id)}`;
                        if (!cyclesGroupes.has(cycleKey)) cyclesGroupes.set(cycleKey, []);
                        cyclesGroupes.get(cycleKey).push(collecte);
                    });

                    html += `
                        <section class="carnet-group">
                            <header class="carnet-group__header">
                                <div class="min-w-0">
                                    <div class="carnet-group__title">
                                        <i class="bi bi-journal-bookmark-fill me-1" aria-hidden="true"></i>
                                        Carnet n° ${escapeHtml(carnet?.numero ?? 'indisponible')}
                                    </div>
                                    <span class="carnet-group__limit">
                                        ${escapeHtml(carnet?.nom_categorie ?? '')}
                                        ${carnet?.nom_categorie ? ' · ' : ''}
                                        ${escapeHtml(limiteLabel)}
                                    </span>
                                </div>
                                <div class="carnet-group__summary">
                                    ${collectesCarnet.length} collecte${collectesCarnet.length === 1 ? '' : 's'}<br>
                                    <strong>${formaterMontant(totalCarnet)} FCFA</strong>
                                </div>
                            </header>`;

                    for (const collectesCycle of cyclesGroupes.values()) {
                        collectesCycle.sort((a, b) => new Date(b.created_at || b.date_saisie || 0) -
                            new Date(a.created_at || a.date_saisie || 0));
                        const cycleData = cyclePourCollecte(collectesCycle[0]);
                        const totalCycle = collectesCycle.reduce(
                            (total, collecte) => total + (Number.isFinite(Number(collecte.montant)) ? Number(collecte.montant) : 0),
                            0
                        );
                        const cycleStatus = cycleData?.statut === 'en_cours'
                            ? 'Cycle en cours'
                            : cycleData?.statut === 'termine'
                                ? Number(cycleData.synced) === 0
                                    ? 'Clôturé · à synchroniser'
                                    : 'Cycle clôturé'
                                : cycleData?.statut === 'annule'
                                    ? 'Cycle annulé'
                                    : 'Cycle indisponible';
                        const mise = Number(cycleData?.montant_journalier);
                        const miseLabel = Number.isFinite(mise) && mise > 0
                            ? `${formaterMontant(mise)} FCFA / jour`
                            : 'Mise indisponible';
                        const periode = [
                            cycleData?.date_debut ? `Début : ${formaterDateValue(cycleData.date_debut)}` : '',
                            cycleData?.date_fin_prevue ? `Fin prévue : ${formaterDateValue(cycleData.date_fin_prevue)}` : ''
                        ].filter(Boolean).join(' · ');

                        html += `
                            <section class="cycle-group">
                                <div class="cycle-group__header">
                                    <span class="cycle-group__status">${escapeHtml(cycleStatus)}</span>
                                    <span class="cycle-group__contribution">${escapeHtml(miseLabel)}</span>
                                    ${periode ? `<span>${escapeHtml(periode)}</span>` : ''}
                                    <span>Total des collectes visibles : ${formaterMontant(totalCycle)} FCFA</span>
                                </div>`;

                        collectesCycle.forEach(collecte => {
                            const date = formaterDate(collecte);
                            const pointage = Number(collecte.pointage);
                            const joursLabel = Number.isSafeInteger(pointage) && pointage > 0
                                ? `${pointage} jour${pointage === 1 ? '' : 's'}`
                                : 'Journées indisponibles';
                            const id = Number(collecte.id);
                            const idValide = Number.isSafeInteger(id) && id > 0;
                            const nonSynchronisee = Number(collecte.synced) === 0;
                            const statusLabel = nonSynchronisee
                                ? '<span class="collection-row__sync"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>À envoyer</span>'
                                : Number(collecte.synced) === 1
                                    ? '<span class="collection-row__sync collection-row__sync--done"><i class="bi bi-cloud-check" aria-hidden="true"></i>Envoyée</span>'
                                    : '<span class="collection-row__sync">État inconnu</span>';
                            const actions = nonSynchronisee && idValide
                                ? `
                                    <div class="collection-actions">
                                        <button type="button" class="collecte-action collecte-action--edit"
                                            onclick="ouvrirModifCollecte(${id})"
                                            aria-label="Modifier la collecte du ${escapeHtml(date)}">
                                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="collecte-action collecte-action--cancel"
                                            onclick="confirmerSuppression(${id})"
                                            aria-label="Annuler la collecte du ${escapeHtml(date)}">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                        </button>
                                    </div>`
                                : Number(collecte.synced) === 1
                                    ? '<span class="collection-actions"><i class="bi bi-cloud-check-fill text-success fs-5" aria-label="Collecte synchronisée"></i></span>'
                                    : '<span class="collection-actions"></span>';

                            html += `
                                <div class="collection-row">
                                    <div class="collection-row__details">
                                        <div class="collection-row__amount">${formaterMontant(collecte.montant)} FCFA</div>
                                        <div class="collection-row__meta">
                                            <span>${escapeHtml(date)}</span>
                                            <span class="collection-row__days">${escapeHtml(joursLabel)}</span>
                                            ${statusLabel}
                                        </div>
                                    </div>
                                    ${actions}
                                </div>`;
                        });
                        html += `</section>`;
                    }
                    html += `</section>`;
                }

                html += `</div></section>`;
            });

            container.innerHTML = html;
            container.setAttribute('aria-busy', 'false');
            annonce.textContent = `${collectes.length} collecte${collectes.length === 1 ? '' : 's'} affichée${collectes.length === 1 ? '' : 's'} dans ${groupesTries.length} client${groupesTries.length === 1 ? '' : 's'}.`;
        }

        // --- Chargement en cache et affichage ---
        async function chargerDonneesClient() {
            const containerActuel = document.getElementById('collectes-master-container');
            containerActuel.setAttribute('aria-busy', 'true');
            containerActuel.innerHTML = `
                <div class="collectes-loading" role="status">
                    <div class="spinner-border spinner-border-sm text-primary" aria-hidden="true"></div>
                    <p class="text-muted small mt-2 mb-0">Chargement des collectes...</p>
                </div>`;

            try {
                const activeDB = getAgentDB();
                if (!activeDB) throw new Error('Base locale indisponible.');
                if (!activeDB.isOpen()) await activeDB.open();

                const [collectes, clients, cycles, carnets] = await Promise.all([
                    activeDB.collectes.toArray(),
                    activeDB.clients.orderBy('nom').toArray(),
                    activeDB.cycles.toArray(),
                    activeDB.carnets.toArray()
                ]);
                toutesLesCollectes = collectes.filter(collecte => !collecte.cancelled_at);
                allCycles = cycles;
                clientsParId = new Map(clients.map(client => [keyOf(client.id), client]));
                carnetsParId = new Map(carnets.map(carnet => [keyOf(carnet.id), carnet]));
                cyclesParId = new Map(cycles.map(cycle => [keyOf(cycle.id), cycle]));
                cyclesParUid = new Map(cycles
                    .filter(cycle => cycle.cycle_uid != null)
                    .map(cycle => [String(cycle.cycle_uid), cycle]));

                mettreAJourFiltres();
                afficherCollectes();
            } catch (error) {
                console.error('Erreur lors du chargement des collectes locales :', error);
                containerActuel.innerHTML = `
                    <div class="alert alert-danger" role="alert">
                        <strong>Chargement impossible</strong>
                        <p class="small mt-1 mb-2">Les collectes locales n’ont pas pu être lues. Vérifiez le stockage de cet appareil puis réessayez.</p>
                        <button type="button" class="btn btn-outline-danger" onclick="chargerDonneesClient()">
                            Réessayer
                        </button>
                    </div>`;
                containerActuel.setAttribute('aria-busy', 'false');
            }
        }

        window.chargerDonneesClient = chargerDonneesClient;
        window.confirmerSuppression = async id => {
            try {
                await confirmerSuppression(id);
            } catch (error) {
                console.error('Erreur lors de l’annulation de la collecte:', error);
                await Swal.fire('Erreur', 'La collecte n’a pas pu être annulée. Aucune modification locale n’a été conservée.', 'error');
            }
        };
        window.ouvrirModifCollecte = async id => {
            try {
                await ouvrirModifCollecte(id);
            } catch (error) {
                console.error('Erreur lors de la modification de la collecte:', error);
                await Swal.fire('Erreur', 'La collecte n’a pas pu être modifiée. Aucune modification locale n’a été conservée.', 'error');
            }
        };

        async function cyclePourCollecteDansBase(database, collecte) {
            const byUid = collecte.cycle_uid != null
                ? await database.cycles.where('cycle_uid').equals(String(collecte.cycle_uid)).first()
                : null;
            if (byUid) return byUid;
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
                const keys = [String(cycleId)];
                if (Number.isSafeInteger(numericId) && numericId > 0) keys.push(numericId);
                requetes.push(database.collectes.where('cycle_id').anyOf(keys).toArray());
            }

            const uniques = new Map();
            (await Promise.all(requetes)).flat().forEach(item => {
                const key = item.id != null ? `id:${keyOf(item.id)}` : `uid:${String(item.collecte_uid)}`;
                uniques.set(key, item);
            });
            return [...uniques.values()];
        }

        function formaterDateValue(value) {
            if (value == null || value === '') return '';
            const date = value instanceof Date ? value : new Date(value);
            if (Number.isNaN(date.getTime())) return '';
            return new Intl.DateTimeFormat('fr-FR', {
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            }).format(date);
        }

        // --- Actions et filtres ---
        function setFiltre(nouveauFiltre) {
            if (!['non_synchro', 'synchro', 'tous'].includes(nouveauFiltre)) return;
            filtreActuel = nouveauFiltre;
            clientsOuverts.clear();
            document.querySelectorAll('[data-filter]').forEach(button => {
                button.setAttribute('aria-pressed', String(button.dataset.filter === filtreActuel));
            });
            afficherCollectes();
        }
        window.setFiltre = setFiltre;

        function gererAffichageCroix() {
            btnVider.classList.toggle('d-none', input.value.trim().length === 0);
        }

        function viderRecherche() {
            input.value = '';
            gererAffichageCroix();
            afficherCollectes();
        }
        window.viderRecherche = viderRecherche;

        document.getElementById('filter-group').addEventListener('click', event => {
            const button = event.target.closest('[data-filter]');
            if (button) setFiltre(button.dataset.filter);
        });

        input.addEventListener('input', () => {
            clearTimeout(rechercheTimer);
            gererAffichageCroix();
            rechercheTimer = setTimeout(() => {
                clientsOuverts.clear();
                afficherCollectes();
            }, 120);
        });
        btnVider.addEventListener('click', () => {
            viderRecherche();
            input.focus();
        });

        const headerNormal = document.getElementById('header-default-mode');
        const headerRecherche = document.getElementById('header-search-mode');
        const btnOuvrirRecherche = document.getElementById('btnOuvrirRecherche');
        btnOuvrirRecherche.addEventListener('click', () => {
            headerNormal.hidden = true;
            headerRecherche.hidden = false;
            btnOuvrirRecherche.setAttribute('aria-expanded', 'true');
            input.focus();
        });
        document.getElementById('btnFermerRecherche').addEventListener('click', () => {
            viderRecherche();
            headerRecherche.hidden = true;
            headerNormal.hidden = false;
            btnOuvrirRecherche.setAttribute('aria-expanded', 'false');
            btnOuvrirRecherche.focus();
        });
        input.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                viderRecherche();
                headerRecherche.hidden = true;
                headerNormal.hidden = false;
                btnOuvrirRecherche.setAttribute('aria-expanded', 'false');
                btnOuvrirRecherche.focus();
            }
        });

        container.addEventListener('click', event => {
            const button = event.target.closest('[data-client-toggle]');
            if (!button) return;
            const clientKey = button.dataset.clientToggle;
            const panel = document.getElementById(button.getAttribute('aria-controls'));
            if (!panel) return;
            const ouvrir = button.getAttribute('aria-expanded') !== 'true';
            button.setAttribute('aria-expanded', String(ouvrir));
            panel.hidden = !ouvrir;
            if (ouvrir) clientsOuverts.add(clientKey);
            else clientsOuverts.delete(clientKey);
        });

        // --- Actions avec SweetAlert2 ---

        // SUPPRESSION
        async function confirmerSuppression(id) {
            const result = await Swal.fire({
                title: 'Annuler cette collecte ?',
                input: 'textarea',
                inputLabel: 'Motif de l’annulation',
                inputPlaceholder: 'Expliquez brièvement la raison',
                inputAttributes: { maxlength: 500 },
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Oui, annuler',
                cancelButtonText: 'Retour',
                reverseButtons: true,
                preConfirm: (reason) => {
                    if (!reason || !reason.trim()) {
                        Swal.showValidationMessage('Le motif est obligatoire.');
                        return false;
                    }
                    return reason.trim();
                }
            });

            if (result.isConfirmed && result.value) {
                const activeDB = getAgentDB();
                const col = await activeDB.collectes.get(id);
                if (!col) throw new Error('Collecte introuvable.');
                const cycle = await cyclePourCollecteDansBase(activeDB, col);
                if (!cycle) throw new Error('Cycle associé introuvable.');
                let raisonRefusAnnulation = null;
                await activeDB.transaction('rw', activeDB.collectes, activeDB.cycles, activeDB.activity_events, async () => {
                    const collecteActuelle = await activeDB.collectes.get(id);
                    const cycleActuel = await activeDB.cycles.get(cycle.id);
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
                        !Number.isSafeInteger(joursRestants)) {
                        raisonRefusAnnulation = 'invalid_data';
                        return;
                    }

                    const cyclesCarnet = await activeDB.cycles
                        .where('carnet_id').equals(Number(cycleActuel.carnet_id))
                        .toArray();
                    const autreCycleActif = cyclesCarnet.some(item =>
                        item.id !== cycleActuel.id && item.statut === 'en_cours'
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
                    const reouverture = cycleActuel.statut === 'termine' && statut === 'en_cours';
                    await activeDB.collectes.update(id, {
                        cancelled_at: new Date().toISOString(),
                        cancellation_reason: result.value,
                        synced: 0
                    });
                    await activeDB.cycles.update(cycle.id, {
                        statut,
                        ...(fermeture ? { date_cloture_reelle: fermeture } : {}),
                        ...(reouverture ? { date_cloture_reelle: null, completed_at: null } : {}),
                        synced: 0
                    });
                    await appendActivityEvent(activeDB, {
                        event: 'agent_collecte_cancelled',
                        entity_type: 'collecte',
                        entity_uid: collecteActuelle.collecte_uid,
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
                });
                if (raisonRefusAnnulation) {
                    const message = raisonRefusAnnulation === 'invalid_data'
                        ? 'Les journées enregistrées sont incohérentes. Aucune modification n’a été appliquée.'
                        : 'Cette collecte a déjà été annulée ou synchronisée. Actualisez la page.';
                    await Swal.fire('Collecte indisponible', message, raisonRefusAnnulation === 'invalid_data' ? 'error' : 'info');
                    await chargerDonneesClient();
                    return;
                }
                Swal.fire({
                    title: 'Collecte annulée',
                    icon: 'success',
                    timer: 1000,
                    showConfirmButton: false
                });
                await chargerDonneesClient();
            }
        }


        async function ouvrirModifCollecte(id) {
            const activeDB = getAgentDB();
            const col = await activeDB.collectes.get(id);
            if (!col) throw new Error('Collecte introuvable.');
            if (Number(col.synced) !== 0 || col.cancelled_at) {
                await Swal.fire('Modification impossible', 'Cette collecte est déjà synchronisée ou annulée.', 'info');
                return;
            }
            const cycle = await cyclePourCollecteDansBase(activeDB, col);
            if (!cycle) throw new Error('Cycle associé introuvable.');

            const toutesLesColsDuCycle = await collectesDuCycle(activeDB, col);
            const joursDesAutresCollectes = toutesLesColsDuCycle
                .filter(c => c.id !== id && !c.cancelled_at)
                .map(c => Number(c.pointage));
            if (joursDesAutresCollectes.some(value => !Number.isSafeInteger(value) || value <= 0)) {
                await Swal.fire('Données incohérentes', 'Les journées déjà pointées doivent être vérifiées avant cette correction.', 'error');
                return;
            }
            const joursDejaPointes = joursDesAutresCollectes.reduce((sum, value) => sum + value, 0);

            const maxAutorise = 31 - joursDejaPointes;
            const ptsTemp = Number(col.pointage);
            const miseJournaliere = Number(cycle.montant_journalier);
            if (!Number.isSafeInteger(ptsTemp) || ptsTemp < 1 || maxAutorise < 1 ||
                !Number.isSafeInteger(miseJournaliere) || miseJournaliere <= 0 ||
                !Number.isSafeInteger(ptsTemp * miseJournaliere)) {
                await Swal.fire('Modification impossible', 'Les valeurs de cette collecte ne permettent pas une correction sûre.', 'warning');
                return;
            }

            const {
                value: formValues
            } = await Swal.fire({
                title: 'Modifier le pointage',
                html: `
                <div class="p-3 bg-light rounded-4 border mb-3">
                    <small class="text-muted fw-bold d-block mb-2">NOMBRE DE JOURS (Max: ${maxAutorise})</small>
                    <div class="d-flex justify-content-center align-items-center mb-3">
                        <button type="button" class="btn btn-white shadow-sm border" aria-label="Retirer une journée" onclick="document.getElementById('swal-nb').innerText = Math.max(1, parseInt(document.getElementById('swal-nb').innerText) - 1); updateSwalTotal(${miseJournaliere})" style="width:45px;height:45px;border-radius:12px;">−</button>
                        <h2 class="mx-4 mb-0 fw-bold" id="swal-nb" aria-live="polite">${ptsTemp}</h2>
                        <button type="button" class="btn btn-white shadow-sm border" aria-label="Ajouter une journée" onclick="let n = parseInt(document.getElementById('swal-nb').innerText); if(n < ${maxAutorise}) { document.getElementById('swal-nb').innerText = n + 1; updateSwalTotal(${miseJournaliere}); }" style="width:45px;height:45px;border-radius:12px;">+</button>
                    </div>
                    <h3 class="text-primary fw-bold"><span id="swal-total">${new Intl.NumberFormat('fr-FR').format(ptsTemp * miseJournaliere)}</span> FCFA</h3>
                </div>
                <label class="form-label small fw-bold text-muted" for="swal-reason">Motif de la correction</label>
                <textarea id="swal-reason" class="form-control" maxlength="500" placeholder="Expliquez brièvement la correction"></textarea>
            `,
                showCancelButton: true,
                confirmButtonText: 'Enregistrer',
                cancelButtonText: 'Annuler',
                confirmButtonColor: '#134e5e',
                preConfirm: () => {
                    const reason = document.getElementById('swal-reason').value.trim();
                    const pointage = Number(document.getElementById('swal-nb').innerText);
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
                    return {
                        pointage,
                        reason
                    };
                }
            });

            if (formValues) {
                await enregistrerModif(id, formValues.pointage, cycle, formValues.reason);
            }
        }

        // Fonction globale pour mettre à jour le montant dans l'alerte
        window.updateSwalTotal = (mise) => {
            const nb = Number(document.getElementById('swal-nb')?.innerText);
            const total = document.getElementById('swal-total');
            const montant = nb * Number(mise);
            if (total && Number.isSafeInteger(nb) && Number.isSafeInteger(Number(mise)) &&
                Number.isSafeInteger(montant)) {
                total.textContent = new Intl.NumberFormat('fr-FR').format(montant);
            }
        };

        async function enregistrerModif(id, pts, cycle, reason) {
            const activeDB = getAgentDB();
            const pointage = Number(pts);
            if (!Number.isSafeInteger(pointage) || pointage < 1 || pointage > 31 ||
                typeof reason !== 'string' || !reason.trim()) {
                await Swal.fire('Modification invalide', 'Vérifiez le nombre de journées et le motif de correction.', 'warning');
                return;
            }

            let modificationRefusee = false;
            let cycleResteCloture = false;
            let cycleReouvert = false;
            await activeDB.transaction('rw', activeDB.collectes, activeDB.cycles, activeDB.activity_events, async () => {
                const collecteActuelle = await activeDB.collectes.get(id);
                const cycleActuel = await activeDB.cycles.get(Number(cycle.id));
                if (!collecteActuelle || collecteActuelle.cancelled_at ||
                    Number(collecteActuelle.synced) !== 0 || !cycleActuel) {
                    modificationRefusee = true;
                    return;
                }

                const toutesCols = await collectesDuCycle(activeDB, collecteActuelle);
                const pointagesAutresCollectes = toutesCols
                    .filter(item => item.id !== id && !item.cancelled_at)
                    .map(item => Number(item.pointage));
                const joursAutresCollectes = pointagesAutresCollectes
                    .reduce((sum, value) => sum + value, 0);
                if (pointagesAutresCollectes.some(value => !Number.isSafeInteger(value) || value <= 0) ||
                    !Number.isSafeInteger(joursAutresCollectes) || joursAutresCollectes + pointage > 31) {
                    modificationRefusee = true;
                    return;
                }

                const mise = Number(cycleActuel.montant_journalier);
                const montant = pointage * mise;
                if (!Number.isSafeInteger(mise) || mise <= 0 || !Number.isSafeInteger(montant)) {
                    modificationRefusee = true;
                    return;
                }

                const joursCycle = joursAutresCollectes + pointage;
                const cyclesCarnet = await activeDB.cycles
                    .where('carnet_id').equals(Number(cycleActuel.carnet_id))
                    .toArray();
                const autreCycleActif = cyclesCarnet.some(item =>
                    item.id !== cycleActuel.id && item.statut === 'en_cours'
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
                    entity_uid: collecteActuelle.collecte_uid,
                    payload: {
                        before: { montant: collecteActuelle.montant, pointage: collecteActuelle.pointage },
                        after: { montant, pointage },
                        reason,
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
            });

            if (modificationRefusee) {
                await Swal.fire('Modification refusée', 'Les données ont changé ou le plafond de 31 journées serait dépassé. Actualisez puis réessayez.', 'warning');
                await chargerDonneesClient();
                return;
            }

            Swal.fire({
                icon: 'success',
                title: 'Pointage mis à jour',
                text: cycleReouvert
                    ? 'Le total est inférieur à 31 journées : le cycle est de nouveau actif.'
                    : cycleResteCloture
                    ? 'Le cycle reste clôturé après cette correction.'
                    : undefined,
                timer: 1000,
                showConfirmButton: false
            });
            await chargerDonneesClient();
        }

        gererAffichageCroix();
        chargerDonneesClient();
    </script>
@endsection
