@extends('pwa.layouts.app')
@section('header')
    <div class="d-flex justify-content-between align-items-center w-100">
        <div class="d-flex align-items-center">
            <button type="button" onclick="toggleSidebar()" class="btn btn-link text-dark p-0 me-2 border-0 home-menu-button" aria-label="Ouvrir le menu">
                <i class="bi bi-list"></i>
            </button>
            <div class="logo-container home-header-logo">
                <img src="{{ asset('icons/icon-192x192.png') }}" class="logo-img" alt="Nana Eco">
            </div>
            <span class="brand-text home-brand">Nana<span class="brand-subtext">Eco</span></span>
        </div>

        <!-- <div class="d-flex align-items-center">
                                                                                                                            <div id="status-icons" class="me-3">
                                                                                                                                <i id="online-icon" class="bi bi-wifi" style="color: var(--nana-green); font-size: 1.4rem;"></i>
                                                                                                                                <i id="offline-icon" class="bi bi-wifi-off animate-pulse" style="color: #dc3545; font-size: 1.4rem; display: none;"></i>
                                                                                                                            </div>
                                                                                                                        </div> -->
    </div>
@endsection
@section('content')
    <div class="container mt-n3 home-dashboard">
        <div class="card border-0 shadow-sm rounded-4 mb-3 home-kpi-card">
            <button type="button" class="home-kpi-primary text-start w-100 border-0 bg-transparent" onclick="goToCollecte()">
                <span class="d-flex align-items-center gap-2 home-kpi-label">
                    <i class="bi bi-cash-coin" aria-hidden="true"></i>Montant encaissé
                </span>
                <span class="fw-bold home-kpi-value" id="total-montant">0 F</span>
                <i class="bi bi-arrow-up-right home-kpi-link" aria-hidden="true"></i>
            </button>
            <div class="row text-center align-items-stretch g-0 border-top home-kpi-secondary-row">
                <div class="col-6 border-end home-kpi-secondary">
                    <small class="d-block home-kpi-label">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>Encaissés
                    </small>
                    <span class="fw-bold home-kpi-secondary-value" id="total-clients-vus">0</span>
                </div>
                <div class="col-6 home-kpi-secondary">
                    <small class="d-block home-kpi-label">
                        <i class="bi bi-people" aria-hidden="true"></i>Clients actifs
                    </small>
                    <span class="fw-bold home-kpi-secondary-value" id="total-clients-actifs">0</span>
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-4 home-search-section">
        <div class="input-group shadow-sm border-0 home-search-group">
            <span class="input-group-text bg-white border-0 ps-3"><i class="bi bi-search text-primary" aria-hidden="true"></i></span>
            <input type="text" id="omni-search" class="form-control border-0 ps-2 py-2"
                placeholder="Nom, téléphone ou N° de livret" aria-label="Rechercher un client par nom, téléphone ou numéro de livret" oninput="rechercheRapide()">
        </div>

        <div id="results-list" class="mt-3">
            <div class="text-center home-empty-state">
                <div class="home-empty-icon" aria-hidden="true"><i class="bi bi-person-search"></i></div>
                <p class="home-empty-title">Trouvez un client</p>
                <p class="home-empty-copy">Recherchez par nom, téléphone ou numéro de livret.</p>
                <button type="button" class="btn btn-sm home-search-cta" onclick="document.getElementById('omni-search').focus()">
                    <i class="bi bi-search me-2" aria-hidden="true"></i>Rechercher un client
                </button>
            </div>
        </div>
    </div>
    <style>
        .home-menu-button {
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .home-menu-button i {
            font-size: 1.55rem;
            line-height: 1;
        }

        .home-header-logo {
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
        }

        .home-brand {
            margin-left: 6px;
            font-size: 1.15rem;
            letter-spacing: 0;
        }

        .home-kpi-card {
            overflow: hidden;
            border-radius: 14px !important;
        }

        .home-kpi-primary {
            position: relative;
            min-height: 92px;
            padding: 14px 18px;
            border-left: 4px solid var(--nana-green) !important;
            color: var(--nana-blue);
        }

        .home-kpi-label {
            color: #647276;
            font-size: 0.78rem;
            font-weight: 600;
            line-height: 1.25;
        }

        .home-kpi-primary .home-kpi-label i {
            color: var(--nana-green);
            font-size: 1rem;
        }

        .home-kpi-value {
            display: block;
            margin-top: 5px;
            color: var(--nana-green);
            font-size: 1.45rem;
            line-height: 1.15;
            font-variant-numeric: tabular-nums;
        }

        .home-kpi-link {
            position: absolute;
            top: 16px;
            right: 18px;
            color: var(--nana-blue);
            opacity: 0.65;
        }

        .home-kpi-secondary {
            padding: 12px 8px;
        }

        .home-kpi-secondary .home-kpi-label {
            justify-content: center;
            display: flex !important;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }

        .home-kpi-secondary .home-kpi-label i {
            color: var(--nana-blue);
            font-size: 0.9rem;
        }

        .home-kpi-secondary-value {
            display: block;
            margin-top: 4px;
            color: var(--nana-blue);
            font-size: 1.2rem;
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
        }

        .home-search-group {
            min-height: 54px;
            overflow: hidden;
            border-radius: 12px;
            background: #fff;
        }

        .home-search-group .input-group-text,
        .home-search-group .form-control {
            background: #fff;
        }

        .home-search-group .form-control {
            min-width: 0;
            font-size: 1rem;
        }

        .home-search-group .form-control::placeholder {
            color: #737d80;
            opacity: 1;
        }

        .home-empty-state {
            padding: 42px 12px 24px;
        }

        .home-empty-icon {
            margin-bottom: 12px;
            color: var(--nana-blue);
            font-size: 2rem;
            line-height: 1;
        }

        .home-empty-title {
            margin-bottom: 4px;
            color: var(--nana-blue);
            font-size: 1rem;
            font-weight: 700;
        }

        .home-empty-copy {
            margin: 0 auto 16px;
            color: #6d777a;
            font-size: 0.88rem;
        }

        .home-search-cta {
            padding: 9px 14px;
            border: 0;
            border-radius: 9px;
            background: var(--nana-blue);
            color: #fff;
            font-weight: 600;
        }

        .home-search-cta:active,
        .home-search-cta:focus-visible {
            background: #0e414e;
            color: #fff;
        }

        .client-card-animate {
            animation: fadeInUp 0.3s ease-out forwards;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .badge-carnet {
            background: #f0f7ff;
            color: #0061f2;
            border: 1px solid #d0e3ff;
            font-size: 0.75rem;
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 600;
        }

        .btn-next {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            color: #0d6efd;
            transition: 0.2s;
        }
    </style>

    <script type="module">
        import {
            db,
            getAgentDB,
            getCurrentAgentMatricule
        } from '/js/db-manager.js';

        try {
            // alert("ok")
            // On récupère l'instance réelle pour vérifier l'ouverture
            const database = getAgentDB();
            if (!database) {
                window.location.replace("{{ route('pwa.login') }}");
                throw new Error("Aucun agent local n’est sélectionné.");
            }

            if (!database.isOpen()) await database.open();

            const clientCount = await database.clients.count();;

            if (clientCount === 0) {
                window.location.replace("{{ route('pwa.sync') }}?init=1");
            }

            await rafraichirStatsInterface();
        } catch (err) {
            console.error("Erreur au chargement de l'index:", err);
            // Si la base est corrompue, on redirige vers la synchro pour réparer
            if (getCurrentAgentMatricule()) {
                window.location.replace("{{ route('pwa.sync') }}?init=1");
            }
        }
        // 1. STATS DU JOUR (Filtrage intelligent)
        async function rafraichirStatsInterface() {
            try {
                // 1. Obtenir la date locale YYYY-MM-DD (évite le décalage UTC de toISOString)
                const maintenant = new Date();
                const offset = maintenant.getTimezoneOffset() * 60000;
                const aujourdhui = new Date(maintenant - offset).toISOString().split('T')[0];

                // 2. Récupérer les données
                const toutesCollectes = (await db.collectes.toArray())
                    .filter(collecte => !collecte.cancelled_at);

                const duJour = toutesCollectes.filter(c => {

                    const pasSynced = c.synced === 0

                    return pasSynced;
                });
                // console.log(duJour)

                // 5. Calculer le montant total
                const total = duJour.reduce((acc, curr) => acc + (parseInt(curr.montant) || 0), 0);

                // 6. Calculer les clients uniques (un client = une fois même avec plusieurs collectes/carnets)
                const idsUniques = new Set(duJour.map(c => Number(c.client_id)));
                const clientsVus = idsUniques.size;

                // 6b. Calculer le nombre de clients actifs distincts (qui ont au moins un cycle en_cours)
                const tousCyclesEnCours = await db.cycles.where('statut').equals('en_cours').toArray();
                const carnetIdsEnCours = tousCyclesEnCours.map(cy => cy.carnet_id);

                const carnetsEnCours = await db.carnets.where('id').anyOf(carnetIdsEnCours).toArray();
                const clientIdsActifsUniques = new Set(carnetsEnCours.map(car => Number(car.client_id)));
                const totalClientsActifs = clientIdsActifsUniques.size;

                // 7. Mise à jour du DOM
                const elMontant = document.getElementById('total-montant');
                const elClientsVus = document.getElementById('total-clients-vus');
                const elClientsActifs = document.getElementById('total-clients-actifs');

                if (elMontant) elMontant.innerText = total.toLocaleString('fr-FR') + " F";
                if (elClientsVus) elClientsVus.innerText = clientsVus;
                if (elClientsActifs) elClientsActifs.innerText = totalClientsActifs;

            } catch (e) {
                console.error("Erreur rafraîchissement stats:", e);
            }
        }
        let searchTimeout;

        window.rechercheRapide = async () => {
            clearTimeout(searchTimeout);

            const rawQuery = document.getElementById('omni-search').value.trim();
            const area = document.getElementById('results-list');

            if (rawQuery.length < 2) {
                area.innerHTML = '<p class="text-center text-muted mt-5 small">Entrez au moins 2 caractères...</p>';
                return;
            }

            searchTimeout = setTimeout(async () => {
                try {
                    const query = rawQuery.toLowerCase();
                    const terms = query.split(/\s+/); // Découpe "Jean Dupont" en ["jean", "dupont"]
                    const digitsQuery = query.replace(/\D/g, '');

                    // 1. Récupération des données (On récupère tout car le filtrage combiné est complexe en index pur)
                    const [allClients, byCarnet] = await Promise.all([
                        db.clients.toArray(),
                        db.carnets.where('numero').startsWithIgnoreCase(query).toArray()
                    ]);

                    // 2. Filtrage intelligent des clients
                    const resultatsClients = allClients.filter(c => {
                        const nomComplet = `${c.nom} ${c.prenom}`.toLowerCase();
                        const prenomNom = `${c.prenom} ${c.nom}`.toLowerCase();

                        // Vérifie si TOUS les mots saisis sont présents (ex: "Dupont J" trouvera "Dupont Jean")
                        const matchNomPrenom = terms.every(term =>
                            nomComplet.includes(term) || prenomNom.includes(term)
                        );

                        // Filtrage téléphone
                        const matchPhone = digitsQuery.length > 2 &&
                            c.telephone && c.telephone.replace(/\D/g, '').includes(digitsQuery);

                        return matchNomPrenom || matchPhone;
                    });

                    // 3. Récupérer les IDs des clients liés aux carnets trouvés
                    let clientsViaCarnets = [];
                    if (byCarnet.length > 0) {
                        const clientIds = [...new Set(byCarnet.map(car => car.client_id))];
                        clientsViaCarnets = allClients.filter(c => clientIds.includes(c.id));
                    }

                    // 4. Fusionner et dédoublonner
                    const mapResultats = new Map();
                    [...resultatsClients, ...clientsViaCarnets].forEach(c => {
                        if (c && c.id) mapResultats.set(c.id, c);
                    });

                    const resultats = Array.from(mapResultats.values());

                    if (resultats.length === 0) {
                        area.innerHTML =
                            `<div class="text-center p-5 text-muted small">Aucun résultat pour "${rawQuery}"</div>`;
                        return;
                    }

                    // 5. Préchargement pour l'affichage
                    const [tousLesCarnets, tousCycles] = await Promise.all([
                        db.carnets.toArray(),
                        db.cycles.toArray()
                    ]);

                    // 6. Construction du HTML
                    let html = '';
                    resultats.forEach(c => {
                        const sesCarnets = tousLesCarnets.filter(car => car.client_id === c.id);

                        const carnetsHtml = sesCarnets.map(carnet => {
                            const cyclesEnCours = tousCycles.filter(cy => cy
                                .carnet_id === carnet.id && cy.statut === 'en_cours'
                            ).length;
                            const total = cyclesEnCours + (carnet
                                .nombre_cycles_termines || 0);
                            return `<span class="badge-carnet mt-1"><i class="bi bi-journal-text"></i> ${carnet.numero} (${total})</span>`;
                        }).join(' ');

                        html += `
                        <div class="card mb-3 border-0 shadow-sm client-card-animate" style="border-radius: 18px;" onclick="window.gererRedirectionSmart(${c.id})">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="fw-bold mb-1 nana-text-blue">${c.nom} ${c.prenom}</h6>
                                        <small class="text-muted"><i class="bi bi-phone"></i> ${c.telephone || '---'}</small><br>
                                        <div class="d-flex flex-wrap gap-1">${carnetsHtml}</div>
                                    </div>
                                    <div class="btn-next shadow-sm">
                                        <i class="bi bi-chevron-right"></i>
                                    </div>
                                </div>
                            </div>
                        </div>`;
                    });

                    area.innerHTML = html;

                } catch (error) {
                    console.error("Erreur recherche:", error);
                    area.innerHTML =
                        '<div class="alert alert-danger">Erreur lors de la recherche.</div>';
                }
            }, 300);
        };
        // 3. REDIRECTION INTELLIGENTE
        window.gererRedirectionSmart = async (clientId) => {
            const sesCarnets = await db.carnets.where('client_id').equals(Number(clientId)).toArray();

            if (sesCarnets.length === 1) {
                // Un seul carnet -> Pointage direct
                window.location.href = `/pwa/pointage-shell?carnet_id=${sesCarnets[0].id}`;
            } else {
                // Plusieurs carnets -> Page de sélection
                window.location.href = `/pwa/carnet?client_id=${clientId}`;
            }
        };



        // ===== MODIFICATION DES COLLECTES =====


        window.goToCollecte = async (collecteId) => {
            // Redirige vers la page d'édition de la collecte
            window.location.href = `/pwa/collectes-liste`;
        };
        //  window.updateOnlineStatus = function(){
        //     const isOnline = navigator.onLine;
        //     document.getElementById('online-icon').style.display = isOnline ? 'block' : 'none';
        //     document.getElementById('offline-icon').style.display = isOnline ? 'none' : 'block';
        // }
    </script>
@endsection
