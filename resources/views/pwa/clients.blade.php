@extends('pwa.layouts.app')

@section('header')
    <style>
        body {
            background: var(--nana-bg, #f4f7f6);
        }

        .clients-header__main,
        .clients-header__search {
            display: flex;
            align-items: center;
            width: 100%;
            gap: .75rem;
        }

        #header-normal-state[hidden],
        #header-search-state[hidden] {
            display: none !important;
        }

        .clients-header__button {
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

        .clients-header__button:hover {
            color: var(--nana-blue, #134e5e);
            background: rgba(19, 78, 94, .08);
        }

        .clients-header__button:focus-visible,
        .clients-search__input:focus-visible,
        .client-card:focus-visible,
        .clients-empty__action:focus-visible,
        .clients-error__retry:focus-visible {
            outline: 3px solid var(--nana-green, #78b13f);
            outline-offset: 3px;
            box-shadow: none;
        }

        .clients-header__title {
            min-width: 0;
            flex: 1;
            margin: 0;
            color: var(--nana-blue, #134e5e);
            font-size: 1.08rem;
            font-weight: 750;
        }

        .clients-header__count {
            margin-left: .35rem;
            color: var(--nana-blue, #134e5e);
            background: #eef3f6;
            border: 1px solid #dfe8eb;
            font-size: .78rem;
            vertical-align: middle;
        }

        .clients-search__input {
            min-width: 0;
            height: 44px;
            border: 1px solid #dce5e6;
            border-radius: 12px;
            background: #f8faf9;
            font-size: 1rem;
        }

        .clients-search__input:focus {
            border-color: var(--nana-blue, #134e5e);
            box-shadow: 0 0 0 .2rem rgba(19, 78, 94, .12);
        }

        .clients-page {
            max-width: 820px;
            padding-bottom: max(5rem, env(safe-area-inset-bottom));
        }

        .clients-page__intro {
            color: #64736f;
            font-size: .88rem;
        }

        .client-list {
            display: grid;
            gap: .7rem;
        }

        .client-card {
            display: flex;
            align-items: center;
            gap: .85rem;
            min-width: 0;
            padding: .9rem;
            color: inherit;
            text-decoration: none;
            background: #fff;
            border: 1px solid #e4ebe8;
            border-left: 4px solid transparent;
            border-radius: 16px;
            box-shadow: 0 3px 12px rgba(27, 55, 47, .045);
            transition: background-color .15s ease, box-shadow .15s ease, transform .15s ease;
        }

        .client-card:hover {
            color: inherit;
            background: #fbfdfc;
            box-shadow: 0 6px 16px rgba(27, 55, 47, .09);
        }

        .client-card:active {
            transform: scale(.99);
        }

        .client-card--active {
            border-left-color: var(--nana-green, #78b13f);
        }

        .client-card--sync {
            border-left-color: #d29a21;
        }

        .client-avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            color: var(--nana-blue, #134e5e);
            background: #eaf1f2;
            border-radius: 14px;
            font-size: 1rem;
            font-weight: 750;
        }

        .client-card--active .client-avatar {
            color: #4f7b2c;
            background: rgba(120, 177, 63, .16);
        }

        .client-card--sync .client-avatar {
            color: #805400;
            background: #fff3d6;
        }

        .client-card__content {
            min-width: 0;
            flex: 1;
        }

        .client-card__title-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: .65rem;
        }

        .client-card__name {
            display: -webkit-box;
            min-width: 0;
            margin: 0;
            overflow: hidden;
            color: #24332f;
            font-size: .98rem;
            font-weight: 700;
            line-height: 1.35;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
        }

        .client-card__carnet-count {
            flex: 0 0 auto;
            color: #53645f;
            background: #f1f4f3;
            border: 1px solid #e3e9e7;
            border-radius: 999px;
            font-size: .73rem;
            font-weight: 600;
            padding: .3rem .55rem;
        }

        .client-card__meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .45rem .8rem;
            margin-top: .5rem;
        }

        .client-card__phone {
            display: inline-flex;
            align-items: center;
            min-width: 0;
            max-width: 100%;
            overflow: hidden;
            color: #64736f;
            font-size: .84rem;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .client-status {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            border-radius: 999px;
            font-size: .77rem;
            font-weight: 650;
            padding: .28rem .55rem;
        }

        .client-status--active {
            color: #35631f;
            background: #edf5e7;
        }

        .client-status--sync {
            color: #805400;
            background: #fff3d6;
        }

        .client-status--idle {
            color: #586760;
            background: #f1f4f3;
        }

        .client-card__chevron {
            flex: 0 0 auto;
            color: #84928d;
            font-size: .95rem;
        }

        .clients-empty,
        .clients-loading {
            padding: 2.5rem 1rem;
            text-align: center;
        }

        .clients-empty__icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 60px;
            height: 60px;
            margin-bottom: .85rem;
            color: var(--nana-blue, #134e5e);
            background: #eaf1f2;
            border-radius: 50%;
            font-size: 1.5rem;
        }

        .clients-empty__action {
            min-height: 42px;
            margin-top: .85rem;
            color: var(--nana-blue, #134e5e);
            border-color: var(--nana-blue, #134e5e);
            border-radius: 11px;
            font-weight: 650;
        }

        .clients-error {
            border-radius: 14px;
        }

        .clients-error__retry {
            min-height: 42px;
            border-radius: 10px;
            font-weight: 650;
        }

        @media (prefers-reduced-motion: reduce) {
            .client-card {
                transition: none;
            }
        }
    </style>

    <div class="px-1 w-100">
        <div class="clients-header__main" id="header-normal-state">
            <button type="button" onclick="toggleSidebar()" class="btn btn-light clients-header__button"
                aria-label="Ouvrir le menu">
                <i class="bi bi-list fs-4" aria-hidden="true"></i>
            </button>
            <h1 class="clients-header__title">
                Mes clients
                <span class="badge rounded-pill clients-header__count" id="clientCount"
                    aria-live="polite" aria-atomic="true">0</span>
            </h1>
            <button type="button" class="btn btn-light clients-header__button" id="searchOpenButton"
                aria-label="Rechercher un client" aria-expanded="false" aria-controls="header-search-state">
                <i class="bi bi-search fs-5" aria-hidden="true"></i>
            </button>
        </div>

        <div class="clients-header__search" id="header-search-state" hidden>
            <button type="button" class="btn btn-light clients-header__button" id="searchCloseButton"
                aria-label="Fermer la recherche">
                <i class="bi bi-arrow-left fs-5" aria-hidden="true"></i>
            </button>
            <div class="flex-grow-1">
                <label for="searchInput" class="visually-hidden">
                    Rechercher par nom, prénom, téléphone ou numéro de carnet
                </label>
                <input type="search" id="searchInput" class="form-control clients-search__input"
                    placeholder="Nom, téléphone ou n° de carnet"
                    autocomplete="off" autocapitalize="none" spellcheck="false">
            </div>
        </div>
    </div>
@endsection

@section('content')
    <main class="container py-3 clients-page">
        <p class="clients-page__intro mb-3">Bénéficiaires enregistrés sur cet appareil</p>

        <div id="clientsContainer" aria-busy="true">
            <div class="clients-loading" role="status" aria-live="polite">
                <div class="spinner-border spinner-border-sm" style="color: var(--nana-blue, #134e5e);"
                    aria-hidden="true"></div>
                <p class="text-muted small mt-2 mb-0">Chargement des clients...</p>
            </div>
        </div>
    </main>

    <script type="module">
        import { db, getAgentDB } from '/js/db-manager.js';

        const container = document.getElementById('clientsContainer');
        const countBadge = document.getElementById('clientCount');
        const searchInput = document.getElementById('searchInput');
        const normalHeader = document.getElementById('header-normal-state');
        const searchHeader = document.getElementById('header-search-state');
        const searchOpenButton = document.getElementById('searchOpenButton');
        let clients = [];
        let carnetsByClient = new Map();
        let cyclesByCarnet = new Map();
        let searchTimeout;

        function keyOf(value) {
            const numeric = Number(value);
            return Number.isSafeInteger(numeric) ? String(numeric) : String(value ?? '');
        }

        function normalizeText(value) {
            return String(value ?? '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        }

        function digitsOnly(value) {
            return String(value ?? '').replace(/\D/g, '');
        }

        function escapeHtml(value) {
            return String(value).replace(/[&<>"']/g, character => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[character]);
        }

        function clientStatus(client) {
            const clientCarnets = carnetsByClient.get(keyOf(client.id)) ?? [];
            let activeCount = 0;
            let syncCount = 0;

            clientCarnets.forEach(carnet => {
                const cycles = cyclesByCarnet.get(keyOf(carnet.id)) ?? [];
                cycles.forEach(cycle => {
                    if (cycle.statut === 'en_cours') activeCount += 1;
                    if (['termine', 'annule'].includes(cycle.statut) && Number(cycle.synced) === 0) {
                        syncCount += 1;
                    }
                });
            });

            return { activeCount, syncCount };
        }

        function matchesSearch(client, query) {
            const terms = normalizeText(query).split(/\s+/).filter(Boolean);
            if (terms.length === 0) return true;

            const clientCarnets = carnetsByClient.get(keyOf(client.id)) ?? [];
            const carnetNumbers = clientCarnets.map(carnet => carnet.numero ?? '');
            const searchText = normalizeText([
                client.nom,
                client.prenom,
                client.telephone,
                ...carnetNumbers
            ].join(' '));
            const numericFields = [
                digitsOnly(client.telephone),
                ...carnetNumbers.map(digitsOnly)
            ];

            return terms.every(term => {
                if (searchText.includes(term)) return true;
                const digits = digitsOnly(term);
                return digits.length > 0 && numericFields.some(value => value.includes(digits));
            });
        }

        function initialsFor(client) {
            const nom = Array.from(String(client.nom ?? '').trim())[0] ?? '';
            const prenom = Array.from(String(client.prenom ?? '').trim())[0] ?? '';
            return `${nom}${prenom}`.toLocaleUpperCase('fr-FR') || '?';
        }

        function emptyState(title, message, icon, action = '') {
            return `
                <section class="clients-empty" aria-live="polite">
                    <div class="clients-empty__icon" aria-hidden="true"><i class="bi ${icon}"></i></div>
                    <h2 class="h6 fw-bold text-dark mb-1">${title}</h2>
                    <p class="text-muted small mb-0">${message}</p>
                    ${action}
                </section>`;
        }

        function displayClients(query = '') {
            const filteredClients = clients.filter(client => matchesSearch(client, query));
            countBadge.textContent = String(filteredClients.length);
            countBadge.setAttribute('aria-label',
                `${filteredClients.length} client${filteredClients.length === 1 ? '' : 's'} affiché${filteredClients.length === 1 ? '' : 's'}`);

            if (filteredClients.length === 0) {
                if (clients.length === 0) {
                    container.innerHTML = emptyState(
                        'Aucun client enregistré',
                        'Synchronisez les données pour charger les bénéficiaires sur cet appareil.',
                        'bi-people',
                        '<a class="btn btn-outline-primary clients-empty__action" href="/pwa/sync">Aller à la synchronisation</a>'
                    );
                } else {
                    const safeQuery = escapeHtml(String(query).trim());
                    container.innerHTML = emptyState(
                        'Aucun résultat',
                        `Aucun client ne correspond à « <strong>${safeQuery}</strong> ».`,
                        'bi-search',
                        '<button type="button" class="btn btn-outline-primary clients-empty__action" data-action="clear-search">Effacer la recherche</button>'
                    );
                    container.querySelector('[data-action="clear-search"]')?.addEventListener('click', () => {
                        searchInput.value = '';
                        displayClients('');
                        searchInput.focus();
                    });
                }
                container.setAttribute('aria-busy', 'false');
                return;
            }

            const cards = filteredClients.map(client => {
                const clientCarnets = carnetsByClient.get(keyOf(client.id)) ?? [];
                const { activeCount, syncCount } = clientStatus(client);
                const hasActiveCycle = activeCount > 0;
                const requiresSync = syncCount > 0;
                const fullName = `${client.nom ?? ''} ${client.prenom ?? ''}`.trim() || 'Client sans nom';
                const telephone = String(client.telephone ?? '').trim();
                const carnetCount = clientCarnets.length;
                const clientId = encodeURIComponent(String(client.id));
                const cardClass = requiresSync
                    ? 'client-card--sync'
                    : hasActiveCycle
                        ? 'client-card--active'
                        : '';

                let statusHtml = '';
                if (requiresSync) {
                    statusHtml += `
                        <span class="client-status client-status--sync">
                            <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
                            ${syncCount} à synchroniser
                        </span>`;
                }
                if (hasActiveCycle) {
                    statusHtml += `
                        <span class="client-status client-status--active">
                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                            ${activeCount} cycle${activeCount > 1 ? 's' : ''} en cours
                        </span>`;
                }
                if (!requiresSync && !hasActiveCycle) {
                    statusHtml = `
                        <span class="client-status client-status--idle">
                            <i class="bi bi-dash-circle" aria-hidden="true"></i>
                            Aucun cycle actif
                        </span>`;
                }

                return `
                    <a class="client-card ${cardClass}" role="listitem"
                        href="/pwa/carnet?client_id=${clientId}">
                        <span class="client-avatar" aria-hidden="true">${escapeHtml(initialsFor(client))}</span>
                        <span class="client-card__content">
                            <span class="client-card__title-row">
                                <span class="client-card__name">${escapeHtml(fullName)}</span>
                                <span class="client-card__carnet-count">
                                    ${carnetCount} carnet${carnetCount === 1 ? '' : 's'}
                                </span>
                            </span>
                            <span class="client-card__meta">
                                <span class="client-card__phone">
                                    <i class="bi bi-telephone me-1" aria-hidden="true"></i>
                                    ${escapeHtml(telephone || 'Téléphone non renseigné')}
                                </span>
                                ${statusHtml}
                            </span>
                        </span>
                        <i class="bi bi-chevron-right client-card__chevron" aria-hidden="true"></i>
                    </a>`;
            }).join('');

            container.innerHTML = `<div class="client-list" role="list">${cards}</div>`;
            container.setAttribute('aria-busy', 'false');
        }

        function afficherErreur() {
            container.innerHTML = `
                <div class="alert alert-danger clients-error" role="alert">
                    <strong>Chargement impossible</strong>
                    <p class="small mb-2 mt-1">Les données locales n’ont pas pu être lues. Vérifiez le stockage de cet appareil puis réessayez.</p>
                    <button type="button" class="btn btn-outline-danger clients-error__retry" id="retryClients">
                        Réessayer
                    </button>
                </div>`;
            container.setAttribute('aria-busy', 'false');
            container.querySelector('#retryClients')?.addEventListener('click', init);
        }

        async function init() {
            container.setAttribute('aria-busy', 'true');
            try {
                const database = getAgentDB();
                if (!database.isOpen()) await database.open();

                const [clientRecords, allCarnets, cycles] = await Promise.all([
                    db.clients.orderBy('nom').toArray(),
                    db.carnets.toArray(),
                    db.cycles.where('statut').anyOf(['en_cours', 'termine', 'annule']).toArray()
                ]);

                clients = clientRecords;
                carnetsByClient = new Map();
                cyclesByCarnet = new Map();

                allCarnets.forEach(carnet => {
                    const clientKey = keyOf(carnet.client_id);
                    if (!carnetsByClient.has(clientKey)) carnetsByClient.set(clientKey, []);
                    carnetsByClient.get(clientKey).push(carnet);
                });
                cycles.forEach(cycle => {
                    const carnetKey = keyOf(cycle.carnet_id);
                    if (!cyclesByCarnet.has(carnetKey)) cyclesByCarnet.set(carnetKey, []);
                    cyclesByCarnet.get(carnetKey).push(cycle);
                });

                displayClients(searchInput.value);
            } catch (error) {
                console.error('Impossible de charger les clients locaux :', error);
                afficherErreur();
            }
        }

        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => displayClients(searchInput.value), 120);
        });

        searchOpenButton.addEventListener('click', () => {
            normalHeader.hidden = true;
            searchHeader.hidden = false;
            searchOpenButton.setAttribute('aria-expanded', 'true');
            searchInput.focus();
        });

        function closeSearch() {
            searchInput.value = '';
            displayClients('');
            searchHeader.hidden = true;
            normalHeader.hidden = false;
            searchOpenButton.setAttribute('aria-expanded', 'false');
            searchOpenButton.focus();
        }

        document.getElementById('searchCloseButton').addEventListener('click', closeSearch);
        searchInput.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeSearch();
        });

        init();
    </script>
@endsection
