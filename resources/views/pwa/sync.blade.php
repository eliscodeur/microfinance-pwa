@extends('pwa.layouts.app')

@section('header')
    <div class="d-flex align-items-center w-100 bg-white py-1">
        <button type="button" onclick="toggleSidebar()" class="btn btn-link text-dark p-0 me-3 border-0" aria-label="Menu">
            <i class="bi bi-list fs-3"></i>
        </button>
        <span class="fw-bold fs-5 text-primary">Synchronisation</span>
    </div>
@endsection

@section('content')
    <div class="container-fluid px-3 pt-2" style="background-color: #f8f9fa; min-height: 100vh; padding-bottom: 155px !important;">

        <div class="card shadow-sm border-0 mb-3" style="border-radius: 16px;">
            <div class="card-body p-3">
                {{-- En-tête de carte en ligne (row) : icône + titre à gauche, badge réseau à droite --}}
                <div class="row align-items-center g-2 pb-3 mb-2 border-bottom">
                    <div class="col-auto">
                        <div class="icon-box bg-primary-subtle rounded-3 p-2 text-primary d-flex align-items-center justify-content-center"
                            style="width: 42px; height: 42px;">
                            <i class="bi bi-cloud-upload-fill fs-5"></i>
                        </div>
                    </div>
                    <div class="col min-w-0">
                        <h6 class="fw-bold mb-0 text-dark text-truncate">Envoi local</h6>
                        <small class="text-muted d-block text-truncate">Données sur l'appareil</small>
                    </div>
                    <div class="col-auto">
                        <span id="network-status-badge"
                            class="badge rounded-pill px-2 py-1 border transition-status d-inline-flex align-items-center gap-1"
                            style="font-size: 0.72rem; background-color: #f8f9fa; color: #495057; border-color: #dee2e6;">
                            <i class="bi bi-circle-fill" style="font-size: 0.45rem;"></i>
                            <span id="network-status-text">Vérification...</span>
                        </span>
                    </div>
                </div>

                <div class="sync-list">
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-secondary small">Nouveaux Cycles</span>
                        <span id="count-cycles"
                            class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1 fw-bold shimmer-loading">0</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-secondary small">Collectes réalisées</span>
                        <span id="count-collectes"
                            class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1 fw-bold shimmer-loading">0</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-3">
                        <span class="fw-bold text-dark small">Montant total</span>
                        <span id="total-amount" class="fw-bold text-primary mb-0 shimmer-loading"
                            style="font-size: 1.15rem;">0 FCFA</span>
                    </div>
                </div>

                <p id="offline-access-message" class="small text-muted mt-3 mb-0"></p>
                <div id="storage-warning" class="alert alert-warning small mt-2 mb-0 py-2 px-3 d-none">
                    Le navigateur ne garantit pas la conservation de ces données. Ne videz pas les données du site avant leur synchronisation.
                </div>
            </div>
        </div>

        @if (session('pending_batch'))
            <div class="alert alert-warning border-0 shadow-sm d-flex align-items-start py-2 px-3 mb-3" style="border-radius: 12px;">
                <i class="bi bi-clock-history text-warning fs-5 me-2 mt-1"></i>
                <div>
                    <strong class="d-block text-dark small">En attente de validation</strong>
                    <span class="small text-muted">L'administrateur vérifie actuellement votre dernier envoi.</span>
                </div>
            </div>
        @endif

        <div class="mt-3">
            <h6 class="text-uppercase text-muted fw-bold mb-2" style="font-size: 0.72rem; letter-spacing: 0.8px;">
                Derniers envois
            </h6>
            <div id="sync-batches-container">
                <div class="text-center py-3 text-muted small">Chargement de l’historique local…</div>
            </div>
        </div>
    </div>

    {{-- Barre d'action fixe au-dessus de la barre de navigation du bas --}}
    <div class="bg-white border-top px-3 py-2 shadow-sm" style="position: fixed; bottom: 58px; left: 0; right: 0; z-index: 1030;">
        <button id="btn-sync" class="btn btn-success w-100 py-2 fw-bold" style="border-radius: 12px; font-size: 0.9rem;">
            <i class="bi bi-cloud-arrow-up-fill me-2"></i> SYNCHRONISER MAINTENANT
        </button>
    </div>

    <style>
        body {
            padding-bottom: 70px;
        }

        .transition-status {
            transition: all 0.25s ease-in-out;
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
    </style>

    <script>
        async function updateNetworkStatus() {
            const badge = document.getElementById('network-status-badge');
            const text = document.getElementById('network-status-text');
            const btnSync = document.getElementById('btn-sync');

            if (!badge || !text) return;

            const isSystemOnline = navigator.onLine;
            let isActuallyOnline = isSystemOnline;
            if (isSystemOnline) {
                try {
                    const response = await fetch('/api/ping?t=' + Date.now(), {
                        method: 'HEAD',
                        signal: AbortSignal.timeout(2000)
                    });
                    isActuallyOnline = response.ok;
                } catch (e) {
                    isActuallyOnline = false;
                }
            }

            if (isActuallyOnline) {
                badge.className = "badge rounded-pill px-2 py-1 border transition-status d-inline-flex align-items-center gap-1 bg-online";
                text.innerText = "En ligne";
                if (btnSync) {
                    btnSync.disabled = false;
                    btnSync.className = "btn btn-success w-100 py-2 fw-bold";
                    btnSync.style.borderRadius = "12px";
                    btnSync.style.fontSize = "0.9rem";
                    btnSync.innerHTML = `<i class="bi bi-cloud-arrow-up-fill me-2"></i> SYNCHRONISER MAINTENANT`;
                }
            } else {
                badge.className = "badge rounded-pill px-2 py-1 border transition-status d-inline-flex align-items-center gap-1 bg-offline";
                text.innerText = isSystemOnline ? "Réseau limité" : "Hors-ligne";
                if (btnSync) {
                    btnSync.disabled = true;
                    btnSync.className = "btn btn-secondary w-100 py-2 fw-bold";
                    btnSync.style.borderRadius = "12px";
                    btnSync.style.fontSize = "0.9rem";
                    btnSync.innerHTML = `<i class="bi bi-wifi-off me-2"></i> HORS CONNEXION`;
                }
            }
        }

        window.addEventListener('online', updateNetworkStatus);
        window.addEventListener('offline', updateNetworkStatus);
        setInterval(updateNetworkStatus, 3000);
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
        let swalLoader = null;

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

                if (!response.ok) {
                    if (result.code === 'account_mismatch') {
                        throw new Error('La session serveur ne correspond pas au compte local. Reconnectez-vous avec ce matricule pour synchroniser.');
                    }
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
                await afficherErreurSynchronisation(error, 'Synchronisation bloquée');
            } finally {
                window.syncRequestInFlight = false;
            }
        }

        async function surveillerLeBatch(uuid) {
            if (window.batchStatusPolling) return;
            window.batchStatusPolling = true;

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
                    } catch (pollErr) {
                        lastPollingError = pollErr;
                        await new Promise(r => setTimeout(r, POLL_DELAY_MS));
                        continue;
                    }

                    await new Promise(r => setTimeout(r, POLL_DELAY_MS));
                }
            } finally {
                window.batchStatusPolling = false;
            }
        }
    </script>
@endsection
