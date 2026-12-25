@extends('pwa.layouts.app')

@section('header')
    <div class="d-flex align-items-center w-100 bg-white py-1">

        <button type="button" onclick="toggleSidebar()" class="btn btn-link text-dark p-0 me-3 border-0"
                aria-label="Ouvrir le menu">
            <i class="bi bi-list fs-3" aria-hidden="true"></i>
        </button>

        <div class="d-flex align-items-center justify-content-between flex-grow-1">
            <h1 class="h5 fw-bold mb-0" style="color:var(--nana-blue)">Synchronisation</h1>

            <span id="network-status-badge"
                class="badge rounded-pill px-3 py-2 shadow-sm border small transition-status animate-fade">
                <i class="bi bi-circle-fill me-1 small"></i> <span id="network-status-text">Vérification...</span>
            </span>
        </div>

    </div>
@endsection

@section('content')
    <div id="sync-page" class="container-fluid p-0">
        <div class="sync-page-content p-4">

            <div class="sync-summary-card card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-4">
                        <div class="icon-box rounded-3 p-3 me-3">
                            <i class="bi bi-cloud-upload-fill fs-3" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">Données à envoyer</h5>
                            <p class="text-muted small mb-0">Stockées sur cet appareil</p>
                        </div>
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

        <div class="sync-footer bg-white border-top p-3">
            <button id="btn-sync" class="btn btn-success sync-submit w-100 py-3 fw-bold shadow-sm">
                <i class="bi bi-cloud-arrow-up-fill me-2"></i> SYNCHRONISER MAINTENANT
            </button>
        </div>
    </div>

    <style>
        #sync-page {
            min-height: 100vh;
            background: var(--nana-bg, #f4f7f6);
            padding-bottom: 110px;
        }

        .sync-page-content {
            max-width: 820px;
            min-height: 100vh;
            margin: 0 auto;
            padding-bottom: max(180px, calc(120px + env(safe-area-inset-bottom))) !important;
        }

        .sync-summary-card {
            border: 1px solid #e5ecea !important;
            border-radius: 18px;
        }

        .icon-box {
            color: var(--nana-blue, #134e5e);
            background: #e8f0f1;
        }

        .sync-footer {
            position: fixed;
            right: 0;
            bottom: 60px;
            left: 0;
            z-index: 1030;
            padding-bottom: max(1rem, env(safe-area-inset-bottom)) !important;
            box-shadow: 0 -4px 16px rgba(24, 50, 44, .06);
        }

        .sync-submit {
            min-height: 54px;
            border: 0;
            border-radius: 14px;
            background-color: var(--nana-green, #78b13f);
            color: #fff;
        }

        .sync-submit:hover,
        .sync-submit:focus {
            background-color: #659a32;
            color: #fff;
        }

        .sync-submit:disabled {
            background-color: #a7c581;
            color: #fff;
        }

        #sync-page .sync-batch-card {
            border: 1px solid #e5ecea;
        }

        #network-status-badge.transition-status {
            transition: all 0.4s ease-in-out;
        }

        #network-status-badge.bg-online {
            background-color: #edf4e6 !important;
            color: #557d2c !important;
            border-color: #d7e7c7 !important;
        }

        #network-status-badge.bg-offline {
            background-color: #f8d7da !important;
            color: #842029 !important;
            border-color: #f5c2c7 !important;
        }

        body {
            padding-bottom: 70px;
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
        #sync-page .bg-primary-subtle {
            color: var(--nana-blue, #134e5e);
            background-color: #e8f0f1;
        }

        #sync-page .text-primary {
            color: var(--nana-blue, #134e5e) !important;
        }

        #sync-page .bg-success-subtle {
            background-color: #edf4e6;
        }

        #sync-page .text-success {
            color: #638f32 !important;
        }

        #sync-page .bg-warning-subtle {
            background-color: #fff3cd;
        }

        #sync-page .text-warning {
            color: #856404 !important;
        }

        #sync-page .rounded-4 {
            border-radius: 18px !important;
        }

        #sync-page .sync-submit:focus-visible {
            outline: 3px solid var(--nana-blue, #134e5e);
            outline-offset: 3px;
        }
    </style>

    <script>
        /**
         * Pilote l'affichage visuel de l'état de connexion de l'agent en temps réel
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
                badge.classList.remove('bg-offline');
                badge.classList.add('bg-online');
                text.innerText = "En ligne";
                if (btnSync) {
                    btnSync.disabled = false;
                    btnSync.innerHTML = `<i class="bi bi-cloud-arrow-up-fill me-2"></i> SYNCHRONISER MAINTENANT`;
                }
            } else {
                badge.classList.remove('bg-online');
                badge.classList.add('bg-offline');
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
                            confirmButtonColor: '#78B13F',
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

        // window.demarrerAction = async () => {
        //     if (window.syncRequestInFlight) return;

        //     if (!navigator.onLine) {
        //         Swal.fire('Hors connexion', 'Une connexion internet est requise.', 'warning');
        //         return;
        //     }

        //     const database = getAgentDB();
        //     const cycles = await database.cycles.where('synced').equals(0).toArray();
        //     const collectes = await database.collectes.where('synced').equals(0).toArray();
        //     const agents = await database.agents.where('synced').equals(0).toArray();

        //     // if (cycles.length === 0 && collectes.length === 0) {
        //     //     Swal.fire('Déjà à jour', 'Toutes les collectes sont déjà synchronisées.', 'info');
        //     //     return;
        //     // }
        //     // console.log("Données à synchroniser:", `{{ route('pwa.check-sync-permission') }}?matricule=${getMatricule()}&t=${Date.now()}`);
        //     // return
        //     try {
        //         const authRes = await fetch(
        //             `{{ route('pwa.check-sync-permission') }}?matricule=${getMatricule()}&t=${Date.now()}`, {
        //                 method: 'GET',
        //                 credentials: 'same-origin',
        //                 cache: 'no-store',
        //                 headers: {
        //                     'Pragma': 'no-cache',
        //                     'Cache-Control': 'no-cache'
        //                 }
        //             });

        //         const auth = await authRes.json();

        //         if (!auth.can_sync) {
        //             Swal.fire('Non autorisé', 'Veuillez contacter votre administrateur.', 'warning');
        //             return;
        //         }
        //         lancerProcessus(cycles, collectes, agents);

        //     } catch (e) {
        //         Swal.fire('Erreur', 'Impossible de vérifier votre statut.', 'error');
        //     }
        // };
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

        // async function lancerProcessus(cycles, collectes, agents) {
        //     window.syncRequestInFlight = true;

        //     swalLoader = Swal.fire({
        //         title: 'Synchronisation',
        //         html: '<b id="swal-status">Préparation...</b>',
        //         allowOutsideClick: false,
        //         showConfirmButton: false,
        //         didOpen: () => {
        //             Swal.showLoading();
        //         }
        //     });

        //     try {
        //         const agentsPayload = agents.map(a => ({
        //             id: a.id,
        //             pin_hash: a.pin_hash
        //         }));

        //         // 1. On récupère le matricule de l'agent (ex: "NEC-00002")
        //         const agentMatricule = getMatricule();

        //         const syncJob = {
        //             matricule: agentMatricule,
        //             sync_uuid: `sync-${agentMatricule}-${Date.now()}`,
        //             cycles: cycles,
        //             collectes: collectes,
        //             agents: agentsPayload
        //         };

        //         updateStatusUI("Envoi au serveur...");

        //         const response = await fetch("{{ route('pwa.sync-data-post') }}", {
        //             method: 'POST',
        //             credentials: 'same-origin',
        //             headers: {
        //                 'Content-Type': 'application/json',
        //                 'X-CSRF-TOKEN': '{{ csrf_token() }}'
        //             },
        //             body: JSON.stringify(syncJob) // Contient maintenant le matricule
        //         });

        //         const result = await response.json();
        //         if (!response.ok) throw new Error(result.message || "Erreur envoi");

        //         savePendingSyncJob(result.batch);

        //         updateStatusUI("Attente validation Admin...");
        //         await surveillerLeBatch(result.batch.sync_uuid);

        //     } catch (error) {
        //         Swal.fire('Échec', error.message, 'error');
        //     } finally {
        //         window.syncRequestInFlight = false;
        //     }
        // }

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
                        if (!res.headers.get('content-type')?.includes('application/json')) {
                            await afficherErreurSynchronisation(new Error(
                                'Réponse serveur invalide. Les données locales sont conservées; réessayez.'
                            ), 'Suivi interrompu');
                            return;
                        }
                        if (!res.ok) {
                            if ([403, 404].includes(res.status)) {
                                const errorData = await res.json();
                                if (errorData.code === 'account_mismatch') {
                                    await afficherErreurSynchronisation(new Error(
                                        'La session serveur ne correspond pas au compte local. Reconnectez-vous avec ce matricule pour reprendre le suivi.'
                                    ), 'Suivi interrompu');
                                    return;
                                }
                                Swal.fire(
                                    'Suivi interrompu',
                                    errorData.message || 'Le serveur ne permet plus de suivre cette synchronisation. Les données locales sont conservées.',
                                    'warning'
                                );
                                return;
                            }
                            throw new Error(`HTTP ${res.status}`);
                        }

                        const data = await res.json();
                        lastPollingError = null;
                        const statut = data?.batch?.status || data?.status;

                        if (statut === 'valide' || statut === 'approved') {
                            await finaliserTout(data);
                            break;
                        }

                        if (statut === 'rejected') {
                            clearPendingSyncJob();
                            Swal.fire('Refusé', 'L\'administrateur a rejeté la demande.', 'error');
                            setTimeout(() => {
                                window.location.reload();
                            }, 2000);
                            break;
                        }
                    } catch (fetchError) {
                        console.error("Erreur polling:", fetchError);
                        if (fetchError.message !== lastPollingError) {
                            await afficherErreurSynchronisation(fetchError, 'Erreur de suivi de synchronisation');
                            lastPollingError = fetchError.message;
                        }
                    }

                    await new Promise(r => setTimeout(r, POLL_DELAY_MS));
                }
            } finally {
                window.batchStatusPolling = false;
            }
        }

        async function finaliserTout(serverData) {
            updateStatusUI("Mise à jour locale...");

            try {
                // await fetch("{{ route('pwa.lock-sync') }}", {
                //     method: 'POST',
                //     credentials: 'same-origin',
                //     headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json' }
                // });

                if (!serverData.data) {
                    throw new Error('Le serveur a validé le lot, mais n’a pas renvoyé les données à actualiser.');
                }

                await populateDatabase(serverData.data, {
                    replaceAll: false
                });
                const matricule = getMatricule();
                const authData = JSON.parse(localStorage.getItem(`auth_v1_${matricule}`) || 'null');
                if (authData && serverData.data.offline_access_until) {
                    authData.offline_access_until = serverData.data.offline_access_until;
                    authData.offline_last_seen_at = serverData.data.server_time;
                    localStorage.setItem(`auth_v1_${matricule}`, JSON.stringify(authData));
                }
                if (serverData.data.server_time) {
                    localStorage.setItem(`last_sync_${matricule}`, serverData.data.server_time);
                }

                clearPendingSyncJob();
                let auditPending = false;
                try {
                    await recordAgentActivity({
                        event: 'agent_sync_completed',
                        entity_type: 'sync_batch',
                        entity_uid: serverData.batch?.sync_uuid || null,
                        payload: { status: 'approved' }
                    });
                    await synchroniserEvenements(serverData.batch?.sync_uuid);
                } catch (auditError) {
                    auditPending = true;
                    console.error('Synchronisation métier terminée, journal d’audit encore en attente.', auditError);
                }
                Swal.fire({
                    icon: 'success',
                    title: auditPending ? 'Collectes confirmées' : 'Terminé !',
                    text: auditPending
                        ? 'Les collectes sont confirmées. Les événements d’audit seront renvoyés à la prochaine tentative.'
                        : 'Synchronisation réussie.',
                    timer: auditPending ? undefined : 2000,
                    showConfirmButton: auditPending,
                    confirmButtonText: 'Rester sur Sync'
                });

                if (!auditPending) {
                    setTimeout(() => {
                        window.location.href = "{{ route('pwa.index') }}";
                    }, 1500);
                }

            } catch (error) {
                console.error('Le lot est validé sur le serveur, mais la copie locale n’a pas été actualisée.', error);
                const result = await Swal.fire({
                    icon: 'warning',
                    title: 'Données confirmées sur le serveur',
                    text: `La copie de cet appareil n’a pas été actualisée. Le lot reste enregistré; réessayez la mise à jour locale. Détail : ${error?.message || 'erreur inconnue'}`,
                    showCancelButton: true,
                    confirmButtonText: 'Réessayer',
                    cancelButtonText: 'Plus tard'
                });
                if (result.isConfirmed) {
                    await finaliserTout(serverData);
                }
            }
        }

        // --- HELPERS ---
        function updateStatusUI(text) {
            const el = document.getElementById('swal-status');
            if (el) el.innerText = text;
            const fallback = document.getElementById('sync-status'); // Ton ancien texte dans le pied de page
            if (fallback) fallback.innerText = text;
        }

        function savePendingSyncJob(batch) {
            localStorage.setItem(getSyncKey(), JSON.stringify({
                ...batch,
                matricule: getMatricule()
            }));
        }

        function getPendingSyncJob() {
            const key = getSyncKey();
            const data = localStorage.getItem(key);
            if (data) return JSON.parse(data);

            const legacyData = localStorage.getItem('pending_sync_job');
            if (!legacyData) return null;

            const legacyJob = JSON.parse(legacyData);
            const matricule = getMatricule();
            const belongsToCurrentAgent = legacyJob.matricule === matricule ||
                String(legacyJob.sync_uuid || '').startsWith(`sync-${matricule}-`);
            if (!belongsToCurrentAgent) return null;

            const migratedJob = { ...legacyJob, matricule };
            localStorage.setItem(key, JSON.stringify(migratedJob));
            localStorage.removeItem('pending_sync_job');
            return migratedJob;
        }

        function clearPendingSyncJob() {
            localStorage.removeItem(getSyncKey());
        }

        async function synchroniserEvenements(syncUuid = null) {
            const database = getAgentDB();
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const pendingEvents = await database.activity_events
                .where('synced').equals(0)
                .sortBy('sequence');

            for (let index = 0; index < pendingEvents.length; index += 100) {
                const batch = pendingEvents.slice(index, index + 100);
                let response = await fetch("{{ route('pwa.activity-events') }}", {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfMeta?.content || ''
                    },
                    body: JSON.stringify({ events: batch, sync_uuid: syncUuid })
                });

                if (response.status === 419) {
                    const tokenResponse = await fetch('/refresh-csrf', {
                        credentials: 'same-origin',
                        cache: 'no-store'
                    });
                    if (!tokenResponse.ok) {
                        throw new Error('Session serveur expirée. Reconnectez-vous en ligne; les données locales sont conservées.');
                    }
                    const tokenData = await tokenResponse.json();
                    if (csrfMeta) csrfMeta.content = tokenData.token;
                    response = await fetch("{{ route('pwa.activity-events') }}", {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': tokenData.token
                        },
                        body: JSON.stringify({ events: batch, sync_uuid: syncUuid })
                    });
                }

                if (isLoginRedirect(response)) {
                    throw new Error('Session serveur expirée. Reconnectez-vous en ligne; les données locales sont conservées.');
                }
                if (response.status === 401) {
                    throw new Error('Session serveur expirée. Reconnectez-vous en ligne; les données locales sont conservées.');
                }
                if (!response.headers.get('content-type')?.includes('application/json')) {
                    throw new Error('Réponse serveur invalide. Reconnectez-vous en ligne; les données locales sont conservées.');
                }

                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Le journal d’audit n’a pas pu être synchronisé.');
                }

                const accepted = new Set(result.accepted_event_uuids || []);
                await database.transaction('rw', database.activity_events, async () => {
                    for (const event of batch) {
                        if (accepted.has(event.uuid)) {
                            await database.activity_events.update(event.uuid, {
                                synced: 1,
                                received_at: new Date().toISOString(),
                                sync_uuid: syncUuid
                            });
                        }
                    }
                });
                const matricule = getMatricule();
                const authData = JSON.parse(localStorage.getItem(`auth_v1_${matricule}`) || 'null');
                if (authData && result.offline_access_until) {
                    authData.offline_access_until = result.offline_access_until;
                    authData.offline_last_seen_at = result.server_time;
                    localStorage.setItem(`auth_v1_${matricule}`, JSON.stringify(authData));
                    localStorage.setItem(`last_sync_${matricule}`, result.server_time);
                }
            }

            await window.rafraichirResumeSync();
        }

        async function initialiserDonneesSiVide() {
            try {
                const database = getAgentDB();
                if (!database) return;
                await database.open();
                const clientCount = await database.clients.count();

                if (clientCount > 0) return;

                Swal.fire({
                    title: 'Initialisation',
                    text: 'Téléchargement des données...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const matricule = getMatricule();
                const res = await fetch(`{{ route('pwa.initial-data') }}?matricule=${encodeURIComponent(matricule)}&t=${Date.now()}`);
                if (isLoginRedirect(res)) {
                    await afficherErreurSynchronisation(new Error(
                        'Session serveur expirée. Reconnectez-vous en ligne pour charger les données initiales.'
                    ), 'Initialisation interrompue');
                    return;
                }
                if (res.status === 401) {
                    throw new Error('Session serveur expirée. Reconnectez-vous en ligne pour charger les données initiales.');
                }
                if (!res.ok) {
                    if (res.headers.get('content-type')?.includes('application/json')) {
                        const serverError = await res.json();
                        if (serverError.code === 'account_mismatch') {
                            throw new Error('La session serveur ne correspond pas au compte local. Reconnectez-vous avec ce matricule pour charger ses données.');
                        }
                        throw new Error(serverError.message || 'Les données initiales n’ont pas pu être chargées.');
                    }
                    throw new Error("Session expirée");
                }
                if (!res.headers.get('content-type')?.includes('application/json')) {
                    throw new Error("Réponse serveur invalide. Connectez-vous en ligne puis réessayez.");
                }

                const result = await res.json();
                if (result.success === false) {
                    throw new Error(result.message || "Les données initiales n’ont pas pu être chargées.");
                }
                console.log("Données initiales reçues:", result);

                const payload = result.data || result;

                // Enregistrement Agent
                const authData = JSON.parse(localStorage.getItem(`auth_v1_${matricule}`) || 'null');
                if (!authData || !payload.agent ||
                    Number(payload.agent.id) !== Number(authData.id) ||
                    String(payload.agent.matricule).toUpperCase() !== String(matricule).toUpperCase()) {
                    throw new Error('La session serveur ne correspond pas au compte local. Reconnectez-vous avec ce matricule pour charger ses données.');
                }
                if (authData && payload.agent) {
                    await database.agents.put({
                        id: Number(payload.agent.id),
                        nom: payload.agent.nom,
                        matricule: matricule,
                        pin_hash: authData.pin_hash,
                        synced: 0,
                        updated_at: new Date().toISOString()
                    });
                }
                // console.log("Données initiales reçues:", payload);
                // return
                await populateDatabase(payload);

                if (authData && result.offline_access_until) {
                    authData.offline_access_until = result.offline_access_until;
                    authData.offline_last_seen_at = result.server_time;
                    localStorage.setItem(`auth_v1_${matricule}`, JSON.stringify(authData));
                }
                localStorage.setItem(`last_sync_${matricule}`, result.server_time || new Date().toISOString());
                window.location.replace("{{ route('pwa.index') }}");

            } catch (e) {
                if (/session|reconnectez-vous en ligne/i.test(e.message)) {
                    await afficherErreurSynchronisation(e, 'Initialisation interrompue');
                    return;
                }
                await afficherErreurSynchronisation(e, 'Initialisation impossible');
            }
        }

        function verifierRepriseAuto() {
            const job = getPendingSyncJob();
            if (job && navigator.onLine) {
                surveillerLeBatch(job.sync_uuid);
            } else {
                initialiserDonneesSiVide();
            }
        }

        async function annulerAttenteBatch() {
            const job = getPendingSyncJob();
            if (job) {
                try {
                    const cancelUrl = `{{ route('pwa.sync-batches.cancel', ['syncUuid' => ':uuid']) }}`.replace(':uuid', job.sync_uuid);
                    const cancelUrlForAgent = `${cancelUrl}?matricule=${encodeURIComponent(getMatricule())}`;
                    let response = await fetch(cancelUrlForAgent, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        }
                    });
                    if (response.status === 419) {
                        const tokenResponse = await fetch('/refresh-csrf', {
                            credentials: 'same-origin',
                            cache: 'no-store'
                        });
                        if (!tokenResponse.ok) {
                            throw new Error('Session serveur expirée. Le suivi local est conservé.');
                        }
                        const tokenData = await tokenResponse.json();
                        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                        if (csrfMeta) csrfMeta.content = tokenData.token;
                        response = await fetch(cancelUrlForAgent, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': tokenData.token
                            }
                        });
                    }
                    if (isLoginRedirect(response)) {
                        await afficherErreurSynchronisation(new Error(
                            'Session serveur expirée. Reconnectez-vous en ligne pour annuler le suivi; il reste conservé localement.'
                        ), 'Annulation impossible');
                        return;
                    }
                    if (response.status === 401) {
                        await afficherErreurSynchronisation(new Error(
                            'Session serveur expirée. Reconnectez-vous en ligne pour annuler le suivi; il reste conservé localement.'
                        ), 'Annulation impossible');
                        return;
                    }
                    if (!response.headers.get('content-type')?.includes('application/json')) {
                        throw new Error('Réponse serveur invalide. Le suivi local est conservé.');
                    }
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        if (result.code === 'account_mismatch') {
                            throw new Error('La session serveur ne correspond pas au compte local. Reconnectez-vous avec ce matricule pour annuler le suivi.');
                        }
                        throw new Error(result.message || 'La synchronisation n’a pas pu être annulée.');
                    }
                } catch (error) {
                    await afficherErreurSynchronisation(error, 'Annulation impossible');
                    return;
                }
            }
            clearPendingSyncJob();
            location.reload();
        }

        async function renderSyncBatches() {
            const container = document.getElementById('sync-batches-container');
            const database = getAgentDB();
            if (!database) return;
            await database.open();
            // 1. Récupération des 5 derniers batchs depuis Dexie
            const batches = await database.sync_batches
                .orderBy('created_at')
                .reverse()
                .limit(5)
                .toArray();

            // 2. Si vide
            if (batches.length === 0) {
                container.innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                    <p class="small mb-0">Aucun historique récent trouvé.</p>
                </div>
            `;
                return;
            }

            // 3. Génération du HTML
            container.innerHTML = batches.map(batch => {
                // Logique des icônes et badges
                const isApproved = batch.status === 'approved';
                const isRejected = batch.status === 'rejected';

                const iconClass = isApproved ? 'bi-check-circle-fill text-success' :
                    isRejected ? 'bi-x-circle-fill text-danger' : 'bi-clock-history text-warning';

                const badgeClass = isApproved ? 'bg-success-subtle text-success' :
                    isRejected ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning';

                const statusText = isApproved ? 'Validé' : (isRejected ? 'Rejeté' : 'En attente');

                // Formats
                const date = new Date(batch.created_at).toLocaleString('fr-FR', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
                const montant = new Intl.NumberFormat('fr-FR').format(batch.total_montant);

                return `
                <div class="sync-batch-card d-flex align-items-center bg-white p-3 rounded-3 shadow-sm mb-2">
                    <i class="bi ${iconClass} fs-5 me-3"></i>
                    <div class="flex-grow-1">
                        <small class="text-muted d-block">${date}</small>
                        <span class="small text-dark fw-medium">
                            ${batch.nb_collectes} collectes - ${montant} FCFA
                        </span>
                    </div>
                    <span class="badge rounded-pill ${badgeClass}">${statusText}</span>
                </div>
            `;
            }).join('');
        }
        window.addEventListener('offline', renderSyncBatches);
    </script>
@endsection
