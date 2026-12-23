@extends('pwa.layouts.app')

@section('header')
    <style>
        body {
            background: #f5f7fa;
        }

        .carnets-header {
            gap: .75rem;
        }

        .carnets-back {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            flex: 0 0 auto;
        }

        .carnets-client-name {
            color: #202b38;
            font-size: 1.05rem;
            font-weight: 700;
        }

        .carnets-page {
            max-width: 860px;
            padding-bottom: max(5rem, env(safe-area-inset-bottom));
        }

        .carnet-card {
            overflow: hidden;
            border: 1px solid #e8edf2;
            border-radius: 18px;
            box-shadow: 0 5px 18px rgba(24, 39, 57, .06);
        }

        .carnet-card__header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            padding: 1rem;
            background: #f8fafc;
            border-bottom: 1px solid #edf1f5;
        }

        .carnet-card__identity {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .5rem;
            min-width: 0;
        }

        .carnet-number {
            color: #173b58;
            background: #e7f0f7;
            font-size: .82rem;
            font-weight: 700;
            padding: .45rem .7rem;
            border-radius: 999px;
        }

        .carnet-status {
            font-size: .78rem;
            font-weight: 600;
            padding: .4rem .65rem;
            border-radius: 999px;
        }

        .carnet-status--active {
            color: #17613a;
            background: #e8f5ed;
        }

        .carnet-status--late {
            color: #9c2f35;
            background: #fcebed;
        }

        .carnet-status--sync {
            color: #805400;
            background: #fff3d6;
        }

        .carnet-status--idle {
            color: #536273;
            background: #edf1f5;
        }

        .carnet-balance {
            min-width: 115px;
            text-align: right;
        }

        .carnet-balance__label,
        .carnet-eyebrow {
            display: block;
            color: #647386;
            font-size: .78rem;
            font-weight: 600;
        }

        .carnet-balance__amount {
            display: block;
            color: #1c6844;
            font-size: 1.2rem;
            font-weight: 750;
            line-height: 1.3;
            white-space: nowrap;
        }

        .carnet-balance__note {
            display: block;
            color: #728093;
            font-size: .72rem;
            margin-top: .2rem;
        }

        .carnet-card__body {
            padding: 1rem;
        }

        .carnet-cycle__amount {
            color: #202b38;
            font-size: clamp(1.55rem, 7vw, 2rem);
            font-weight: 750;
            line-height: 1.15;
            margin: .2rem 0 0;
        }

        .carnet-cycle__amount small {
            color: #536273;
            font-size: .9rem;
            font-weight: 600;
        }

        .carnet-daily-amount {
            padding: .6rem .75rem;
            border: 1px solid #e8edf2;
            border-radius: 12px;
            background: #fbfcfd;
            text-align: right;
        }

        .carnet-daily-amount strong {
            display: block;
            color: #245c84;
            font-size: .9rem;
            white-space: nowrap;
        }

        .carnet-date {
            color: #536273;
            font-size: .84rem;
            margin: .8rem 0;
        }

        .carnet-progress {
            height: 8px;
            overflow: hidden;
            border-radius: 999px;
            background: #e9eef3;
        }

        .carnet-progress .progress-bar {
            border-radius: inherit;
        }

        .carnet-progress__labels {
            display: flex;
            justify-content: space-between;
            gap: .75rem;
            color: #647386;
            font-size: .8rem;
            margin-top: .5rem;
        }

        .carnet-notice {
            display: flex;
            align-items: flex-start;
            gap: .65rem;
            padding: .85rem;
            color: #704e00;
            background: #fff8e7;
            border: 1px solid #f4e3b4;
            border-radius: 12px;
            font-size: .88rem;
        }

        .carnet-empty {
            padding: 1.25rem 1rem;
            color: #536273;
            background: #f8fafc;
            border-radius: 12px;
            text-align: center;
        }

        .carnet-empty i {
            display: block;
            color: #8795a5;
            font-size: 1.5rem;
            margin-bottom: .4rem;
        }

        .carnet-card__footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .75rem;
            padding: .85rem 1rem;
            background: #fff;
            border-top: 1px solid #edf1f5;
        }

        .carnet-cycle-counts {
            display: flex;
            flex-wrap: wrap;
            gap: .45rem;
        }

        .carnet-cycle-count {
            color: #536273;
            background: #f1f4f7;
            border-radius: 999px;
            font-size: .78rem;
            padding: .35rem .6rem;
        }

        .carnet-cycle-count--sync {
            color: #805400;
            background: #fff3d6;
        }

        .carnet-card__footer .btn {
            min-height: 42px;
            border-radius: 11px;
            font-weight: 650;
        }

        @media (max-width: 380px) {
            .carnet-card__header {
                flex-direction: column;
            }

            .carnet-balance {
                text-align: left;
            }
        }
    </style>

    <div class="d-flex align-items-center w-100 bg-white py-1 px-1 carnets-header">
        <a href="/pwa/clients" class="btn btn-light carnets-back" aria-label="Retour à la liste des clients">
            <i class="bi bi-arrow-left fs-5" aria-hidden="true"></i>
        </a>
        <div class="d-flex align-items-center justify-content-between flex-grow-1 min-w-0">
            <span id="headerClientName" class="carnets-client-name text-truncate me-2">Chargement...</span>
            <span id="headerClientBadge" class="badge rounded-pill bg-light text-dark border small"
                style="display: none;"></span>
        </div>
    </div>
@endsection

@section('content')
    <main class="container py-3 carnets-page">
        <div class="mb-3">
            <h1 class="h5 fw-bold text-dark mb-1">Carnets d’épargne</h1>
            <p class="text-muted small mb-0">Suivi des cycles et des montants collectés</p>
        </div>

        <div id="collecte-content" aria-live="polite" aria-busy="true">
            <div class="text-center py-5" role="status">
                <div class="spinner-border text-primary" aria-hidden="true"></div>
                <p class="text-muted small mt-2 mb-0">Chargement des carnets...</p>
            </div>
        </div>
    </main>

    <script type="module">
        import { db, getAgentDB } from '/js/db-manager.js';

        const clientId = Number(new URLSearchParams(window.location.search).get('client_id'));
        const container = document.getElementById('collecte-content');
        const numberFormatter = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });

        function afficherMessage(titre, message, type = 'info') {
            container.setAttribute('aria-busy', 'false');
            container.innerHTML = `
                <div class="alert alert-${type} mb-0" role="status">
                    <strong>${titre}</strong>
                    <div class="small mt-1">${message}</div>
                </div>`;
        }

        function echapperHtml(value) {
            return String(value).replace(/[&<>"']/g, character => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[character]);
        }

        function formaterMontant(value) {
            const montant = Number(value);
            return numberFormatter.format(Number.isFinite(montant) ? montant : 0);
        }

        function estNonRetire(cycle) {
            const valeur = cycle.retire_at;
            return valeur == null || String(valeur).trim() === '' ||
                String(valeur).trim().toLowerCase() === 'null';
        }

        function dateLocale(value) {
            const match = String(value ?? '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (!match) return null;

            const date = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
            if (date.getFullYear() !== Number(match[1]) ||
                date.getMonth() !== Number(match[2]) - 1 ||
                date.getDate() !== Number(match[3])) {
                return null;
            }
            return date;
        }

        function collectesDuCycle(cycle, collectes) {
            return collectes.filter(collecte =>
                (cycle.cycle_uid != null && collecte.cycle_uid != null &&
                    String(collecte.cycle_uid) === String(cycle.cycle_uid)) ||
                (cycle.id != null && collecte.cycle_id != null &&
                    String(collecte.cycle_id) === String(cycle.id))
            );
        }

        async function initCollectePage() {
            if (!Number.isSafeInteger(clientId) || clientId <= 0) {
                afficherMessage('Client introuvable', 'Retournez à la liste des clients puis sélectionnez un bénéficiaire.', 'warning');
                return;
            }

            try {
                const database = getAgentDB();
                if (!database.isOpen()) await database.open();

                const [client, carnets] = await Promise.all([
                    db.clients.get(clientId),
                    db.carnets.where('client_id').equals(clientId).toArray()
                ]);

                if (!client) {
                    afficherMessage('Bénéficiaire indisponible',
                        'Ce bénéficiaire n’est pas enregistré sur cet appareil. Synchronisez les données puis réessayez.',
                        'warning');
                    return;
                }

                document.getElementById('headerClientName').textContent =
                    `${client.nom ?? ''} ${client.prenom ?? ''}`.trim() || 'Bénéficiaire';
                const badgeElement = document.getElementById('headerClientBadge');
                badgeElement.textContent = `${carnets.length} carnet${carnets.length > 1 ? 's' : ''}`;
                badgeElement.style.display = 'inline-block';

                if (carnets.length === 0) {
                    afficherMessage('Aucun carnet trouvé', 'Ce bénéficiaire ne possède aucun carnet enregistré sur cet appareil.');
                    return;
                }

                const carnetIds = [...new Set(carnets
                    .map(carnet => Number(carnet.id))
                    .filter(id => Number.isSafeInteger(id) && id > 0))];
                const carnetIndexKeys = carnetIds.flatMap(id => [id, String(id)]);
                const cycles = carnetIndexKeys.length
                    ? await db.cycles.where('carnet_id').anyOf(carnetIndexKeys).toArray()
                    : [];
                const cycleIds = [...new Set(cycles
                    .map(cycle => Number(cycle.id))
                    .filter(id => Number.isSafeInteger(id) && id > 0))];
                const cycleUids = [...new Set(cycles
                    .map(cycle => cycle.cycle_uid == null ? '' : String(cycle.cycle_uid))
                    .filter(Boolean))];

                const collectesPromises = [];
                if (cycleIds.length) {
                    collectesPromises.push(db.collectes
                        .where('cycle_id')
                        .anyOf([...cycleIds, ...cycleIds.map(String)])
                        .toArray());
                }
                if (cycleUids.length) {
                    collectesPromises.push(db.collectes.where('cycle_uid').anyOf(cycleUids).toArray());
                }
                const collectesParIndex = await Promise.all(collectesPromises);
                const collectesUniques = new Map();
                collectesParIndex.flat().forEach(collecte => {
                    const key = collecte.collecte_uid != null
                        ? String(collecte.collecte_uid)
                        : `local-${collecte.id}`;
                    collectesUniques.set(key, collecte);
                });
                const collectes = [...collectesUniques.values()]
                    .filter(collecte => !collecte.cancelled_at);

                const cyclesParCarnet = new Map(carnetIds.map(id => [String(id), []]));
                cycles.forEach(cycle => {
                    const carnetKey = String(Number(cycle.carnet_id));
                    if (cyclesParCarnet.has(carnetKey)) cyclesParCarnet.get(carnetKey).push(cycle);
                });

                const aujourdhui = new Date();
                aujourdhui.setHours(0, 0, 0, 0);

                let html = '';
                for (const carnet of carnets) {
                    const cyclesDuCarnet = cyclesParCarnet.get(String(Number(carnet.id))) ?? [];
                    const cyclesTerminesNonRetires = cyclesDuCarnet.filter(cycle =>
                        cycle.statut === 'termine' && estNonRetire(cycle)
                    );
                    const cyclesAretirer = cyclesTerminesNonRetires.filter(cycle =>
                        Number(cycle.synced) === 1
                    );
                    const cyclesEnAttenteSync = cyclesDuCarnet.filter(cycle =>
                        ['termine', 'annule'].includes(cycle.statut) && Number(cycle.synced) === 0
                    );
                    const cycleActif = cyclesDuCarnet.find(cycle => cycle.statut === 'en_cours');
                    const syncRequise = cyclesEnAttenteSync.length > 0;
                    const dateFin = cycleActif?.date_fin_prevue ? dateLocale(cycleActif.date_fin_prevue) : null;
                    const estEnRetard = Boolean(dateFin && aujourdhui > dateFin);
                    const dateFinAffichable = dateFin ? dateFin.toLocaleDateString('fr-FR') : 'Non définie';

                    const collectesCloturees = collectes.filter(collecte =>
                        cyclesTerminesNonRetires.some(cycle =>
                            (cycle.id != null && collecte.cycle_id != null &&
                                String(cycle.id) === String(collecte.cycle_id)) ||
                            (cycle.cycle_uid != null && collecte.cycle_uid != null &&
                                String(cycle.cycle_uid) === String(collecte.cycle_uid))
                        )
                    );
                    const totalCollecteCloture = collectesCloturees.reduce((total, collecte) => {
                        const montant = Number(collecte.montant);
                        return total + (Number.isFinite(montant) ? montant : 0);
                    }, 0);

                    let progressionHtml = `
                        <div class="carnet-empty">
                            <i class="bi bi-journal-check" aria-hidden="true"></i>
                            <strong>Aucun cycle en cours</strong>
                            <div class="small mt-1">Ouvrez le carnet pour vérifier si un nouveau cycle peut être démarré.</div>
                        </div>`;

                    if (cycleActif) {
                        const collectesActives = collectesDuCycle(cycleActif, collectes);
                        const jours = collectesActives.reduce((total, collecte) => {
                            const pointage = Number(collecte.pointage);
                            return total + (Number.isSafeInteger(pointage) && pointage > 0 ? pointage : 0);
                        }, 0);
                        const montantActif = collectesActives.reduce((total, collecte) => {
                            const montant = Number(collecte.montant);
                            return total + (Number.isFinite(montant) ? montant : 0);
                        }, 0);
                        const progression = Math.min(100, Math.round((jours / 31) * 100));
                        const miseJournaliere = Number(cycleActif.montant_journalier);

                        progressionHtml = `
                            <div class="carnet-cycle">
                                <div class="row align-items-center g-3">
                                    <div class="col">
                                        <span class="carnet-eyebrow">Épargne en cours</span>
                                        <p class="carnet-cycle__amount">${formaterMontant(montantActif)} <small>FCFA</small></p>
                                    </div>
                                    <div class="col-auto">
                                        <div class="carnet-daily-amount">
                                            <span class="carnet-eyebrow">Mise journalière</span>
                                            <strong>${formaterMontant(miseJournaliere)} FCFA</strong>
                                        </div>
                                    </div>
                                </div>
                                <p class="carnet-date mb-2">
                                    <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                                    Fin prévue : <strong>${dateFinAffichable}</strong>
                                </p>
                                <div class="progress carnet-progress" role="progressbar"
                                    aria-label="Progression du cycle : ${Math.min(jours, 31)} jours sur 31"
                                    aria-valuenow="${Math.min(jours, 31)}" aria-valuemin="0" aria-valuemax="31">
                                    <div class="progress-bar ${estEnRetard ? 'bg-danger' : 'bg-primary'}"
                                        style="width: ${progression}%"></div>
                                </div>
                                <div class="carnet-progress__labels">
                                    <span>${Math.min(jours, 31)} / 31 jours</span>
                                    <span>${progression}%</span>
                                </div>
                            </div>`;
                    }

                    const statusClass = syncRequise
                        ? 'carnet-status--sync'
                        : estEnRetard
                            ? 'carnet-status--late'
                            : cycleActif
                                ? 'carnet-status--active'
                                : 'carnet-status--idle';
                    const statusLabel = syncRequise
                        ? 'Synchronisation requise'
                        : estEnRetard
                            ? 'En retard'
                            : cycleActif
                                ? 'Cycle en cours'
                                : 'Aucun cycle actif';
                    const targetUrl = syncRequise
                        ? '/pwa/sync'
                        : `/pwa/pointage-shell?carnet_id=${encodeURIComponent(carnet.id)}`;
                    const targetLabel = syncRequise
                        ? 'Synchroniser pour continuer'
                        : cycleActif
                            ? 'Voir le pointage'
                            : 'Ouvrir le carnet';

                    html += `
                        <article class="card carnet-card mb-3">
                            <div class="carnet-card__header">
                                <div class="carnet-card__identity">
                                    <span class="carnet-number">Carnet n° ${echapperHtml(carnet.numero || '---')}</span>
                                    <span class="carnet-status ${statusClass}">${statusLabel}</span>
                                </div>
                                <div class="carnet-balance">
                                    <span class="carnet-balance__label">Total collecté clôturé</span>
                                    <span class="carnet-balance__amount">${formaterMontant(totalCollecteCloture)} FCFA</span>
                                    <span class="carnet-balance__note">Brut, avant commissions et retraits</span>
                                </div>
                            </div>
                            <div class="carnet-card__body">
                                ${progressionHtml}
                                ${syncRequise ? `
                                    <div class="carnet-notice mt-3" role="status">
                                        <i class="bi bi-cloud-arrow-up fs-5" aria-hidden="true"></i>
                                        <span>Une clôture ou une annulation locale attend la synchronisation. Synchronisez avant d’ouvrir un nouveau cycle.</span>
                                    </div>` : ''}
                            </div>
                            <div class="carnet-card__footer">
                                <div class="carnet-cycle-counts">
                                    <span class="carnet-cycle-count">
                                        ${cyclesAretirer.length} cycle${cyclesAretirer.length > 1 ? 's' : ''} à retirer
                                    </span>
                                    ${syncRequise ? `
                                        <span class="carnet-cycle-count carnet-cycle-count--sync">
                                            ${cyclesEnAttenteSync.length} à synchroniser
                                        </span>` : ''}
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    ${syncRequise ? `
                                        <a href="/pwa/collectes-liste" class="btn btn-outline-secondary">
                                            Corriger les collectes
                                        </a>` : ''}
                                    <a href="${targetUrl}" class="btn btn-primary">
                                        ${targetLabel}
                                        <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                        </article>`;
                }

                container.innerHTML = html;
                container.setAttribute('aria-busy', 'false');
            } catch (error) {
                console.error('Erreur lors du chargement des carnets :', error);
                afficherMessage('Chargement impossible',
                    'Les données locales n’ont pas pu être lues. Vérifiez le stockage de cet appareil puis réessayez.',
                    'danger');
            }
        }

        document.addEventListener('DOMContentLoaded', initCollectePage);
    </script>
@endsection
