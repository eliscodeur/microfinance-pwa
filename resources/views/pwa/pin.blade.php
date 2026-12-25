@extends('pwa.layouts.app')
@section('header')
    <div class="d-flex align-items-center w-100 bg-white py-1">
        <button type="button" onclick="toggleSidebar()" class="btn btn-link text-dark p-0 me-3 border-0"
                aria-label="Ouvrir le menu">
            <i class="bi bi-list fs-3" aria-hidden="true"></i>
        </button>
        <div class="flex-grow-1">
            <span class="fw-bold fs-5" style="color:var(--nana-blue)">Sécurité</span>
        </div>
    </div>
@endsection
@section('content')
<style>
    .pin-page {
        max-width: 620px;
        padding-bottom: max(2rem, env(safe-area-inset-bottom));
    }

    .pin-page__intro {
        color: #64736f;
        font-size: .92rem;
        line-height: 1.55;
    }

    .pin-page__card {
        border: 1px solid #e5ecea;
        border-radius: 20px;
    }

    .pin-page__field label {
        color: #394a46;
        font-size: .88rem;
        font-weight: 700;
    }

    .pin-page__input {
        min-height: 54px;
        border: 1px solid #dce5e3;
        border-radius: 13px;
        background: #fbfcfc;
        font-size: 1.15rem;
        letter-spacing: .45rem;
    }

    .pin-page__input:focus {
        border-color: var(--nana-blue, #134e5e);
        background: #fff;
        box-shadow: 0 0 0 .2rem rgba(19, 78, 94, .12);
    }

    .pin-page__notice {
        color: #52635e;
        background: #f1f6f4;
        border: 1px solid #e0ebe6;
        border-radius: 12px;
        font-size: .85rem;
        line-height: 1.5;
    }

    .pin-page__submit {
        min-height: 54px;
        border: 0;
        border-radius: 13px;
        background: var(--nana-blue, #134e5e);
    }

    .pin-page__submit:hover,
    .pin-page__submit:focus {
        background: #0e414e;
    }
</style>

<div class="container pin-page py-4">
    <div class="mb-4">
        <div class="d-flex align-items-center gap-3 mb-2">
            <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                  style="width:48px;height:48px;background:#e8f0f1;color:var(--nana-blue)">
                <i class="bi bi-shield-lock fs-4" aria-hidden="true"></i>
            </span>
            <div>
                <h1 class="h4 fw-bold mb-1" style="color:var(--nana-blue)">Modifier mon PIN</h1>
                <p class="pin-page__intro mb-0">Choisissez un nouveau code à 4 chiffres pour protéger votre accès.</p>
            </div>
        </div>
    </div>

    <div class="card pin-page__card shadow-sm p-3 p-sm-4">
        <form id="pin-change-form" novalidate>
            <div class="pin-page__field mb-4">
                <label for="old-pin" class="form-label mb-2">Ancien code PIN</label>
                <input type="password" id="old-pin" class="form-control pin-page__input text-center"
                       inputmode="numeric" pattern="[0-9]{4}" maxlength="4" minlength="4"
                       autocomplete="current-password" aria-describedby="pin-format-help" required>
            </div>

            <div class="pin-page__field mb-4">
                <label for="new-pin" class="form-label mb-2">Nouveau code PIN</label>
                <input type="password" id="new-pin" class="form-control pin-page__input text-center"
                       inputmode="numeric" pattern="[0-9]{4}" maxlength="4" minlength="4"
                       autocomplete="new-password" aria-describedby="pin-format-help" required>
            </div>

            <div class="pin-page__field mb-4">
                <label for="confirm-pin" class="form-label mb-2">Confirmer le nouveau PIN</label>
                <input type="password" id="confirm-pin" class="form-control pin-page__input text-center"
                       inputmode="numeric" pattern="[0-9]{4}" maxlength="4" minlength="4"
                       autocomplete="new-password" aria-describedby="pin-format-help" required>
            </div>
            <p id="pin-format-help" class="small text-muted mb-4">Utilisez uniquement des chiffres, sans espace.</p>

            <button type="submit" class="btn btn-primary pin-page__submit w-100 fw-bold shadow-sm">
                <i class="bi bi-check2-circle me-2" aria-hidden="true"></i>Enregistrer le nouveau PIN
            </button>
        </form>

        <div class="pin-page__notice d-flex align-items-start gap-2 p-3 mt-4" role="note">
            <i class="bi bi-cloud-arrow-up mt-1" aria-hidden="true"></i>
            <span>Le PIN est enregistré sur cet appareil et sera transmis au serveur lors de votre prochaine synchronisation.</span>
        </div>

        <div class="text-center mt-4">
            <a href="{{ route('pwa.index') }}" class="text-decoration-none small fw-semibold"
               style="color:var(--nana-blue)">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Retour au tableau de bord
            </a>
        </div>
    </div>
</div>

<script type="module">
    import { getAgentDB, getCurrentAgentMatricule } from '/js/db-manager.js';

    // Rendre la fonction accessible globalement
    window.validerChangementPIN = async () => {
        const oldPin = document.getElementById('old-pin').value;
        const newPin = document.getElementById('new-pin').value;
        const confirmPin = document.getElementById('confirm-pin').value;
        const matricule = getCurrentAgentMatricule();
        const PIN_SALT = "NANA_SYSTEM_SECURE_2026";

        const notifierErreur = (message) => {
            // Force l'arrêt de n'importe quel loader en cours
            Swal.hideLoading(); 
            
            Swal.fire({
                icon: 'error',
                title: 'Oups...',
                text: message,
                confirmButtonText: 'D’accord',
                showConfirmButton: true,
                confirmButtonColor: '#0d6efd',
                allowOutsideClick: true,
                showClass: { popup: 'animate__animated animate__bounceIn' }
            });
        };

        // 1. Validations de base
        if (!oldPin || !newPin || !confirmPin) return notifierErreur("Veuillez remplir tous les champs.");
        if (!/^\d{4}$/.test(oldPin)) return notifierErreur("L'ancien PIN doit comporter 4 chiffres.");
        if (!/^\d{4}$/.test(newPin)) return notifierErreur("Le nouveau PIN doit comporter exactement 4 chiffres.");
        if (newPin !== confirmPin) return notifierErreur("Les nouveaux codes PIN ne correspondent pas.");
        if (oldPin === newPin) return notifierErreur("Le nouveau PIN doit être différent de l'ancien.");

        try {
            Swal.fire({
                title: 'Traitement...',
                allowOutsideClick: false,
                didOpen: () => { 
                    Swal.showLoading(); 
                }
            });

            const activeDB = getAgentDB();
            const agentKey = `auth_v1_${matricule}`;
            let authObj = JSON.parse(localStorage.getItem(agentKey));

            if (!authObj) {
                return notifierErreur("Session introuvable. Reconnectez-vous.");
            }
            
            // 2. Vérification de l'ancien PIN
            const oldHashSaisi = CryptoJS.SHA256(oldPin + matricule + PIN_SALT).toString();
            
            if (authObj.pin_hash !== oldHashSaisi) {
                return notifierErreur("L'ancien code PIN est incorrect.");
            }

            // 3. Génération du nouveau Hash
            const newHash = CryptoJS.SHA256(newPin + matricule + PIN_SALT).toString();

            // 4. Mise à jour dans Dexie
            const updateCount = await activeDB.agents.where('matricule').equals(matricule).modify({
                pin_hash: newHash,
                synced: 0, 
                updated_at: new Date().toISOString()
            });

            if (updateCount === 0) throw new Error("Agent non trouvé");

            // 5. Mise à jour Session
            authObj.pin_hash = newHash;
            localStorage.setItem(agentKey, JSON.stringify(authObj));

            // --- SUCCÈS ---
            Swal.fire({
                icon: 'success',
                title: 'Mis à jour !',
                text: 'Votre code PIN a été modifié sur cet appareil. Il sera transmis au serveur lors de la prochaine synchronisation.',
                showConfirmButton: true,
                confirmButtonText: 'Continuer',
                confirmButtonColor: '#198754',
                timer: 3000,
                timerProgressBar: true
            });

            document.getElementById('old-pin').value = "";
            document.getElementById('new-pin').value = "";
            document.getElementById('confirm-pin').value = "";

        } catch (error) {
            console.error('Échec de la mise à jour locale du PIN.', error);
            return notifierErreur("Erreur lors de la sauvegarde locale.");
        }
    };

    document.getElementById('pin-change-form').addEventListener('submit', (event) => {
        event.preventDefault();
        window.validerChangementPIN();
    });
</script>
@endsection