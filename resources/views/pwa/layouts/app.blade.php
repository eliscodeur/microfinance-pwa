<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#134E5E">

    <title>Nana Eco Consulting</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="manifest" href="{{ asset('pwa/manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192x192.png') }}">
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('css/animate.min.css') }}">
    <script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/crypto-js.min.js') }}"></script>
    <script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/dexie.js') }}"></script>
    <script src="{{ asset('js/bootstrap.bundle.min.js') }}" defer></script>

    <style>
        :root {
            --nana-blue: #134E5E;
            /* Bleu du logo */
            --nana-green: #78B13F;
            /* Vert du logo */
            --nana-bg: #F4F7F6;
            /* Fond de l'app */
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--nana-bg);
            /* On laisse la place pour le header fixe et la nav basse */
            padding-top: 70px !important;
            padding-bottom: 90px !important;
            min-height: 100vh;
            overscroll-behavior-y: contain;
        }

        /* --- HEADER FIXE --- */
        .pwa-header {
            position: fixed !important;
            top: 0;
            left: 0;
            right: 0;
            height: 65px;
            background-color: #ffffff;
            border-bottom: 2px solid var(--nana-blue);
            z-index: 1050;
            display: flex;
            align-items: center;
            padding: 0 15px;
            padding-top: env(safe-area-inset-top);
            /* Support encoches iPhone */
        }

        .logo-container {
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .logo-img {
            max-height: 100%;
            max-width: 100%;
            object-fit: contain;
        }

        .brand-text {
            color: var(--nana-blue);
            font-weight: 800;
            font-size: 1.2rem;
            margin-left: 8px;
            letter-spacing: -0.5px;
        }

        .brand-subtext {
            color: #050505;
        }

        /* --- AVATAR AGENT ROND --- */
        .agent-avatar-circle {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid var(--nana-blue);
            background-color: #eee;
            margin-left: 12px;
        }

        .agent-avatar-circle img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* --- UTILITAIRES --- */
        .animate-pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: .4;
            }
        }
    </style>
</head>

<body>
    @include('pwa.partials.sidebar')
    <header class="pwa-header shadow-sm">
        @yield('header')
    </header>

    <main>
        @yield('content')
    </main>

    @include('pwa.partials.bottom-nav')

    <script>
        // --- GESTION DE LA SESSION ET PHOTOS ---
        (function() {
            const sessionActive = sessionStorage.getItem('session_active');
            const styleBlock = document.createElement('style');
            styleBlock.innerHTML = 'html { display: none !important; }';
            document.head.appendChild(styleBlock);
            if (sessionActive !== 'true') {
                document.documentElement.style.display = 'none'; // Cache instantanément toute la page
                window.location.replace("{{ route('pwa.login', ['return' => request()->fullUrl()]) }}");
                return;
            }
            styleBlock.remove();
            const matricule = sessionStorage.getItem('current_agent_matricule');
            const auth = "auth_v1_" + matricule;
            const authAgent = JSON.parse(localStorage.getItem(auth) || 'null');
            if (!authAgent) {
                document.documentElement.style.display = 'none';
                window.location.replace("{{ route('pwa.login', ['return' => request()->fullUrl()]) }}");
                return;
            }

            const nom = (authAgent.nom || '').toUpperCase();
            const nameEl = document.getElementById('agent');
            if (nameEl) {
                nameEl.innerText = `${nom}`.trim();
            }
            const elPhoto = document.getElementById('agent-photo');

          
            const baseUrl = window.location.origin;
            const defaultAvatar = baseUrl + '/images/default-avatar.png';

           
            if (elPhoto) {
                if (authAgent.photo && authAgent.photo.trim() !== "") {
                    const photoPath = authAgent.photo.startsWith('/') ? authAgent.photo : '/' + authAgent.photo;
                    elPhoto.src = baseUrl + '/storage/' + photoPath;

                    elPhoto.onerror = function() {
                        if (this.src !== defaultAvatar) {
                            this.src = defaultAvatar;
                        }
                        this.onerror = null;
                    };
                } else {
                    elPhoto.src = defaultAvatar;
                }
            }

            // Redirection si synchro interrompue
            const pendingSync = localStorage.getItem(`pending_sync_job_${matricule}`);
            if (pendingSync && window.location.pathname !== "{{ route('pwa.sync', [], false) }}") {
                window.location.replace("{{ route('pwa.sync') }}?resume=1");
            }
        })();

        function deconnexion() {
           
            if (typeof toggleSidebar === 'function') {
                toggleSidebar();
            }

            Swal.fire({
                title: 'Déconnexion',
                text: 'Voulez-vous vraiment vous déconnecter de votre espace terrain ?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Oui, me déconnecter',
                cancelButtonText: 'Annuler',
                reverseButtons: true
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const matricule = sessionStorage.getItem('current_agent_matricule');
                    try {
                        if (window.recordPwaActivity) {
                            await window.recordPwaActivity({
                                event: 'agent_session_closed',
                                payload: { reason: 'manual_logout' }
                            }, matricule);
                        }
                    } catch (error) {
                        console.error('Échec de journalisation de la déconnexion locale.', error);
                    }
                    sessionStorage.setItem('session_active', 'false');
                    sessionStorage.removeItem('current_agent_matricule');
                    sessionStorage.removeItem('pwa_auth_mode');
                    sessionStorage.clear();
                    window.location.replace("{{ route('pwa.login') }}");
                }
            });
        }

        // Fonction de vérification stricte
        async function verifierStatutAgentForce() {
            const matricule = sessionStorage.getItem('current_agent_matricule');
            if (!matricule || sessionStorage.getItem('pwa_auth_mode') !== 'server') return;

            try {
                // On appelle ta route protégée par le middleware
                const response = await fetch(`/pwa/check-status/${matricule}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
                const data = await response.json();

                if (data.actif === false) {
                    const currentMatricule = sessionStorage.getItem("current_agent_matricule");
                    localStorage.setItem(`pwa_account_revoked_${currentMatricule}`, 'true');
                    sessionStorage.setItem("session_active", "false");
                    if (window.recordPwaActivity) {
                        await window.recordPwaActivity({
                            event: 'agent_session_denied',
                            payload: { reason: 'account_deactivated' }
                        }, currentMatricule);
                    }
                    await Swal.fire({
                        title: 'Accès suspendu',
                        text: 'Votre compte a été désactivé. Les collectes en attente restent conservées sur cet appareil.',
                        icon: 'error',
                        confirmButtonText: 'Continuer'
                    });
                    window.location.replace("{{ route('pwa.login') }}");
                }
            } catch (error) {
                console.error("Impossible de vérifier le statut (serveur injoignable)");
            }
        }
        // --- SÉCURITÉ (Production uniquement) ---
        // @if (config('app.env') === 'production')
        //     document.addEventListener('contextmenu', e => e.preventDefault());
        //     document.addEventListener('keydown', e => {
        //         if (e.keyCode === 123 || (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.keyCode === 74))) {
        //             e.preventDefault();
        //             alert("Accès restreint.");
        //         }
        //     });
        // @endif
    </script>

    <script>
       
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', async () => {
                try {
                    if (!navigator.serviceWorker.controller) {
                        await navigator.serviceWorker.register('/sw.js');
                    }

                    const reg = await navigator.serviceWorker.ready;
                    if (navigator.onLine && reg.active) {
                        reg.active.postMessage({ action: 'cachePrivatePages' });
                    }
                } catch (err) {
                    console.error("Erreur SW:", err);
                }
            });
        }
        let sidebarPageScrollY = 0;
        function toggleSidebar() {
            const sidebar = document.getElementById('pwa-sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const body = document.body;

            if (sidebar.style.left === '0px') {
                sidebar.style.left = '-280px';
                overlay.style.display = 'none';
                body.style.position = '';
                body.style.top = '';
                body.style.left = '';
                body.style.right = '';
                body.style.width = '';
                body.style.overflow = '';
                window.scrollTo(0, sidebarPageScrollY);
            } else {
                sidebarPageScrollY = window.scrollY;
                body.style.position = 'fixed';
                body.style.top = `-${sidebarPageScrollY}px`;
                body.style.left = '0';
                body.style.right = '0';
                body.style.width = '100%';
                body.style.overflow = 'hidden';
                sidebar.style.left = '0px';
                overlay.style.display = 'block';
            }
        }
        const SESSION_TIMEOUT = 5 * 60 * 1000;
        let sessionLockInProgress = false;

        async function checkSession() {
            if (sessionStorage.getItem('session_active') !== 'true' || sessionLockInProgress) return;
            const lastActivity = sessionStorage.getItem('lastActivity');
            const now = Date.now();
            const matricule = sessionStorage.getItem('current_agent_matricule');
            let authData = null;
            try {
                authData = JSON.parse(localStorage.getItem(`auth_v1_${matricule}`) || 'null');
            } catch (error) {
                console.error('Les données d’accès local sont illisibles.', error);
            }
            let offlineAccessUntil = Date.parse(authData?.offline_access_until || '');
            if (!Number.isFinite(offlineAccessUntil)) {
                const lastSyncAt = Date.parse(localStorage.getItem(`last_sync_${matricule}`) || '');
                if (Number.isFinite(lastSyncAt) && now >= lastSyncAt &&
                    now - lastSyncAt <= 7 * 24 * 60 * 60 * 1000) {
                    offlineAccessUntil = lastSyncAt + 7 * 24 * 60 * 60 * 1000;
                }
            }
            const lastSeenAt = Date.parse(authData?.offline_last_seen_at || '');

            if (!Number.isFinite(offlineAccessUntil) || now > offlineAccessUntil ||
                (Number.isFinite(lastSeenAt) && now + 5 * 60 * 1000 < lastSeenAt)) {
                sessionLockInProgress = true;
                sessionStorage.setItem('session_active', 'false');
                window.location.replace("{{ route('pwa.login', ['return' => request()->fullUrl()]) }}");
                return;
            }

            if (lastActivity && now - Number(lastActivity) > SESSION_TIMEOUT) {
                sessionLockInProgress = true;
                sessionStorage.setItem('session_active', 'false');
                // try {
                //     if (window.recordPwaActivity) {
                //         await window.recordPwaActivity({
                //             event: 'agent_session_locked',
                //             payload: { reason: 'inactivity' }
                //         });
                //     }
                // } catch (error) {
                //     console.error('Échec de journalisation du verrouillage local.', error);
                // }
                window.location.replace("{{ route('pwa.login', ['return' => request()->fullUrl()]) }}");
            }
        }

        // Vérifier à chaque clic sur l'application
        document.addEventListener('click', () => {
            if (sessionStorage.getItem('session_active') === 'true') {
                sessionStorage.setItem('lastActivity', String(Date.now()));
            }
        });
        document.addEventListener('keydown', () => {
            if (sessionStorage.getItem('session_active') === 'true') {
                sessionStorage.setItem('lastActivity', String(Date.now()));
            }
        });
        document.addEventListener('touchstart', () => {
            if (sessionStorage.getItem('session_active') === 'true') {
                sessionStorage.setItem('lastActivity', String(Date.now()));
            }
        }, { passive: true });

        checkSession();
        window.addEventListener('focus', checkSession);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) checkSession();
        });
        setInterval(checkSession, 30000);

    </script>
    <script type="module">
        import { recordAgentActivity } from '/js/db-manager.js';

        window.recordPwaActivity = recordAgentActivity;
        // window.addEventListener('offline', () => {
        //     recordAgentActivity({
        //         event: 'agent_connectivity_changed',
        //         connectivity: 'offline',
        //         payload: { state: 'offline' }
        //     }).catch(error => console.error('Échec de journalisation du mode hors ligne.', error));
        // });
        window.addEventListener('online', () => {
            // recordAgentActivity({
            //     event: 'agent_connectivity_changed',
            //     connectivity: 'online',
            //     payload: { state: 'online' }
            // }).catch(error => console.error('Échec de journalisation du retour en ligne.', error));
            verifierStatutAgentForce();
        });
    </script>
</body>

</html>
