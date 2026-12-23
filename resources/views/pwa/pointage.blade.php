@extends('pwa.layouts.app')

@section('header')
<style>
    .header-pointage-title {
        min-width: 0;
        font-size: 1rem;
        font-weight: 700;
        color: #212529;
    }

    .header-pointage-details {
        min-width: 0;
    }

    .header-pointage-back {
        width: 42px;
        height: 42px;
        flex: 0 0 42px;
        border-radius: 14px;
        color: var(--nana-blue, #134e5e);
    }

    .header-pointage-back:focus-visible,
    #zone-action button:focus-visible,
    #zone-action a:focus-visible {
        outline: 3px solid rgba(19, 78, 94, .3);
        outline-offset: 2px;
    }

    .pointage-card {
        border-radius: 22px;
    }

    .pointage-brand {
        color: var(--nana-blue, #134e5e) !important;
    }

    .pointage-primary {
        background: var(--nana-blue, #134e5e);
        border-color: var(--nana-blue, #134e5e);
    }

    .pointage-success {
        background: #4f7b2c;
        border-color: #4f7b2c;
    }

    .pointage-stepper {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        font-size: 1.4rem;
        font-weight: 700;
    }
</style>

<div class="d-flex align-items-center w-100 bg-white">
    <button type="button" onclick="window.goBackToCollecte()" class="btn btn-light header-pointage-back me-2"
        aria-label="Retour aux carnets">
        <i class="bi bi-arrow-left fs-5" aria-hidden="true"></i>
    </button>
    <div class="header-pointage-details d-flex align-items-center justify-content-between flex-grow-1">
        <span id="client-nom" class="header-pointage-title text-truncate me-2">Chargement...</span>
        <span id="carnet-numero" class="badge rounded-pill px-3 py-2" style="display: none; background: var(--nana-blue, #134e5e);">Carnet : ---</span>
    </div>
</div>
@endsection

@section('content')
<div id="pointage-page" class="container py-3">
    
    <div id="loader" class="text-center py-5" role="status" aria-live="polite">
        <div class="spinner-border text-primary" role="status"></div>
        <p class="mt-2 text-muted">Chargement du carnet...</p>
    </div>

    <div id="content-collecte" class="d-none">
        <div id="zone-action" aria-live="polite"></div>
    </div>
</div>

<style>
    .btn-white { background: white; }
    .fw-black { font-weight: 900; }

    #pointage-page {
        padding-bottom: calc(1rem + env(safe-area-inset-bottom));
    }
</style>

<script type="module">
    import { getAgentDB, getCurrentAgentMatricule, appendActivityEvent } from '/js/db-manager.js';

    const CYCLE_DAYS = 31;
    const currencyFormatter = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });
    const formatCurrency = value => {
        const montant = Number(value);
        if (!Number.isFinite(montant)) throw new Error('Montant invalide.');
        return currencyFormatter.format(montant);
    };
    
    function generateUUID() {
        if (typeof crypto.randomUUID === 'function') return crypto.randomUUID();
        return ([1e7]+-1e3+-4e3+-8e3+-1e11).replace(/[018]/g, c =>
            (c ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> c / 4).toString(16)
        );
    }
    
    const urlParams = new URLSearchParams(window.location.search);
    let carnetId = urlParams.get('carnet_id');
    const matricule = getCurrentAgentMatricule();
    let sessionData = null;
    try {
        sessionData = JSON.parse(localStorage.getItem(`auth_v1_${matricule}`) || 'null');
    } catch (error) {
        console.error('Session agent locale invalide:', error);
    }
    const agentId = Number(sessionData?.id);
    let currentClientId = null;
    let isSavingPointage = false;
    let isClosingCycle = false;
    let isCreatingCycle = false;

    if (!carnetId) {
        const pathSegments = window.location.pathname.split('/');
        const lastSegment = pathSegments[pathSegments.length - 1];
        if (/^\d+$/.test(lastSegment)) {
            carnetId = lastSegment;
        }
    }
    carnetId = Number(carnetId);

    function afficherErreurPage(message) {
        const loader = document.getElementById('loader');
        const alert = document.createElement('div');
        alert.className = 'alert alert-danger mb-0';
        alert.setAttribute('role', 'alert');
        alert.textContent = message;
        loader.replaceChildren(alert);
        loader.classList.remove('d-none');
        document.getElementById('content-collecte').classList.add('d-none');
    }

    function afficherBlocageSynchronisation() {
        document.getElementById('zone-action').innerHTML = `
            <div class="card pointage-card border-0 shadow-sm p-4 text-center">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                    style="width: 60px; height: 60px; background: rgba(120, 177, 63, .14); color: var(--nana-green, #78b13f);">
                    <i class="bi bi-cloud-arrow-up fs-2" aria-hidden="true"></i>
                </div>
                <h5 class="fw-bold">Synchronisation requise</h5>
                <p class="text-muted mb-4">Un cycle terminé ou annulé est encore en attente de synchronisation. Connectez-vous et synchronisez les données avant d’ouvrir le cycle suivant. Vos données restent enregistrées sur cet appareil.</p>
                <p class="small text-muted">Les collectes encore non synchronisées restent corrigeables depuis la liste des collectes.</p>
                <a href="/pwa/sync" class="btn pointage-primary text-white fw-bold py-3">Aller à la synchronisation</a>
            </div>
        `;
    }

    function estClotureEnAttente(cycle) {
        return ['termine', 'annule'].includes(cycle.statut) && Number(cycle.synced) === 0;
    }

    // --- 1. INITIALISATION ---
    async function initPage() {
        try {
            if (!Number.isSafeInteger(carnetId) || carnetId <= 0) {
                afficherErreurPage('Identifiant de carnet invalide. Retournez à la liste et ouvrez un carnet valide.');
                return;
            }
            if (!matricule || !Number.isSafeInteger(agentId) || agentId <= 0) {
                afficherErreurPage('Session agent invalide. Reconnectez-vous pour continuer.');
                return;
            }

            const activeDB = getAgentDB();
            if (!activeDB.isOpen()) await activeDB.open();
            
            const carnet = await activeDB.carnets.get(carnetId);
            if (!carnet) {
                afficherErreurPage('Carnet introuvable sur cet appareil. Synchronisez vos données ou retournez à la liste des carnets.');
                return;
            }

            currentClientId = carnet.client_id;
            const [client, cycles, toutesCollectes] = await Promise.all([
                activeDB.clients.get(Number(currentClientId)),
                activeDB.cycles.where('carnet_id').equals(carnet.id).toArray(),
                activeDB.collectes.toArray()
            ]);

            const limiteCyclesBrute = carnet.category_tontine?.nombre_cycles;
            const nbCyclesMax = limiteCyclesBrute == null || limiteCyclesBrute === ''
                ? 0
                : Number(limiteCyclesBrute);
            if (!Number.isSafeInteger(nbCyclesMax) || nbCyclesMax < 0) {
                afficherErreurPage('La limite de cycles de ce carnet est invalide. Synchronisez les données puis réessayez.');
                return;
            }
            const nbCyclesTermines = cycles.filter(c => c.statut === 'termine').length;
            const estBloque = nbCyclesMax > 0 && nbCyclesTermines >= nbCyclesMax;

            document.getElementById('client-nom').innerText = client ? `${client.nom} ${client.prenom}` : "Client #" + currentClientId;
            
            const carnetBadge = document.getElementById('carnet-numero');
            if (carnetBadge) {
                carnetBadge.innerText = "Carnet : " + (carnet.numero || "N/A");
                carnetBadge.style.display = 'inline-block';
            }

            const cyclesActifs = cycles.filter(c => c.statut === 'en_cours');

            if (cyclesActifs.length > 1) {
                document.getElementById('zone-action').innerHTML = `
                    <div class="alert alert-danger border-0 shadow-sm rounded-4" role="alert">
                        <h5 class="alert-heading fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Incohérence à synchroniser</h5>
                        <p class="mb-0">Plusieurs cycles sont actifs sur ce carnet. Aucun nouveau pointage ne peut être effectué depuis cet écran. Synchronisez les données et demandez une vérification à votre responsable.</p>
                    </div>
                `;
            } else if (cyclesActifs.length === 1) {
                const cycleActif = cyclesActifs[0];
                const stats = await getStats(cycleActif);
                if (stats.fait >= CYCLE_DAYS) {
                    if (await finaliserCycleComplet(cycleActif)) {
                        await window.showBilan(cycleActif.id);
                    } else {
                        await initPage();
                        return;
                    }
                } else {
                    await afficherActionCollecte(cycleActif);
                }
            } else if (cycles.some(estClotureEnAttente)) {
                afficherBlocageSynchronisation();
            } else {
                const solde = calculerSolde(cycles, toutesCollectes);
                const aDesTermines = cycles.some(c =>
                    c.statut === 'termine' && (!c.retire_at || c.retire_at === 'null')
                );
                afficherActionCreation(carnet.id, solde, aDesTermines, estBloque, nbCyclesMax);
            }

            document.getElementById('loader').classList.add('d-none');
            document.getElementById('content-collecte').classList.remove('d-none');
        } catch (e) { 
            console.error("Init Error:", e); 
            afficherErreurPage('Impossible de charger le carnet. Vérifiez vos données locales puis réessayez.');
        }
    }
    // --- 2. RENDER ---
    async function afficherActionCollecte(cycle) {
        const stats = await getStats(cycle);
        const mise = Number(cycle.montant_journalier);
        const fini = stats.fait >= CYCLE_DAYS;

        if (!Number.isSafeInteger(mise) || mise <= 0) {
            document.getElementById('zone-action').innerHTML = `
                <div class="alert alert-danger rounded-4 border-0 shadow-sm" role="alert">
                    La mise journalière de ce cycle est invalide. Synchronisez vos données et demandez une vérification à votre responsable.
                </div>
            `;
            return;
        }

        document.getElementById('zone-action').innerHTML = `
            <div class="card pointage-card shadow-sm border-0 mb-4 animate__animated animate__fadeIn">
                <div class="card-body text-center p-4">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-3 px-1">
                        <div class="text-start">
                            <small class="text-muted fw-bold text-uppercase d-block">Cycle en cours</small>
                            ${Number(cycle.synced) === 0 ? '<span class="small text-warning"><i class="bi bi-cloud-arrow-up me-1" aria-hidden="true"></i>À synchroniser</span>' : ''}
                        </div>
                        <span class="badge bg-light text-dark border fw-bold rounded-3">Mise : ${formatCurrency(mise)} F</span>
                    </div>
                    
                    <input type="hidden" id="prix-unit" value="${mise}">

                    <div class="progress mb-3" role="progressbar" aria-label="Progression du cycle"
                        aria-valuemin="0" aria-valuemax="${CYCLE_DAYS}" aria-valuenow="${Math.min(stats.fait, CYCLE_DAYS)}"
                        style="height: 18px; border-radius: 12px; background: #edf1f0;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" 
                            style="width: ${stats.pct}%; border-radius: 12px; font-weight: bold;">
                            ${Math.round(stats.pct)}%
                        </div>
                    </div>

                    <div class="d-flex justify-content-between small fw-bold mb-4 px-1">
                        <span class="text-success"><i class="bi bi-calendar-check me-1" aria-hidden="true"></i>Pointés : ${stats.fait} j</span>
                        <span class="pointage-brand"><i class="bi bi-calendar-minus me-1" aria-hidden="true"></i>Restants : ${stats.restant} j</span>
                    </div>

                    ${fini ? `
                        <div class="alert alert-success py-3 rounded-4 border-0 shadow-sm" role="status">
                            <i class="bi bi-trophy-fill fs-3 d-block mb-1 text-success" aria-hidden="true"></i>
                            <b class="fs-5">Cycle complet</b><br>
                            <small class="text-muted">Les ${CYCLE_DAYS} journées ont été pointées. La clôture est enregistrée sur cet appareil.</small>
                        </div>
                    ` : `
                        <div class="bg-light rounded-4 p-3 mb-4 border-0">
                            <small class="text-secondary fw-bold d-block" style="font-size: 0.75rem;">JOURNÉES À ENREGISTRER</small>
                            
                            <div class="d-flex justify-content-center align-items-center my-2">
                                <button type="button" class="btn btn-white shadow-sm border pointage-stepper" onclick="window.changePointage(-1)"
                                    aria-label="Retirer une journée" style="background: #fff;">−</button>
                                
                                <h1 class="mx-4 mb-0 fw-bold display-6 text-dark" id="nb-val" style="min-width: 40px;"
                                    aria-live="polite">1</h1>
                                
                                <button type="button" class="btn btn-white shadow-sm border pointage-stepper" onclick="window.changePointage(1, ${stats.restant})"
                                    aria-label="Ajouter une journée" style="background: #fff;">+</button>
                            </div>
                            
                            <h3 class="fw-bold pointage-brand mb-0 mt-2" style="font-size: 1.5rem;" aria-live="polite">
                                <span id="total-txt">${formatCurrency(mise)}</span> <span style="font-size: 1rem;">FCFA</span>
                            </h3>
                        </div>
                        
                        <button id="btn-valider-pointage" type="button" class="btn pointage-primary btn-lg w-100 shadow-sm text-white fw-bold d-flex align-items-center justify-content-center gap-2"
                            onclick="window.ouvrirConfirm(${Number(cycle.id)}, ${mise})" style="border-radius: 16px; min-height: 58px;">
                            <i class="bi bi-check-circle-fill fs-5"></i> VALIDER LE POINTAGE
                        </button>
                    `}
                    
                    ${!fini ? `<div class="mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-link text-muted text-decoration-none small fw-medium py-1"
                            onclick="window.ouvrirCloture(${Number(cycle.id)})" style="font-size: 0.85rem;">
                            <i class="bi bi-lock-fill me-1 text-danger" aria-hidden="true"></i> Clôturer ce cycle
                        </button>
                    </div>` : ''}
                </div>
            </div>
        `;
    }

    function afficherActionCreation(carnetId, solde, displaySolde, estBloque, nbMax) {
        if (estBloque) {
            document.getElementById('zone-action').innerHTML = `
                <div class="card pointage-card border-0 shadow-sm p-4 text-center bg-light">
                    <i class="bi bi-lock-fill fs-1 text-danger mb-3" aria-hidden="true"></i>
                    <h5 class="fw-bold">Carnet clôturé</h5>
                    <p class="text-muted mb-0">Ce carnet a atteint sa limite de ${nbMax} cycles. Aucune nouvelle tontine ne peut être ouverte.</p>
                </div>
            `;
            return;
        }
        document.getElementById('zone-action').innerHTML = `
            <div class="card pointage-card border-0 shadow-sm p-4 text-center animate__animated animate__fadeInUp">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center bg-warning-subtle text-warning rounded-circle" style="width: 60px; height: 60px;">
                    <i class="bi bi-folder-plus fs-2" aria-hidden="true"></i>
                </div>

                <h5 class="fw-bold mb-1">Nouveau cycle</h5>
                <p class="small text-muted mb-4">Choisissez le montant de la mise journalière.</p>
                ${displaySolde && Number(solde) > 0 ? `
                    <div class="alert alert-success rounded-4 py-2 mb-4">
                        <small class="d-block text-muted">Solde net disponible des cycles précédents</small>
                        <strong>${formatCurrency(solde)} FCFA</strong>
                    </div>
                ` : ''}
                
                <div class="form-group mb-4">
                    <label for="input_mise" class="small fw-bold text-secondary d-block mb-2 text-start px-2">
                        <i class="bi bi-cash me-1" aria-hidden="true"></i> Mise journalière (FCFA)
                    </label>
                    
                    <input type="number" 
                        id="input_mise" 
                        class="form-control text-center fw-bold text-dark border-2" 
                        value="300" 
                        min="100" 
                        step="100"
                        inputmode="numeric"
                        required
                        aria-describedby="mise-aide"
                        style="border-radius: 16px; height: 62px; font-size: 1.5rem; background-color: #f8f9fa;">
                    
                    <div class="d-flex justify-content-between gap-2 mt-2 px-1">
                        <button type="button" class="btn btn-sm btn-outline-secondary py-2 flex-grow-1" style="border-radius: 10px;" onclick="window.selectionnerMise(300)">300 F</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-2 flex-grow-1" style="border-radius: 10px;" onclick="window.selectionnerMise(500)">500 F</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-2 flex-grow-1" style="border-radius: 10px;" onclick="window.selectionnerMise(1000)">1 000 F</button>
                    </div>
                    <small id="mise-aide" class="form-text text-muted d-block text-start px-2 mt-2">Minimum : 100 FCFA, par palier de 100 FCFA.</small>
                </div>
            
                <button id="btn-ouvrir-cycle" type="button" onclick="window.confirmerOuvertureCycle(${Number(carnetId)})" class="btn pointage-success btn-lg w-100 fw-bold text-white shadow-sm border-0 d-flex align-items-center justify-content-center gap-2" style="border-radius: 16px; min-height: 58px;">
                    <i class="bi bi-play-circle-fill fs-5" aria-hidden="true"></i> Ouvrir le cycle
                </button>
            </div>
        `;
    }

    window.selectionnerMise = value => {
        const miseInput = document.getElementById('input_mise');
        if (miseInput) miseInput.value = value;
    };

    window.confirmerOuvertureCycle = function(carnetId) {
        if (isCreatingCycle) return;
        const miseInput = document.getElementById('input_mise');
        const miseValeur = Number(miseInput?.value);

        if (!Number.isSafeInteger(miseValeur) || miseValeur < 100 || miseValeur % 100 !== 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Mise invalide',
                text: 'La mise doit être un montant entier d’au moins 100 FCFA, par palier de 100 FCFA.',
                confirmButtonColor: '#134e5e'
            });
            if (miseInput) {
                miseInput.value = '100';
                miseInput.focus();
            }
            return;
        }

        Swal.fire({
            title: 'Confirmer l’ouverture',
            text: `La mise journalière sera de ${formatCurrency(miseValeur)} FCFA pour ce carnet.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#78b13f',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ouvrir le cycle',
            cancelButtonText: 'Annuler',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                window.creerCycle(carnetId, miseValeur);
            }
        });
    };

    window.creerCycle = async (cid, miseValidee) => {
        if (isCreatingCycle) return;
        isCreatingCycle = true;
        const button = document.getElementById('btn-ouvrir-cycle');
        if (button) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        }

        try {
            const activeDB = getAgentDB();
            const carnetKey = Number(cid);
            const mise = Number(miseValidee);
            if (!Number.isSafeInteger(carnetKey) || carnetKey <= 0 ||
                !Number.isSafeInteger(mise) || mise < 100 || mise % 100 !== 0) {
                Swal.fire('Données invalides', 'Vérifiez le carnet et le montant de la mise.', 'error');
                return;
            }

            const carnet = await activeDB.carnets.get(carnetKey);
            if (!carnet) {
                Swal.fire('Carnet introuvable', 'Synchronisez les données puis réessayez.', 'error');
                return;
            }

            const dateDebut = new Date();
            const dateFin = calculerDateFin(dateDebut);

            const limiteBrute = carnet.category_tontine?.nombre_cycles;
            const maxCycles = limiteBrute == null || limiteBrute === '' ? 0 : Number(limiteBrute);
            if (!Number.isSafeInteger(maxCycles) || maxCycles < 0) {
                Swal.fire('Donnée invalide', 'La limite de cycles de ce carnet est invalide. Synchronisez les données.', 'error');
                return;
            }

            const cycleUid = generateUUID();
            const cycle = {
                cycle_uid: cycleUid,
                carnet_id: carnet.id,
                client_id: carnet.client_id,
                agent_id: Number(agentId),
                montant_journalier: mise,
                statut: 'en_cours',
                date_debut: dateDebut.toISOString(),
                date_fin_prevue: dateFin.toISOString(), 
                synced: 0
            };
            let blocageCreation = null;
            await activeDB.transaction('rw', activeDB.cycles, activeDB.activity_events, async () => {
                const cyclesCarnet = await activeDB.cycles
                    .where('carnet_id').equals(carnetKey)
                    .toArray();
                if (cyclesCarnet.some(item => item.statut === 'en_cours')) {
                    blocageCreation = 'active';
                    return;
                }
                if (cyclesCarnet.some(estClotureEnAttente)) {
                    blocageCreation = 'sync';
                    return;
                }
                const cyclesTermines = cyclesCarnet.filter(item => item.statut === 'termine').length;
                if (maxCycles > 0 && cyclesTermines >= maxCycles) {
                    blocageCreation = 'limit';
                    return;
                }

                await activeDB.cycles.add(cycle);
                await appendActivityEvent(activeDB, {
                    event: 'agent_cycle_opened',
                    entity_type: 'cycle',
                    entity_uid: cycleUid,
                    payload: {
                        carnet_id: carnet.id,
                        client_id: carnet.client_id,
                        montant_journalier: mise
                    }
                });
            });

            if (blocageCreation === 'sync') {
                afficherBlocageSynchronisation();
                return;
            }
            if (blocageCreation === 'active') {
                Swal.fire('Cycle déjà actif', 'Un cycle est déjà en cours sur ce carnet.', 'warning');
                await initPage();
                return;
            }
            if (blocageCreation === 'limit') {
                Swal.fire('Limite atteinte', `Ce carnet a atteint sa limite de ${maxCycles} cycles.`, 'warning');
                await initPage();
                return;
            }

            Swal.fire({
                icon: 'success',
                title: 'Cycle ouvert !',
                text: `Mise fixée à ${formatCurrency(mise)} FCFA.`,
                timer: 1500,
                showConfirmButton: false
            }).then(() => initPage());

        } catch (error) {
            console.error(error);
            Swal.fire('Erreur', 'Impossible de sauvegarder le cycle localement.', 'error');
        } finally {
            isCreatingCycle = false;
            const currentButton = document.getElementById('btn-ouvrir-cycle');
            if (currentButton) {
                currentButton.disabled = false;
                currentButton.removeAttribute('aria-busy');
            }
        }
    };
    // --- 3. LOGIQUE & COMMANDES ---
    window.changePointage = (variation, max) => {
        const el = document.getElementById('nb-val');
        const totalTxt = document.getElementById('total-txt');
        const prixUnit = Number(document.getElementById('prix-unit')?.value);
        const current = Number(el?.textContent);
        const limit = Number(max);
        if (!el || !totalTxt || !Number.isSafeInteger(prixUnit) || prixUnit <= 0 ||
            !Number.isSafeInteger(current) || !Number.isSafeInteger(variation)) return;

        const next = current + variation;
        if (next < 1) return;

        if (variation > 0 && (!Number.isSafeInteger(limit) || next > limit)) {
            Swal.fire({
                icon: 'warning',
                title: 'Limite atteinte',
                text: `Il ne reste que ${Math.max(0, Number.isSafeInteger(limit) ? limit : 0)} journée(s) à pointer pour ce cycle.`,
                confirmButtonColor: '#134e5e'
            });
            return;
        }

        el.textContent = String(next);
        totalTxt.textContent = formatCurrency(next * prixUnit);
    };

    window.ouvrirConfirm = async (id, mise) => {
        if (isSavingPointage) return;
        const nb = Number(document.getElementById('nb-val')?.textContent);
        const montant = Number(mise);
        if (!Number.isSafeInteger(nb) || nb < 1 || !Number.isSafeInteger(montant) || montant <= 0) {
            Swal.fire('Pointage invalide', 'Vérifiez le nombre de journées et la mise du cycle.', 'error');
            return;
        }

        const result = await Swal.fire({
            title: 'Confirmer le pointage',
            html: `Enregistrer <b>${nb} ${nb === 1 ? 'journée' : 'journées'}</b> pour un total de <b>${formatCurrency(nb * montant)} FCFA</b> ?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#134e5e',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Confirmer',
            cancelButtonText: 'Annuler'
        });

        if (result.isConfirmed) {
            await window.savePointage(id, nb);
        }
    };

    window.savePointage = async (id, nb) => {
        if (isSavingPointage) return;
        const cycleId = Number(id);
        const pointages = Number(nb);
        if (!Number.isSafeInteger(cycleId) || cycleId <= 0 ||
            !Number.isSafeInteger(pointages) || pointages < 1 || pointages > CYCLE_DAYS) {
            Swal.fire('Pointage invalide', 'Le nombre de journées à enregistrer est invalide.', 'error');
            return;
        }

        isSavingPointage = true;
        const button = document.getElementById('btn-valider-pointage');
        if (button) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Enregistrement...';
        }

        try {
            const activeDB = getAgentDB();
            const cycle = await activeDB.cycles.get(cycleId);
            if (!cycle) throw new Error('Cycle introuvable.');

            let blocagePointage = null;
            let cycleTermine = false;
            let collecte;
            const cycleUid = String(cycle.cycle_uid ?? cycle.id);
            await activeDB.transaction(
                'rw',
                activeDB.cycles,
                activeDB.collectes,
                activeDB.activity_events,
                async () => {
                    const cycleActuel = await activeDB.cycles.get(cycleId);
                    if (!cycleActuel || cycleActuel.statut !== 'en_cours') {
                        blocagePointage = 'cycle_closed';
                        return;
                    }

                    const mise = Number(cycleActuel.montant_journalier);
                    if (!Number.isSafeInteger(mise) || mise <= 0) {
                        blocagePointage = 'invalid_amount';
                        return;
                    }

                    const collectesExistantes = await collectesDuCycle(activeDB, cycleActuel);
                    const pointagesExistants = collectesExistantes
                        .filter(item => !item.cancelled_at)
                        .map(item => Number(item.pointage));
                    if (pointagesExistants.some(value => !Number.isSafeInteger(value) || value <= 0)) {
                        blocagePointage = 'invalid_data';
                        return;
                    }
                    const dejaPointes = pointagesExistants.reduce((total, value) => total + value, 0);
                    if (!Number.isSafeInteger(dejaPointes)) {
                        blocagePointage = 'invalid_data';
                        return;
                    }

                    if (dejaPointes >= CYCLE_DAYS) {
                        const closedAt = new Date().toISOString();
                        await activeDB.cycles.update(cycleActuel.id, {
                            statut: 'termine',
                            date_cloture_reelle: closedAt,
                            synced: 0
                        });
                        await appendActivityEvent(activeDB, {
                            event: 'agent_cycle_closed',
                            entity_type: 'cycle',
                            entity_uid: cycleUid,
                            payload: { reason: 'collection_target_reached', closed_at: closedAt }
                        });
                        cycleTermine = true;
                        return;
                    }

                    const restant = Math.max(0, CYCLE_DAYS - dejaPointes);
                    const montant = pointages * mise;
                    if (!Number.isSafeInteger(montant)) {
                        blocagePointage = 'invalid_amount';
                        return;
                    }
                    if (pointages > restant) {
                        blocagePointage = 'limit';
                        return;
                    }

                    const dateSaisie = new Date().toISOString();
                    collecte = {
                        collecte_uid: generateUUID(),
                        cycle_id: cycleActuel.id,
                        cycle_uid: cycleUid,
                        client_id: cycleActuel.client_id,
                        agent_id: Number(agentId),
                        pointage: pointages,
                        montant,
                        date_saisie: dateSaisie,
                        synced: 0
                    };
                    await activeDB.collectes.add(collecte);
                    await appendActivityEvent(activeDB, {
                        event: 'agent_collecte_recorded',
                        entity_type: 'collecte',
                        entity_uid: collecte.collecte_uid,
                        payload: {
                            cycle_uid: cycleUid,
                            client_id: cycleActuel.client_id,
                            montant: collecte.montant,
                            pointage: collecte.pointage,
                            date_saisie: dateSaisie
                        }
                    });

                    if (dejaPointes + pointages >= CYCLE_DAYS) {
                        const closedAt = new Date().toISOString();
                        await activeDB.cycles.update(cycleActuel.id, {
                            statut: 'termine',
                            date_cloture_reelle: closedAt,
                            synced: 0
                        });
                        await appendActivityEvent(activeDB, {
                            event: 'agent_cycle_closed',
                            entity_type: 'cycle',
                            entity_uid: cycleUid,
                            payload: { reason: 'collection_target_reached', closed_at: closedAt }
                        });
                        cycleTermine = true;
                    }
                }
            );

            if (blocagePointage) {
                const messages = {
                    cycle_closed: 'Ce cycle est déjà clôturé. Actualisez la page avant de continuer.',
                    invalid_amount: 'La mise journalière du cycle est invalide.',
                    invalid_data: 'Les pointages existants de ce cycle sont incohérents. Synchronisez les données et demandez une vérification.',
                    limit: 'Le nombre de journées demandé dépasse le solde restant du cycle.'
                };
                await Swal.fire('Pointage non enregistré', messages[blocagePointage], 'warning');
                await initPage();
                return;
            }

            if (cycleTermine) {
                await window.showBilan(cycleId);
            } else {
                await Swal.fire({
                    icon: 'success',
                    title: 'Pointage enregistré',
                    timer: 1200,
                    showConfirmButton: false
                });
                await initPage();
            }
        } catch (error) {
            console.error('Erreur d’enregistrement du pointage:', error);
            await Swal.fire('Erreur', 'Le pointage n’a pas pu être enregistré. Vos données locales n’ont pas été modifiées.', 'error');
        } finally {
            isSavingPointage = false;
            const currentButton = document.getElementById('btn-valider-pointage');
            if (currentButton) {
                currentButton.disabled = false;
                currentButton.removeAttribute('aria-busy');
            }
        }
    };

    window.ouvrirCloture = async id => {
        if (isClosingCycle) return;
        const cycleId = Number(id);
        if (!Number.isSafeInteger(cycleId) || cycleId <= 0) {
            Swal.fire('Cycle invalide', 'Impossible d’identifier ce cycle.', 'error');
            return;
        }

        const result = await Swal.fire({
            title: 'Clôturer ce cycle ?',
            text: 'Cette action mettra fin aux pointages de ce cycle. La synchronisation sera requise avant d’en ouvrir un autre.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#b02a37',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Clôturer le cycle',
            cancelButtonText: 'Annuler',
            reverseButtons: true
        });
        if (!result.isConfirmed) return;

        isClosingCycle = true;
        try {
            const activeDB = getAgentDB();
            let cycleTermine = null;
            await activeDB.transaction('rw', activeDB.cycles, activeDB.activity_events, async () => {
                const cycle = await activeDB.cycles.get(cycleId);
                if (!cycle || cycle.statut !== 'en_cours') return;

                const completedAt = new Date().toISOString();
                await activeDB.cycles.update(cycleId, {
                    statut: 'termine',
                    date_cloture_reelle: completedAt,
                    synced: 0
                });
                await appendActivityEvent(activeDB, {
                    event: 'agent_cycle_closed',
                    entity_type: 'cycle',
                    entity_uid: String(cycle.cycle_uid ?? cycle.id),
                    payload: { reason: 'manual_closure', closed_at: completedAt }
                });
                cycleTermine = cycle;
            });

            if (!cycleTermine) {
                await Swal.fire('Cycle déjà clôturé', 'Actualisez la page avant de continuer.', 'info');
                await initPage();
                return;
            }
            await window.showBilan(cycleId);
        } catch (error) {
            console.error('Erreur de clôture du cycle:', error);
            await Swal.fire('Erreur', 'Le cycle n’a pas pu être clôturé. Aucune modification locale n’a été conservée.', 'error');
        } finally {
            isClosingCycle = false;
        }
    };

    window.showBilan = async (id) => {
        try {
            const activeDB = getAgentDB();
            const cycle = await activeDB.cycles.get(Number(id));
            if (!cycle) throw new Error('Cycle introuvable.');
            const stats = await getStats(cycle);
            const mise = Number(cycle.montant_journalier);
            const commission = stats.fait > 0 ? mise : 0;
            const net = Math.max(0, (stats.fait * mise) - commission);
            const dateCloture = cycle.date_cloture_reelle || cycle.completed_at || new Date().toISOString();

            await Swal.fire({
                title: 'Bilan du cycle',
                html: `
                    <div class="text-start small p-2">
                        <p class="mb-1">Clôturé le : <b>${new Date(dateCloture).toLocaleDateString('fr-FR')}</b></p>
                        <p class="mb-1">Journées pointées : <b>${stats.fait} / ${CYCLE_DAYS}</b></p>
                        <p class="mb-3">Mise journalière : <b>${formatCurrency(mise)} FCFA</b></p>
                        <hr>
                        <p class="mb-2 text-muted">Commission (première mise) : <b class="text-danger">−${formatCurrency(commission)} FCFA</b></p>
                        <h5 class="text-center mt-3 mb-1 fw-bold text-uppercase">Solde net généré</h5>
                        <h2 class="text-center text-success fw-black">${formatCurrency(net)} FCFA</h2>
                    </div>
                `,
                icon: 'success',
                confirmButtonText: 'Fermer',
                confirmButtonColor: '#134e5e'
            });
            await initPage();
        } catch (error) {
            console.error('Erreur de calcul du bilan:', error);
            await Swal.fire('Bilan indisponible', 'Le bilan du cycle n’a pas pu être calculé à partir des données locales.', 'error');
        }
    };

    async function collectesDuCycle(activeDB, cycle) {
        const identifiantUid = String(cycle.cycle_uid ?? cycle.id);
        const [parUid, parId] = await Promise.all([
            activeDB.collectes.where('cycle_uid').equals(identifiantUid).toArray(),
            activeDB.collectes.where('cycle_id').equals(Number(cycle.id)).toArray()
        ]);
        return Array.from(new Map([...parUid, ...parId].map(item => [item.id, item])).values());
    }

    async function getStats(cycle) {
        const activeDB = getAgentDB();
        const collectes = (await collectesDuCycle(activeDB, cycle)).filter(item => !item.cancelled_at);
        const pointages = collectes.map(item => Number(item.pointage));
        if (pointages.some(value => !Number.isSafeInteger(value) || value <= 0)) {
            throw new Error('Le cycle contient un nombre de journées invalide.');
        }
        const fait = pointages.reduce((total, value) => total + value, 0);
        if (!Number.isSafeInteger(fait)) {
            throw new Error('Le total de journées du cycle dépasse la limite autorisée.');
        }
        return {
            fait,
            restant: Math.max(0, CYCLE_DAYS - fait),
            pct: Math.min(100, (fait / CYCLE_DAYS) * 100)
        };
    }

    async function finaliserCycleComplet(cycle) {
        const activeDB = getAgentDB();
        let finalise = false;
        await activeDB.transaction(
            'rw',
            activeDB.cycles,
            activeDB.collectes,
            activeDB.activity_events,
            async () => {
                const cycleActuel = await activeDB.cycles.get(Number(cycle.id));
                if (!cycleActuel || cycleActuel.statut !== 'en_cours') return;

                const collectes = (await collectesDuCycle(activeDB, cycleActuel))
                    .filter(item => !item.cancelled_at);
                const pointages = collectes.map(item => Number(item.pointage));
                if (pointages.some(value => !Number.isSafeInteger(value) || value <= 0)) {
                    throw new Error('Le cycle contient un nombre de journées invalide.');
                }
                const total = pointages.reduce((sum, value) => sum + value, 0);
                if (!Number.isSafeInteger(total)) {
                    throw new Error('Le total de journées du cycle dépasse la limite autorisée.');
                }
                if (total < CYCLE_DAYS) return;

                const closedAt = new Date().toISOString();
                await activeDB.cycles.update(cycleActuel.id, {
                    statut: 'termine',
                    date_cloture_reelle: closedAt,
                    synced: 0
                });
                await appendActivityEvent(activeDB, {
                    event: 'agent_cycle_closed',
                    entity_type: 'cycle',
                    entity_uid: String(cycleActuel.cycle_uid ?? cycleActuel.id),
                    payload: { reason: 'collection_target_reached', closed_at: closedAt }
                });
                finalise = true;
            }
        );
        return finalise;
    }

    function calculerSolde(cycles, colls) {
        return cycles.filter(c =>
            c.statut === 'termine' && (!c.retire_at || c.retire_at === 'null')
        ).reduce((acc, cycle) => {
            const cycleKey = String(cycle.cycle_uid ?? cycle.id);
            const collectesCycle = colls.filter(item =>
                String(item.cycle_uid ?? item.cycle_id) === cycleKey && !item.cancelled_at
            );
            const montants = collectesCycle.map(item => Number(item.montant));
            const commission = collectesCycle.length > 0 ? Number(cycle.montant_journalier) : 0;
            if (montants.some(value => !Number.isSafeInteger(value) || value < 0) ||
                !Number.isSafeInteger(commission) || commission < 0) {
                throw new Error('Le solde local contient un montant invalide.');
            }
            const sommeCollectes = montants.reduce((sum, value) => sum + value, 0);
            if (!Number.isSafeInteger(sommeCollectes)) {
                throw new Error('Le solde local dépasse la limite autorisée.');
            }
            return acc + (sommeCollectes - commission);
        }, 0);
    }

    function calculerDateFin(dateDepart) {
        const feriesFixes = [
            '01-01',
            '04-27',
            '05-01',
            '06-21',
            '08-15',
            '11-01',
            '12-25'
        ];

        let dateCourante = new Date(dateDepart);
        let joursCollectes = 0;

        while (joursCollectes < CYCLE_DAYS) {
            dateCourante.setDate(dateCourante.getDate() + 1);
            const moisJour = `${String(dateCourante.getMonth() + 1).padStart(2, '0')}-${String(dateCourante.getDate()).padStart(2, '0')}`;
            if (dateCourante.getDay() !== 0 && !feriesFixes.includes(moisJour)) {
                joursCollectes++;
            }
        }
        return dateCourante;
    }

    /**
     * Commande de routage de retour vers les livrets d'épargne du client ciblé
     */
    window.goBackToCollecte = function() {
        if (currentClientId) {
            window.location.href = `/pwa/carnet?client_id=${currentClientId}`;
        } else {
            window.location.href = '/pwa/clients';
        }
    };

    document.addEventListener('DOMContentLoaded', initPage);
</script>
@endsection