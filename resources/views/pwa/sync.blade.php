@extends('pwa.layouts.app')

@section('header')
    <div class="d-flex align-items-center w-100 bg-white py-1">

        <button onclick="toggleSidebar()" class="btn btn-link text-dark p-0 me-3 border-0">
            <i class="bi bi-list fs-3 me-3"></i>
        </button>

        <div class="d-flex align-items-center justify-content-between flex-grow-1">
            <span class="fw-bold text-dark fs-5 text-primary">Synchronisation</span>
        </div>

    </div>
@endsection

@section('content')
    <div class="container-fluid p-0" style="background-color: #f8f9fa; min-height: 100vh;">
        <div class="p-4" style="padding-bottom: 180px !important;">

            <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px;">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-4">
                        <div class="d-flex align-items-center min-w-0">
                            <div class="icon-box bg-primary-subtle rounded-3 p-3 me-3 text-primary flex-shrink-0">
                                <i class="bi bi-cloud-upload-fill fs-3"></i>
                            </div>
                            <div class="min-w-0">
                                <h5 class="fw-bold mb-1 text-truncate">Données à envoyer</h5>
                                <p class="text-muted small mb-0 text-truncate">Stockées sur cet appareil</p>
                            </div>
                        </div>

                        <span id="network-status-badge"
                            class="badge rounded-pill px-3 py-2 shadow-sm border small transition-status animate-fade flex-shrink-0">
                            <i class="bi bi-circle-fill me-1 small"></i> <span id="network-status-text">Vérification...</span>
                        </span>
                    </div>

                    <div class="sync-list">
                        <div class="d-flex justify-content-between align-items-center py-3 border-bottom">
                            <span class="text-secondary">Nouveaux Cycles</span>
                            <span id="count-cycles"
                                class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-2 fw-bold shimmer-loading">0</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center py-3 border-bottom">
                            <span class="text-secondary">Collectes réalisées</span>
                            <span id="count-collectes"
                                class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-2 fw-bold shimmer-loading">0</span>
                        </div>
                        <!-- <div class="d-flex justify-content-between align-items-center py-3 border-bottom">
                            <span class="text-secondary">Événements d’audit</span>
                            <span id="count-audit-events"
                                class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-2 fw-bold shimmer-loading">0</span>
                        </div> -->
                        <div class="d-flex justify-content-between align-items-center pt-3">
                            <span class="fw-bold text-dark">Montant total</span>
                            <span id="total-amount" class="h4 fw-bold text-primary mb-0 shimmer-loading">0 FCFA</span>
                        </div>
                    </div>
                    <p id="offline-access-message" class="small text-muted mt-3 mb-0"></p>
                    <div id="storage-warning" class="alert alert-warning small mt-3 mb-0 d-none">
                        Le navigateur ne garantit pas la conservation de ces données. Ne videz pas les données du site avant leur synchronisation.
                    </div>
                </div>
            </div>

            @if (session('pending_batch'))
                <div class="alert alert-warning border-0 shadow-sm d-flex align-items-start" style="border-radius: 12px;">
                    <i class="bi bi-clock-history text-warning fs-5 me-3 mt-1"></i>
                    <div>
                        <strong class="d-block text-dark mb-1">En attente de validation</strong>
                        <span class="small text-muted">L'administrateur vérifie actuellement votre dernier envoi.</span>
                    </div>
                </div>
            @endif

            <div class="mt-5">
                <h6 class="text-uppercase text-muted fw-bold mb-3" style="font-size: 0.75rem; letter-spacing: 1px;">Derniers
                    envois</h6>
                <div id="sync-batches-container">
                    <div class="text-center py-3 text-muted small">Chargement de l’historique local…</div>
                </div>
            </div>
        </div>

        <div class="bg-white border-top p-3" style="position: fixed; bottom: 60px; left: 0; right: 0; z-index: 1030;">
            <button id="btn-sync" class="btn btn-success w-100 py-3 fw-bold shadow-sm" style="border-radius: 15px;">
                <i class="bi bi-cloud-arrow-up-fill me-2"></i> SYNCHRONISER MAINTENANT
            </button>
        </div>
    </div>

    <style>
        /* Configuration structurelle et animations d'état de connexion */
        body {
            padding-bottom: 70px;
        }

        .transition-status {
            transition: all 0.4s ease-in-out;
        }

        .bg-online {
            background-color: #d1e7dd !important;
            color: #0f5132 !important;
            border-color: #badbcc !important;
        }

        .bg-offline {
            background-color: #f8d7da !important;
            color: #842029 !important;
            border-color: #f5c2c7 !important;
        }

        /* Effet Skeleton Loading pour le chargement initial des compteurs */
        .shimmer-loading {
            position: relative;
            overflow: hidden;
            color: transparent !important;
            background-color: #e9ecef !important;
            border-radius: 8px;
        }

        .shimmer-loading::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg,
                    rgba(255, 255, 255, 0) 0%,
                    rgba(255, 255, 255, 0.6) 50%,
                    rgba(255, 255, 255, 0) 100%);
            animation: shimmer 1.5s infinite;
        }

        @keyframes shimmer {
            0% {
                transform: translateX(-100%);
            }

            100% {
                transform: translateX(100%);
            }
        }

        /* Fallbacks rétrocompatibilité Bootstrap */
        .bg-primary-subtle {
            background-color: #cfe2ff;
        }

        .text-primary {
            color: #0d6efd !important;
        }

        .bg-success-subtle {
            background-color: #d1e7dd;
        }

        .text-success {
            color: #198754 !important;
        }

        .bg-warning-subtle {
            background-color: #fff3cd;
        }

        .text-warning {
            color: #856404 !important;
        }

        .rounded-4 {
            border-radius: 24px !important;
        }
    </style>

    <script>
        /**
- Pilote l'affichage visuel de l'état de connexion de l'agent en temps réel
         */
        async function updateNetworkStatus() {
            const badge = document.getElementById('network-status-badge');
            const text = document.getElementById('network-status-text');
            const btnSync = document.getElementById('btn-sync');

            if (!badge || !text) return;

            // 1. Détection rapide (état de base)
            const isSystemOnline = navigator.onLine;
            // 2. Si le système dit "en ligne", on vérifie si on a VRAIMENT accès à Internet
            let isActuallyOnline = isSystemOnline;
            if (isSystemOnline) {
                try {
                    // On tente un ping très rapide et léger vers votre propre serveur
                    // On ajoute un timestamp pour éviter le cache
                    const response = await fetch('/api/ping?t=' + Date.now(), {
                        method: 'HEAD',
                        signal: AbortSignal.timeout(2000) // 2 secondes max
                    });
                    isActuallyOnline = response.ok;
                } catch (e) {
                    isActuallyOnline = false; // Connexion "fantôme" détectée !
                }
            }

            // 3. Mise à jour de l'UI
            if (isActuallyOnline) {
                badge.className = "badge rounded-pill px-3 py-2 shadow-sm border small transition-status animate-fade flex-shrink-0 bg-online";
                text.innerText = "En ligne";
                if (btnSync) {
                    btnSync.disabled = false;
                    btnSync.innerHTML = `<i class="bi bi-cloud-arrow-up-fill me-2"></i> SYNCHRONISER MAINTENANT`;
                }
            } else {
                badge.className = "badge rounded-pill px-3 py-2 shadow-sm border small transition-status animate-fade flex-shrink-0 bg-offline";
                text.innerText = isSystemOnline ? "Connexion limitée (no data)" : "Hors-ligne";
                if (btnSync) {
                    btnSync.disabled = true;
                    btnSync.innerHTML = `<i class="bi bi-wifi-off me-2"></i> RECONNEXION EN COURS...`;
                }
            }
        }

        // Écouteurs d'événements matériels système pour intercepter les coupures de réseau
        window.addEventListener('online', updateNetworkStatus);
        window.addEventListener('offline', updateNetworkStatus);
        setInterval(updateNetworkStatus, 3000);
        // Première exécution au chargement complet de la structure DOM
        document.addEventListener('DOMContentLoaded', () => {
            updateNetworkStatus();
        });
    </script>

    <script src="/js/dexie.js"></script>

    <script type="module">
        import {
            getAgentDB,
            populateDatabase,
            DBManager,
            db,
            recordAgentActivity,
            getCurrentAgentMatricule
        } from '/js/db-manager.js';

        const getMatricule = getCurrentAgentMatricule;
        const getSyncKey = () => `pending_sync_job_${getMatricule()}`;
        const POLL_DELAY_MS = 8000;

        function isLoginRedirect(response) {
            if (!response.redirected) return false;
            const pathname = new URL(response.url).pathname;
            return pathname === '/agent/login' || pathname === '/pwa/login';
        }

        function getServerReconnectUrl() {
            const loginUrl = new URL("{{ route('pwa.login') }}", window.location.origin);
            loginUrl.searchParams.set('mode', 'server');
            loginUrl.searchParams.set('return',
                `${window.location.pathname}${window.location.search}${window.location.hash}`);
            return loginUrl.toString();
        }

        async function afficherErreurSynchronisation(error, title = 'Synchronisation impossible') {
            const message = error?.message || 'Vérifiez votre connexion puis réessayez.';
            const needsServerLogin = /session serveur expirée|session serveur ne correspond|reconnectez-vous en ligne/i.test(message);
            const result = await Swal.fire({
                icon: 'warning',
                title,
                text: message,
                showCancelButton: needsServerLogin,
                confirmButtonText: needsServerLogin ? 'Se reconnecter pour synchroniser' : 'Compris',
                cancelButtonText: 'Rester ici'
            });
            if (needsServerLogin && result.isConfirmed) {
                window.location.assign(getServerReconnectUrl());
            }
        }

        window.syncRequestInFlight = false;
        window.batchStatusPolling = false;
        let swalLoader = null; // Pour contrôler l'overlay de progression

        // --- INITIALISATION ---
        window.addEventListener('load', async () => {
            try {
                const database = getAgentDB();
                if (database && !database.isOpen()) await database.open();

                await window.rafraichirResumeSync();
                await renderSyncBatches();
                const matricule = getMatricule();
                const authData = JSON.parse(localStorage.getItem(`auth_v1_${matricule}`) || 'null');
                const offlineMessage = document.getElementById('offline-access-message');
                if (offlineMessage && authData?.offline_access_until) {
                    const expiresAt = new Date(authData.offline_access_until);
                    offlineMessage.textContent = `Accès local autorisé jusqu’au ${expiresAt.toLocaleString('fr-FR')}.`;
                    if (expiresAt.getTime() - Date.now() <= 48 * 60 * 60 * 1000) {
                        offlineMessage.classList.add('text-danger', 'fw-bold');
                        offlineMessage.textContent += ' Reconnectez-vous bientôt pour renouveler cette autorisation.';
                    }
                }
                if (localStorage.getItem('pwa_storage_persisted') !== 'true') {
                    document.getElementById('storage-warning')?.classList.remove('d-none');
                }

                const btnSync = document.getElementById('btn-sync');
                if (btnSync) {
                    btnSync.disabled = false;
                    btnSync.addEventListener('click', function (e) {
                        e.preventDefault();

                        Swal.fire({
                            title: 'Confirmer la synchronisation ?',
                            text: 'Voulez-vous vraiment lancer la synchronisation maintenant ?',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonText: 'Oui, synchroniser',
                            cancelButtonText: 'Annuler',
                            confirmButtonColor: '#198754',
                            cancelButtonColor: '#6c757d'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.demarrerAction(e);
                            }
                        });
                    });
                }

                verifierRepriseAuto();
            } catch (e) {
                console.error("Erreur init:", e);
            }
        });

        // --- FONCTIONS GLOBALES ---
        window.rafraichirResumeSync = async function() {
            const database = getAgentDB();
            if (!database) return;
            if (!database.isOpen()) await database.open();

            const pColl = (await database.collectes.where('synced').equals(0).toArray())
                .filter(collecte => !collecte.cancelled_at);
            const pCyc = await database.cycles.where('synced').equals(0).count();
            const pEvents = await database.activity_events.where('synced').equals(0).count();
            const total = pColl.reduce((sum, c) => sum + parseFloat(c.montant || 0), 0);

            if (document.getElementById('count-collectes')) document.getElementById('count-collectes').innerText =
                pColl.length;
            if (document.getElementById('count-cycles')) document.getElementById('count-cycles').innerText = pCyc;
            if (document.getElementById('count-audit-events')) document.getElementById('count-audit-events').innerText = pEvents;
            if (document.getElementById('total-amount')) {
                document.getElementById('total-amount').innerText = new Intl.NumberFormat('fr-FR').format(total) +
                    ' FCFA';
            }
            // Retire l'effet de chargement une fois les données prêtes
            document.querySelectorAll('.shimmer-loading').forEach(el => el.classList.remove('shimmer-loading'));
        };

        window.demarrerAction = async () => {
            if (window.syncRequestInFlight) return;

            if (!navigator.onLine) {
                Swal.fire('Hors connexion', 'Une connexion internet est requise.', 'warning');
                return;
            }

            const database = getAgentDB();
            try {
                await recordAgentActivity({
                    event: 'agent_sync_started',
                    payload: { reason: 'manual_or_resume' }
                });

                const cycles = await database.cycles.where('synced').equals(0).toArray();
                const collectes = (await database.collectes.where('synced').equals(0).toArray())
                    .filter(collecte => !collecte.cancelled_at);
                const agents = await database.agents.where('synced').equals(0).toArray();
                const pendingEvents = await database.activity_events.where('synced').equals(0).count();

                if (!cycles.length && !collectes.length && !agents.length && !pendingEvents) {
                    await window.rafraichirResumeSync();
                    Swal.fire('Déjà à jour', 'Aucune donnée locale n’est en attente.', 'info');
                    return;
                }

                const authRes = await fetch(
                    `{{ route('pwa.check-sync-permission') }}?matricule=${getMatricule()}&t=${Date.now()}`, {
                        method: 'GET',
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: {
                            'Pragma': 'no-cache',
                            'Cache-Control': 'no-cache'
                        }
                    });

                if (isLoginRedirect(authRes)) {
                    throw new Error('Session serveur expirée. Connectez-vous en ligne pour synchroniser.');
                }
                if (authRes.status === 401) {
                    throw new Error('Session serveur expirée. Connectez-vous en ligne pour synchroniser.');
                }
                if (!authRes.ok) {
                    if (authRes.headers.get('content-type')?.includes('application/json')) {
                        const authError = await authRes.json();
                        if (authError.code === 'account_mismatch') {
                            throw new Error('La session serveur ne correspond pas au compte local. Reconnectez-vous avec ce matricule pour synchroniser.');
                        }
                        throw new Error(authError.message || "Erreur de communication avec le serveur.");
                    }
                    throw new Error("Erreur de communication avec le serveur.");
                }
                if (!authRes.headers.get('content-type')?.includes('application/json')) {
                    throw new Error('Réponse serveur invalide. Connectez-vous en ligne puis réessayez.');
                }

                const auth = await authRes.json();

                // Si le serveur refuse car can_sync est à false
                if (!auth.can_sync) {
                    await recordAgentActivity({
                        event: 'agent_sync_failed',
                        payload: { reason: 'synchronization_not_authorized' }
                    });
                    Swal.fire({
                        icon: 'info',
                        title: 'Synchronisation suspendue',
                        html: 'Votre compte est temporairement verrouillé suite à un contrôle ou un rejet précédent.<br><br><small class="text-muted">Si le problème persiste, actualisez vos données locales.</small>',
                        confirmButtonText: 'Compris'
                    });
                    return;
                }

                await synchroniserEvenements();
                if (!cycles.length && !collectes.length && !agents.length) {
                    Swal.fire('Journal synchronisé', 'Les événements d’audit en attente ont été transmis au serveur.', 'success');
                    return;
                }

                lancerProcessus(cycles, collectes, agents);

            } catch (e) {
                console.error("Erreur check-sync-permission:", e);
                await afficherErreurSynchronisation(e, 'Impossible de vérifier les droits de synchronisation');
            }
        };

        async function lancerProcessus(cycles, collectes, agents) {
            window.syncRequestInFlight = true;

            swalLoader = Swal.fire({
                title: 'Synchronisation',
                html: '<b id="swal-status">Préparation...</b>',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            try {
                const agentsPayload = agents.map(a => ({
                    id: a.id,
                    pin_hash: a.pin_hash
                }));

                const agentMatricule = getMatricule();

                const syncJob = {
                    matricule: agentMatricule,
                    sync_uuid: `sync-${agentMatricule}-${Date.now()}`,
                    cycles: cycles,
                    collectes: collectes,
                    agents: agentsPayload
                };

                updateStatusUI("Envoi au serveur...");

                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                let response = await fetch("{{ route('pwa.sync-data-post') }}", {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfMeta?.content || ''
                    },
                    body: JSON.stringify(syncJob)
                });

                if (response.status === 419) {
                    const tokenResponse = await fetch('/refresh-csrf', {
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    if (!tokenResponse.ok) {
                        throw new Error('Session serveur expirée. Connectez-vous en ligne; les données locales sont conservées.');
                    }
                    const tokenData = await tokenResponse.json();
                    if (csrfMeta) csrfMeta.content = tokenData.token;
                    response = await fetch("{{ route('pwa.sync-data-post') }}", {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': tokenData.token
                        },
                        body: JSON.stringify(syncJob)
                    });
                }

                if (isLoginRedirect(response)) {
                    throw new Error('Session serveur expirée. Connectez-vous en ligne; les données locales sont conservées.');
                }
                if (response.status === 401) {
                    throw new Error('Session serveur expirée. Connectez-vous en ligne; les données locales sont conservées.');
                }
                if (!response.headers.get('content-type')?.includes('application/json')) {
                    throw new Error('Réponse serveur invalide. Vérifiez votre connexion puis réessayez.');
                }

                const result = await response.json();

                // SI LE SERVEUR RENVOIE UNE ERREUR (ex: 422 Conflit / Dépassement)
                if (!response.ok) {
                    if (result.code === 'account_mismatch') {
                        throw new Error('La session serveur ne correspond pas au compte local. Reconnectez-vous avec ce matricule pour synchroniser.');
                    }
                    // On extrait le message clair renvoyé par le serveur
                    throw new Error(result.message || "Erreur lors de la synchronisation.");
                }

                savePendingSyncJob(result.batch);
                await recordAgentActivity({
                    event: 'agent_sync_submitted',
                    entity_type: 'sync_batch',
                    entity_uid: result.batch.sync_uuid,
                    payload: {
                        collectes: collectes.length,
                        cycles: cycles.length
                    }
                });
                await synchroniserEvenements(result.batch.sync_uuid);

                updateStatusUI("Attente validation Admin...");
                await surveillerLeBatch(result.batch.sync_uuid);

            } catch (error) {
                await recordAgentActivity({
                    event: 'agent_sync_failed',
                    payload: { reason: 'batch_submission_failed', message: error.message }
                });
                // Affichage propre du motif de refus automatique dans SweetAlert2
                await afficherErreurSynchronisation(error, 'Synchronisation bloquée');
            } finally {
                window.syncRequestInFlight = false;
            }
        }

        async function surveillerLeBatch(uuid) {
            if (window.batchStatusPolling) return;
            window.batchStatusPolling = true;

            // Si l'overlay n'est pas déjà là (cas de la reprise auto), on l'affiche
            if (!Swal.isVisible()) {
                swalLoader = Swal.fire({
                    title: 'Validation en cours',
                    html: '<b id="swal-status">En attente de l\'administrateur...</b><br><small>Vous pouvez fermer, le suivi reprendra au retour.</small>',
                    showCancelButton: true,
                    cancelButtonText: 'Arrêter le suivi',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                }).then((result) => {
                    if (result.isDismissed) annulerAttenteBatch();
                });
            }

            try {
                let lastPollingError = null;
                while (true) {
                    const job = getPendingSyncJob();
                    if (!job || job.sync_uuid !== uuid) break;

                    if (!navigator.onLine) {
                        updateStatusUI("Connexion perdue... en attente");
                        await new Promise(r => setTimeout(r, 5000));
                        continue;
                    }

                    const url = `{{ route('pwa.sync-batches.status', ['syncUuid' => ':uuid']) }}`.replace(':uuid',
                    uuid);

                    try {
                        const res = await fetch(`${url}?matricule=${encodeURIComponent(getMatricule())}&nocache=${Date.now()}`, {
                            method: 'GET',
                            credentials: 'same-origin',
                            headers: {
                                'Cache-Control': 'no-cache',
                                'Pragma': 'no-cache'
                            }
                        });

                        if (isLoginRedirect(res)) {
                            await afficherErreurSynchronisation(new Error(
                                'Session serveur expirée. Reconnectez-vous en ligne pour reprendre le suivi; les données locales sont conservées.'
                            ), 'Suivi interrompu');
                            return;
                        }
                        if (res.status === 401) {
                            await afficherErreurSynchronisation(new Error(
                                'Session serveur expirée. Reconnectez-vous en ligne pour reprendre le suivi; les données locales sont conservées.'
                            ), 'Suivi interrompu');
                            return;
                        }
                    } catch (e) {
                        lastPollingError = e;
                        await new Promise(r => setTimeout(r, POLL_DELAY_MS));
                    }
                }
            } finally {
                window.batchStatusPolling = false;
            }
        }
    </script>
@endsection
