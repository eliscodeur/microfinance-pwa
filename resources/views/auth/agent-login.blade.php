<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <title>Connexion Agent - NANA Eco Consulting</title>

    <link rel="manifest" href="/pwa/manifest.json">
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bootstrap-icons.css') }}">
    <script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/crypto-js.min.js') }}"></script>
    <script src="{{ asset('js/bootstrap.bundle.min.js') }}" defer></script>

    <style>
        :root {
            --nna-blue: #0d6efd;
            --nna-bg: #f8f9fa;
        }

        body {
            background-color: var(--nna-bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }

        .login-card {
            border: none;
            border-radius: 24px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.08);
            transition: transform 0.2s;
        }

        .logo-icon {
            width: 75px;
            height: 75px;
            background: var(--nna-blue);
            color: white;
            border-radius: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2.2rem;
        }

        .form-control {
            border-radius: 14px;
            padding: 12px;
            border: 2px solid #edf0f5;
            background-color: #fcfdfe;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: var(--nna-blue);
            box-shadow: none;
            background-color: #fff;
        }

        .input-group-text {
            border-radius: 14px;
            border: 2px solid #edf0f5;
            background-color: #fcfdfe;
        }

        .btn-login {
            background-color: var(--nna-blue);
            border: none;
            border-radius: 14px;
            padding: 14px;
            font-weight: 700;
            transition: all 0.2s;
        }

        .btn-login:active {
            transform: scale(0.96);
        }

        #install-banner {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1050;
            background: linear-gradient(90deg, #1a56a6, #0d6efd);
            color: white;
            padding: 12px;
            font-size: 0.85rem;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .password-toggle {
            cursor: pointer;
            border-left: none !important;
        }

        @media (max-height: 650px) {
            body {
                align-items: flex-start;
                padding-top: 30px;
            }
        }
    </style>
</head>

<body>
    <div class="container my-auto" id="my-app-container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-6 col-lg-4">

                <div class="text-center mb-4">
                    <div class="logo-icon shadow-lg">
                        <i class="bi bi-person-badge"></i>
                    </div>
                    <h2 class="fw-extrabold text-dark mb-1">Espace Agent</h2>
                    <p class="text-muted small">NANA Eco Consulting - Gestion Tontine</p>
                </div>

                <div class="card login-card p-4">
                    <form id="pwa-login-form">
                        @csrf
                        <div id="error-alert" class="alert alert-danger d-none py-2 px-3 small rounded-3"></div>
                        <div class="alert alert-info py-2 px-3 small rounded-3" id="login-mode-message">
                            Après la première connexion, utilisez le PIN local jusqu’à l’expiration de son autorisation.
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Matricule Agent</label>
                            <div class="input-group">
                                <span class="input-group-text border-end-0 text-primary"><i
                                        class="bi bi-hash"></i></span>
                                <input type="text" id="username" name="username" class="form-control border-start-0"
                                    placeholder="Ex: NEC-00001" inputmode="text" required autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold text-secondary" id="password-label">PIN local ou mot de passe serveur</label>
                            <div class="input-group">
                                <span class="input-group-text border-end-0 text-primary"><i
                                        class="bi bi-lock"></i></span>
                                <input type="password" id="password" name="password"
                                    class="form-control border-start-0 border-end-0" placeholder="••••••••" required>
                                <span class="input-group-text bg-white password-toggle" onclick="togglePassword()">
                                    <i id="toggle-icon" class="bi bi-eye text-muted"></i>
                                </span>
                            </div>
                        </div>

                        <button type="submit" id="btn-submit"
                            class="btn btn-primary btn-login w-100 shadow d-flex justify-content-center align-items-center gap-2">
                            <span id="btn-text">Se connecter</span>
                            <div id="btn-spinner" class="spinner-border spinner-border-sm d-none" role="status"></div>
                            <i id="btn-icon" class="bi bi-arrow-right"></i>
                        </button>
                        <button type="button" id="btn-local-unlock" class="btn btn-outline-success w-100 mt-3 d-none">
                            <i class="bi bi-shield-lock me-2"></i>Déverrouiller avec mon PIN local
                        </button>
                        <button type="button" id="btn-server-login" class="btn btn-link w-100 mt-2 d-none">
                            Se connecter au serveur pour synchroniser
                        </button>
                    </form>
                </div>

                <p class="text-center mt-4 text-muted small">
                    v2.1.0 &bull; Mode Hors-ligne disponible
                </p>

            </div>
        </div>
    </div>
    <div class="modal fade" id="pinModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-body text-center p-4">
                    <i class="bi bi-shield-lock text-primary fs-1 mb-3"></i>
                    <h5 class="fw-bold">Sécurisez votre accès</h5>
                    <p class="text-muted small">Créez un code PIN à 4 chiffres pour vos collectes sur le terrain.</p>

                    <div class="mb-4">
                        <input type="password" id="new-pin" class="form-control form-control-lg text-center fw-bold"
                            placeholder="0 0 0 0" maxlength="4" inputmode="numeric"
                            style="letter-spacing: 1rem; border-radius: 12px; border: 2px solid #eee;">
                    </div>

                    <button type="button" id="confirm-pin-btn" class="btn btn-primary w-100 py-3 fw-bold"
                        style="border-radius: 12px;">
                        Confirmer et Synchroniser
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> -->
</body>

</html>
<script>
    // Force l'état initial dans l'historique dès le chargement de la page de connexion
    window.onload = function() {
        window.history.pushState(null, null, window.location.href);

        window.onpopstate = function() {
            // Si l'agent tente de reculer, on le pousse de force un coup en avant
            window.history.go(1);
        };
    };
</script>
<script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js').then(reg => {
            reg.addEventListener('updatefound', () => {
                const newWorker = reg.installing;
                newWorker.addEventListener('statechange', () => {
                    if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                        // Optionnel : afficher un message "Mise à jour disponible"
                        console.log("Nouvelle version dispo ! Rafraîchissez pour appliquer.");
                    }
                });
            });
        });
    }
</script>
<script src="{{ asset('js/dexie.js') }}"></script>

<script type="module">
    import {
        recordAgentActivity,
        getAgentLastSync
    } from '/js/db-manager.js';

    // Sel de sécurité pour le hachage
    const PIN_SALT = "NANA_SYSTEM_SECURE_2026";

    // --- INITIALISATION SÉCURISÉE DES MODAUX ---
    let pinModalInstance = null;

    document.addEventListener('DOMContentLoaded', () => {
        const modalEl = document.getElementById('pinModal');

        if (modalEl && typeof bootstrap !== 'undefined') {
            pinModalInstance = new bootstrap.Modal(modalEl, {
                backdrop: 'static', 
                keyboard: false
            });
        }
    });

    // Fonction pour afficher/masquer le mot de passe (Rattachée à window pour rester globale)
    window.togglePassword = function() {
        const passInput = document.getElementById('password');
        const icon = document.getElementById('toggle-icon');
        if (passInput.type === 'password') {
            passInput.type = 'text';
            icon.classList.replace('bi-eye', 'bi-eye-slash');
        } else {
            passInput.type = 'password';
            icon.classList.replace('bi-eye-slash', 'bi-eye');
        }
    };

    async function refreshToken() {
        try {
            const response = await fetch('/refresh-csrf');
            const data = await response.json();
            let meta = document.querySelector('meta[name="csrf-token"]');
            if (meta) {
                meta.setAttribute('content', data.token);
            }
            return data.token;
        } catch (e) {
            console.error("Échec du rafraîchissement CSRF", e);
        }
    }

    // Événement unique de soumission du formulaire
    const loginForm = document.getElementById('pwa-login-form');
    const matriculeInput = document.getElementById('username');
    const localUnlockButton = document.getElementById('btn-local-unlock');
    const serverLoginButton = document.getElementById('btn-server-login');
    const passwordInput = document.getElementById('password');
    const forceServerLogin = new URLSearchParams(window.location.search).get('mode') === 'server';
    let serverLoginRequested = false;
    const readLocalAuth = (matricule) => {
        const storedAuth = localStorage.getItem(`auth_v1_${matricule}`);
        if (!storedAuth) return null;
        try {
            return JSON.parse(storedAuth);
        } catch (error) {
            console.error('Le profil local est illisible; une reconnexion en ligne est requise.', error);
            return null;
        }
    };
    const getOfflineAccessExpiry = (localAuth, matricule) => {
        let expiresAt = Date.parse(localAuth?.offline_access_until || '');
        if (!Number.isFinite(expiresAt)) {
            const lastSyncAt = Date.parse(getAgentLastSync(matricule) || '');
            const now = Date.now();
            if (Number.isFinite(lastSyncAt) && now >= lastSyncAt && now - lastSyncAt <= 7 * 24 * 60 * 60 * 1000) {
                expiresAt = lastSyncAt + 7 * 24 * 60 * 60 * 1000;
            }
        }
        return expiresAt;
    };
    const getLoginSuccessTarget = (fallback) => {
        const requestedTarget = new URLSearchParams(window.location.search).get('return');
        if (requestedTarget) {
            try {
                const target = new URL(requestedTarget, window.location.origin);
                if (target.origin === window.location.origin &&
                    target.pathname.startsWith('/pwa/') &&
                    target.pathname !== '/pwa/login') {
                    return `${target.pathname}${target.search}${target.hash}`;
                }
            } catch (error) {
                console.warn('La destination de retour locale est invalide.', error);
            }
        }
        if (window.location.pathname.startsWith('/pwa/') &&
            window.location.pathname !== '/pwa/login') {
            return `${window.location.pathname}${window.location.search}${window.location.hash}`;
        }
        return fallback;
    };
    const refreshLoginModeMessage = () => {
        const matricule = matriculeInput.value.trim();
        const localAuth = readLocalAuth(matricule);
        const hasValidLocalAccess = localAuth?.pin_hash &&
            Date.now() <= getOfflineAccessExpiry(localAuth, matricule);
        const passwordLabel = document.getElementById('password-label');
        const modeMessage = document.getElementById('login-mode-message');

        if (serverLoginRequested) {
            passwordLabel.textContent = 'Mot de passe serveur';
            modeMessage.textContent = 'Connexion au serveur sélectionnée. Vos données locales restent disponibles.';
        } else if (hasValidLocalAccess) {
            passwordLabel.textContent = 'PIN local';
            modeMessage.textContent = forceServerLogin
                ? 'Accès local prioritaire : votre PIN fonctionne même sans réseau. La connexion serveur est disponible séparément pour synchroniser.'
                : 'Utilisez votre PIN local. L’accès fonctionne que le réseau soit disponible ou non.';
        } else {
            passwordLabel.textContent = 'Mot de passe serveur';
            modeMessage.textContent = localAuth?.pin_hash
                ? 'L’autorisation locale a expiré. Reconnectez-vous en ligne pour la renouveler.'
                : 'La première connexion doit être effectuée en ligne pour configurer le PIN local.';
        }
    };
    const refreshLocalUnlockButton = () => {
        const matricule = matriculeInput.value.trim();
        const localAuth = readLocalAuth(matricule);
        const hasValidLocalAccess = localAuth?.pin_hash &&
            Date.now() <= getOfflineAccessExpiry(localAuth, matricule);
        localUnlockButton.classList.toggle('d-none', !hasValidLocalAccess);
        serverLoginButton.classList.toggle('d-none', !hasValidLocalAccess);
        const submitText = document.getElementById('btn-text');
        if (submitText) {
            submitText.textContent = serverLoginRequested
                ? 'Se connecter au serveur'
                : hasValidLocalAccess
                    ? 'Déverrouiller avec mon PIN local'
                    : 'Se connecter';
        }
        serverLoginButton.textContent = serverLoginRequested
            ? 'Revenir à la connexion locale'
            : 'Se connecter au serveur pour synchroniser';
        refreshLoginModeMessage();
    };
    matriculeInput.addEventListener('input', () => {
        serverLoginRequested = false;
        refreshLocalUnlockButton();
    });
    const rememberedMatricule = sessionStorage.getItem('current_agent_matricule');
    if (rememberedMatricule) matriculeInput.value = rememberedMatricule;
    refreshLocalUnlockButton();

    serverLoginButton.addEventListener('click', () => {
        serverLoginRequested = !serverLoginRequested;
        passwordInput.value = '';
        refreshLocalUnlockButton();
        passwordInput.focus();
    });

    localUnlockButton.addEventListener('click', async () => {
        const matricule = matriculeInput.value.trim();
        const localAuth = readLocalAuth(matricule);
        const elements = {
            matricule,
            password: passwordInput.value,
            alertBox: document.getElementById('error-alert'),
            btn: document.getElementById('btn-local-unlock'),
            btnText: null,
            spinner: null,
            btnIcon: null
        };
        const setUIState = (loading) => {
            elements.btn.disabled = loading;
            if (loading) elements.alertBox.classList.add('d-none');
        };

        try {
            if (!localAuth?.pin_hash) throw new Error('Aucun accès local n’est configuré pour ce matricule.');
            await ouvrirSessionLocale(elements, localAuth, setUIState);
        } catch (error) {
            elements.alertBox.textContent = error.message;
            elements.alertBox.classList.remove('d-none');
            setUIState(false);
        }
    });

    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const elements = {
                matricule: document.getElementById('username').value.trim(),
                password: document.getElementById('password').value,
                alertBox: document.getElementById('error-alert'),
                btn: document.getElementById('btn-submit'),
                btnText: document.getElementById('btn-text'),
                spinner: document.getElementById('btn-spinner'),
                btnIcon: document.getElementById('btn-icon')
            };

            const setUIState = (loading, text = "Vérification...") => {
                if (elements.btn) elements.btn.disabled = loading;
                if (elements.btnText) elements.btnText.innerText = text;
                if (elements.spinner) elements.spinner.classList.toggle('d-none', !loading);
                if (elements.btnIcon) {
                    if (loading) elements.btnIcon.classList.add('d-none');
                    else elements.btnIcon.classList.remove('d-none');
                }
                if (loading && elements.alertBox) elements.alertBox.classList.add('d-none');
            };

            let serverStatus = null;
            let localAuth = null;
            let localAttempted = false;
            try {
                if (typeof CryptoJS === 'undefined') throw new Error(
                    "Erreur : Bibliothèque de sécurité manquante.");

                localAuth = readLocalAuth(elements.matricule);

                const localAccessValid = localAuth?.pin_hash &&
                    Date.now() <= getOfflineAccessExpiry(localAuth, elements.matricule);
                if (!serverLoginRequested && localAccessValid) {
                    localAttempted = true;
                    await ouvrirSessionLocale(elements, localAuth, setUIState);
                    return;
                }

                if (!navigator.onLine) {
                    if (!localAuth?.pin_hash) {
                        throw new Error("Une première connexion en ligne est nécessaire pour configurer cet appareil.");
                    }
                    localAttempted = true;
                    await ouvrirSessionLocale(elements, localAuth, setUIState);
                    return;
                }

                setUIState(true, "Vérification serveur...");

                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const response = await fetch("{{ route('agent.login.submit') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        username: elements.matricule,
                        password: elements.password
                    })
                });

                const data = await response.json();
                serverStatus = response.status;

                if (!response.ok) {
                    if (localAuth?.pin_hash) {
                        await recordAgentActivity({
                            event: 'agent_session_denied',
                            payload: { reason: 'server_authentication_rejected', http_status: response.status }
                        }, elements.matricule);
                    }
                    throw new Error(data.message || "Identifiants invalides.");
                }
                if (data.csrf_token) {
                    document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', data.csrf_token);
                }
                if (data.agent.actif == false) throw new Error("Votre compte a été révoqué");
                localStorage.removeItem(`pwa_account_revoked_${elements.matricule}`);
                data.agent.offline_access_until = data.offline_access_until;
                data.agent.offline_last_seen_at = data.server_time;

                const serverPinHash = data.agent.pin_hash;

                setUIState(false, "Se connecter");

                if (serverPinHash) {
                    // --- ÉTAPE : VÉRIFICATION DU PIN EXISTANT (Recovery) ---
                    const {
                        value: pinSaisi
                    } = await Swal.fire({
                        title: 'Vérification du code PIN',
                        text: 'Entrez votre PIN à 4 chiffres pour valider cet appareil.',
                        input: 'password',
                        inputAttributes: {
                            maxlength: 4,
                            inputmode: 'numeric',
                            pattern: '[0-9]*'
                        },
                        showCancelButton: true,
                        confirmButtonText: 'Valider',
                        cancelButtonText: 'Annuler',
                        allowOutsideClick: false
                    });

                    if (!pinSaisi) return;

                    const inputHash = CryptoJS.SHA256(pinSaisi + elements.matricule + PIN_SALT).toString();

                    if (inputHash === serverPinHash) {
                        setUIState(true, "Initialisation...");
                        return await finalizeLogin(null, data.agent, elements.matricule, data.token, true,
                            serverPinHash, setUIState);
                    } else {
                        await Swal.fire({
                            icon: 'error',
                            title: 'Code PIN incorrect',
                            text: 'Le code saisi ne correspond pas à celui enregistré sur votre compte.',
                            confirmButtonText: 'Réessayer'
                        });
                        return;
                    }

                } else {
                    // --- ÉTAPE : CRÉATION DU PREMIER PIN ---
                    const {
                        value: newPin,
                        isDismissed
                    } = await Swal.fire({
                        title: 'Nouveau Code PIN',
                        text: 'Choisissez 4 chiffres pour sécuriser vos collectes offline.',
                        input: 'password',
                        inputAttributes: {
                            maxlength: 4,
                            inputmode: 'numeric',
                            pattern: '[0-9]*',
                            autocomplete: 'new-password'
                        },
                        showCancelButton: true,
                        confirmButtonText: 'Enregistrer',
                        cancelButtonText: 'Annuler',
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#6c757d',
                        allowOutsideClick: false,
                        preConfirm: (v) => {
                            if (!/^\d{4}$/.test(v)) {
                                return Swal.showValidationMessage(
                                    'Veuillez saisir exactement 4 chiffres');
                            }
                            return v;
                        }
                    });

                    if (isDismissed) {
                        console.log("L'agent a annulé le changement de PIN.");
                        return;
                    }

                    if (newPin) {
                        setUIState(true, "Initialisation...");
                        return await finalizeLogin(newPin, data.agent, elements.matricule, data.token, false,
                            null, setUIState);
                    }
                }

            } catch (error) {
                if (!serverLoginRequested && !localAttempted && localAuth?.pin_hash &&
                    (!serverStatus || serverStatus >= 500)) {
                    try {
                        localAttempted = true;
                        await ouvrirSessionLocale(elements, localAuth, setUIState);
                        return;
                    } catch (localError) {
                        error = localError;
                    }
                }
                if (error.message.includes('CSRF') || error.message.includes('419')) {
                    await refreshToken();
                }
                if (elements.alertBox) {
                    elements.alertBox.textContent = error.message;
                    elements.alertBox.classList.remove('d-none');
                }
                setUIState(false, "Se connecter");
            }
        });
    }

    async function ouvrirSessionLocale(elements, localAuth, setUIState) {
        const now = Date.now();
        if (localStorage.getItem(`pwa_account_revoked_${elements.matricule}`) === 'true') {
            throw new Error("Ce compte a été désactivé lors d’une vérification en ligne. Contactez votre administrateur.");
        }
        let expiresAt = Date.parse(localAuth.offline_access_until || '');
        if (!Number.isFinite(expiresAt)) {
            const lastSyncAt = Date.parse(getAgentLastSync(elements.matricule) || '');
            if (Number.isFinite(lastSyncAt) && now >= lastSyncAt && now - lastSyncAt <= 7 * 24 * 60 * 60 * 1000) {
                expiresAt = lastSyncAt + 7 * 24 * 60 * 60 * 1000;
                localAuth.offline_access_until = new Date(expiresAt).toISOString();
            }
        }
        const lastSeenAt = Date.parse(localAuth.offline_last_seen_at || '');
        const attemptKey = `pwa_pin_attempts_${elements.matricule}`;
        const attempts = JSON.parse(localStorage.getItem(attemptKey) || '{"count":0}');

        if (attempts.blocked_until && attempts.blocked_until > now) {
            const minutes = Math.ceil((attempts.blocked_until - now) / 60000);
            throw new Error(`Trop de tentatives. Réessayez dans ${minutes} minute(s).`);
        }
        if (!Number.isFinite(expiresAt)) {
            throw new Error("Une connexion en ligne est nécessaire pour autoriser l’accès local.");
        }
        if (now > expiresAt) {
            await recordAgentActivity({
                event: 'agent_offline_session_expired',
                payload: { allowed_until: localAuth.offline_access_until }
            }, elements.matricule);
            throw new Error("L’autorisation hors ligne a expiré. Connectez-vous en ligne pour la renouveler.");
        }
        if (Number.isFinite(lastSeenAt) && now + 5 * 60 * 1000 < lastSeenAt) {
            throw new Error("La date de l’appareil semble incorrecte. Vérifiez-la puis reconnectez-vous en ligne.");
        }

        const inputHash = CryptoJS.SHA256(elements.password + elements.matricule + PIN_SALT).toString();
        if (inputHash !== localAuth.pin_hash) {
            const failedCount = (attempts.count || 0) + 1;
            const blockedUntil = failedCount >= 5 ? now + 2 * 60 * 1000 : null;
            localStorage.setItem(attemptKey, JSON.stringify({
                count: blockedUntil ? 0 : failedCount,
                blocked_until: blockedUntil
            }));
            await recordAgentActivity({
                event: 'agent_local_unlock_failed',
                payload: { attempts: failedCount }
            }, elements.matricule);
            throw new Error(blockedUntil
                ? "PIN incorrect. L’accès local est temporairement verrouillé pendant 2 minutes."
                : "PIN local incorrect.");
        }

        localStorage.removeItem(attemptKey);
        localAuth.offline_last_seen_at = new Date(now).toISOString();
        localStorage.setItem(`auth_v1_${elements.matricule}`, JSON.stringify(localAuth));
        sessionStorage.setItem('current_agent_matricule', elements.matricule);
        sessionStorage.setItem('pwa_auth_mode', 'local');
        await recordAgentActivity({
            event: 'agent_session_opened',
            connectivity: navigator.onLine ? 'online' : 'offline',
            payload: { auth_mode: 'local_pin' }
        }, elements.matricule);
        sessionStorage.setItem('session_active', 'true');
        sessionStorage.setItem('lastActivity', String(now));
        setUIState(true, "Accès autorisé...");
        window.location.href = getLoginSuccessTarget('/pwa/dashboard');
    }

    async function finalizeLogin(pin, authObj, matricule, token, isRecovery = false, existingHash = null, setUIState) {
        const agentKey = `auth_v1_${matricule}`;
        let finalHash = existingHash;

        if (!isRecovery) {
            setUIState(true, "Enregistrement du PIN...");
            finalHash = CryptoJS.SHA256(pin + matricule + PIN_SALT).toString();

            const pinResponse = await fetch("{{ route('pwa.pin.update') }}", {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    matricule: matricule,
                    pin_hash: finalHash
                })
            });
            if (pinResponse.redirected && new URL(pinResponse.url).pathname === '/agent/login') {
                throw new Error("La session serveur a expiré. Reconnectez-vous puis réessayez.");
            }
            if (!pinResponse.headers.get('content-type')?.includes('application/json')) {
                throw new Error("Réponse serveur invalide pendant l’enregistrement du PIN.");
            }
            const pinResult = await pinResponse.json();
            if (!pinResponse.ok || !pinResult.success) {
                throw new Error(pinResult.message || "Le PIN n’a pas pu être enregistré sur le serveur.");
            }
        }

        authObj.pin_hash = finalHash;

        setUIState(true, "Préparation du stockage local...");
        const storageManager = navigator.storage;
        if (storageManager?.persist) {
            localStorage.setItem('pwa_storage_persisted', 'pending');
            try {
                storageManager.persist()
                    .then((persisted) => {
                        localStorage.setItem('pwa_storage_persisted', persisted ? 'true' : 'false');
                    })
                    .catch((error) => {
                        console.warn('Le navigateur n’a pas confirmé le stockage persistant.', error);
                        localStorage.setItem('pwa_storage_persisted', 'false');
                    });
            } catch (error) {
                console.warn('Le navigateur n’a pas confirmé le stockage persistant.', error);
                localStorage.setItem('pwa_storage_persisted', 'false');
            }
        } else {
            localStorage.setItem('pwa_storage_persisted', 'false');
        }

        localStorage.setItem(agentKey, JSON.stringify(authObj));
        sessionStorage.setItem('current_agent_matricule', matricule);
        sessionStorage.setItem('pwa_auth_mode', 'server');
        setUIState(true, "Journalisation de la connexion...");
        await recordAgentActivity({
            event: 'agent_session_opened',
            connectivity: 'online',
            payload: { auth_mode: 'server_password' }
        }, matricule);
        sessionStorage.setItem('session_active', 'true');
        sessionStorage.setItem('lastActivity', String(Date.now()));

        if (token) {
            localStorage.setItem('auth_token', token);
        }
        setUIState(true, "Ouverture de votre espace...");
        if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
            navigator.serviceWorker.controller.postMessage({
                action: 'cachePrivatePages'
            });
        }
        window.location.href = getLoginSuccessTarget('/pwa/sync');
    }

    let deferredPrompt;

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        showInstallPromotion();
    });

    let isPromoting = false; // Flag global
    async function showInstallPromotion() {
        if (isPromoting) return; // Empêche l'affichage multiple
        isPromoting = true;
        const {
            isConfirmed
        } = await Swal.fire({
            title: 'Installation Requise',
            text: "Pour utiliser l'outil de collecte en mode sécurisé et hors-ligne, vous devez l'installer sur votre écran d'accueil.",
            icon: 'info',
            showCancelButton: false,
            confirmButtonText: 'Installer maintenant',
            confirmButtonColor: '#3085d6',
            allowOutsideClick: false,
            allowEscapeKey: false
        });

        if (isConfirmed && deferredPrompt) {
            // 1. On sauvegarde l'instance localement et on VIDE immédiatement la variable globale
            // Cela empêche toute autre fonction ou événement de ré-utiliser le même prompt
            const promptEvent = deferredPrompt;
            deferredPrompt = null;

            // 2. Déclencher le prompt natif
            promptEvent.prompt();

            // 3. Attendre le choix de l'agent
            const {
                outcome
            } = await promptEvent.userChoice;

            if (outcome === 'accepted') {
                console.log('L\'agent a installé la PWA');

                // SweetAlert de succès indiquant la marche à suivre
                Swal.fire({
                    title: 'Parfait !',
                    html: `L'application est installée.<br><br>
                        <div class="alert alert-warning text-start small mb-0">
                            <strong>Important :</strong> Vous pouvez maintenant <strong>fermer ce navigateur</strong> et ouvrir l'application directement depuis l'icône créée sur votre écran d'accueil.
                        </div>`,
                    icon: 'success',
                    showConfirmButton: true,
                    confirmButtonText: 'Compris',
                    allowOutsideClick: false
                });
            } else {
                // Si l'agent a refusé dans la boîte native du navigateur, on remet le prompt
                // et on relance l'alerte pour le forcer à accepter
                deferredPrompt = promptEvent;
                showInstallPromotion();
            }
        }
        isPromoting = false;
    }

    window.addEventListener('appinstalled', (evt) => {
        // L'application a été installée avec succès !

        deferredPrompt = null;
        // Option 1 : Modifier le DOM pour afficher un message d'instruction clair
        const container = document.getElementById(
        'my-app-container'); // Assurez-vous d'avoir un conteneur principal avec cet ID
        if (container) {
            container.innerHTML = `
                <div class="text-center py-5 px-3">
                    <div class="mb-4">
                        <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                    </div>
                    <h3 class="fw-bold text-dark">Installation réussie !</h3>
                    <p class="text-muted my-3">
                        L'application est maintenant disponible sur votre écran d'accueil.
                    </p>
                    <div class="alert alert-info small shadow-sm" style="border-radius: 15px;">
                        <strong>Action requise :</strong> Vous pouvez maintenant <strong>quitter et fermer cet onglet</strong> de votre navigateur, puis lancer l'application directement depuis l'icône installée sur votre téléphone.
                    </div>
                </div>
            `;
        }
    });
</script>
</body>

</html>
