@extends('pwa.layouts.app')

@section('header')
<div class="d-flex align-items-center w-100 bg-white py-1">
    <button type="button" onclick="toggleSidebar()" class="btn btn-link text-dark p-0 me-3 border-0"
            aria-label="Ouvrir le menu">
        <i class="bi bi-list fs-3" aria-hidden="true"></i>
    </button>
    <div class="d-flex align-items-center flex-grow-1">
        <h1 class="h5 fw-bold mb-0" style="color:var(--nana-blue)">Mes commissions</h1>
    </div>
</div>
@endsection

@section('content')
<div class="container gains-page py-3">
    <div class="d-flex align-items-end justify-content-between gap-3 mb-2">
        <div>
            <label for="commission-month" class="form-label small fw-semibold text-secondary mb-1">Mois de paie</label>
            <input id="commission-month" type="month" class="form-control form-control-sm">
        </div>
    </div>

    <div id="report-status" class="small text-muted mb-3" role="status" aria-live="polite">
        Chargement du relevé...
    </div>

    <div class="row g-2 mb-3">
        <div class="col-6">
            <div class="card h-100 border-0 shadow-sm rounded-4">
                <div class="card-body py-3">
                    <small class="text-muted d-block">Commission retenue pour le salaire</small>
                    <span id="salary-commission-total" class="fw-bold text-primary fs-5">—</span>
                    <small id="salary-commission-caption" class="text-muted d-block mt-1">Calcul du mois sélectionné</small>
                </div>
            </div>
        </div>
        <div class="col-6">
            <div class="card h-100 border-0 shadow-sm rounded-4">
                <div class="card-body py-3">
                    <small class="text-muted d-block">Commissions attribuées ce mois</small>
                    <span id="attributed-total" class="fw-bold text-dark fs-5">—</span>
                    <small class="text-muted d-block mt-1">Selon la date d’attribution</small>
                </div>
            </div>
        </div>
        <div class="col-6">
            <div class="card h-100 border-0 shadow-sm rounded-4">
                <div class="card-body py-3">
                    <small class="text-muted d-block">Commissions versées ce mois</small>
                    <span id="paid-total" class="fw-bold text-success fs-5">—</span>
                    <small class="text-muted d-block mt-1">Selon la date du versement</small>
                </div>
            </div>
        </div>
        <div class="col-6">
            <div class="card h-100 border-0 shadow-sm rounded-4">
                <div class="card-body py-3">
                    <small class="text-muted d-block">À percevoir</small>
                    <span id="outstanding-total" class="fw-bold text-warning fs-5">—</span>
                    <small class="text-muted d-block mt-1">Tous les mois confondus</small>
                </div>
            </div>
        </div>
    </div>

    <div class="alert alert-light border small text-secondary rounded-4 mb-3">
        La base salariale correspond aux commissions de cycle comptabilisées pour le mois sélectionné.
        Les commissions non versées restent à percevoir, même si elles datent d’un mois précédent.
    </div>

    <ul class="nav nav-pills nav-fill bg-light p-1 rounded-4 shadow-sm mb-3" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active rounded-4" data-bs-toggle="pill" data-bs-target="#month-commissions"
                type="button" role="tab">Détail du mois</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-4" data-bs-toggle="pill" data-bs-target="#outstanding-commissions"
                type="button" role="tab">À percevoir</button>
        </li>
    </ul>

    <div class="tab-content">
        <section class="tab-pane fade show active" id="month-commissions" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0">Attribuées pendant le mois</h6>
                <span id="attributed-count" class="badge bg-light text-secondary rounded-pill">0</span>
            </div>
            <div id="attributed-list" class="mb-4"></div>

            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0">Versées pendant le mois</h6>
                <span id="paid-count" class="badge bg-light text-secondary rounded-pill">0</span>
            </div>
            <div id="paid-list"></div>

            <div class="d-flex justify-content-between align-items-center mt-4 mb-2">
                <h6 class="fw-bold mb-0">Refusées pendant le mois</h6>
                <span id="rejected-count" class="badge bg-light text-secondary rounded-pill">0</span>
            </div>
            <div id="rejected-list"></div>
        </section>

        <section class="tab-pane fade" id="outstanding-commissions" role="tabpanel">
            <p class="small text-muted">Commissions de cycle attribuées et non encore versées, toutes périodes confondues.</p>
            <div id="outstanding-list"></div>
        </section>
    </div>
</div>

<style>
    .gains-page {
        max-width: 860px;
        padding-bottom: max(6rem, env(safe-area-inset-bottom)) !important;
    }

    .gains-page .card {
        border: 1px solid #e5ecea !important;
    }

    .gains-page .text-primary {
        color: var(--nana-blue, #134e5e) !important;
    }

    .gains-page .text-success {
        color: #638f32 !important;
    }

    .gains-page .bg-primary-subtle {
        color: var(--nana-blue, #134e5e) !important;
        background-color: #e8f0f1 !important;
    }

    .gains-page .bg-success-subtle {
        color: #557d2c !important;
        background-color: #edf4e6 !important;
    }

    .gains-page .bg-info-subtle {
        color: var(--nana-blue, #134e5e) !important;
        background-color: #e8f0f1 !important;
    }

    .gains-page .text-info {
        color: var(--nana-blue, #134e5e) !important;
    }

    .gains-page .nav-pills {
        border: 1px solid #e1eae7;
        background-color: #f1f6f4 !important;
    }

    .gains-page .nav-pills .nav-link {
        color: #536560;
    }

    .gains-page .nav-pills .nav-link.active {
        color: #fff;
        background-color: var(--nana-blue, #134e5e);
    }

    .gains-page #commission-month {
        min-height: 42px;
        border-color: #dce5e3;
        border-radius: 10px;
    }

    .gains-page #commission-month:focus {
        border-color: var(--nana-blue, #134e5e);
        box-shadow: 0 0 0 .2rem rgba(19, 78, 94, .12);
    }
</style>

<script type="module">
    import { getAgentDB, getCurrentAgentMatricule, getAgentLastSync } from '/js/db-manager.js';

    const reportUrl = "{{ route('pwa.gains.data') }}";
    const monthInput = document.getElementById('commission-month');
    const reportStatus = document.getElementById('report-status');

    function formatMoney(value) {
        return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(Number(value || 0))} FCFA`;
    }

    function formatDate(value) {
        if (!value) return 'Date non disponible';
        const date = new Date(`${value.slice(0, 10)}T00:00:00`);
        return Number.isNaN(date.getTime()) ? 'Date non disponible' :
            new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium' }).format(date);
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[character]);
    }

    function getCommissionStatus(commission) {
        if (commission.status === 'refuse') {
            return '<span class="badge bg-danger-subtle text-danger">Refusée</span>';
        }
        if (commission.payment_reference) {
            return commission.included_in_salary
                ? '<span class="badge bg-primary-subtle text-primary">Intégrée à la paie</span>'
                : '<span class="badge bg-success-subtle text-success">Versée</span>';
        }
        if (commission.status === 'valide') {
            return '<span class="badge bg-info-subtle text-info">Validée, en attente de versement</span>';
        }
        return '<span class="badge bg-warning-subtle text-warning-emphasis">En attente de validation</span>';
    }

    function renderCommissionRows(containerId, commissions, dateField) {
        const container = document.getElementById(containerId);
        if (!commissions?.length) {
            container.innerHTML = '<div class="text-center text-muted small py-4">Aucune commission pour cette période.</div>';
            return;
        }

        container.innerHTML = commissions.map(commission => {
            const cycleLabel = commission.cycle_uid || `#${commission.cycle_id}`;
            const client = commission.client_name || 'Client non renseigné';
            const carnet = commission.carnet_number ? ` · Carnet ${commission.carnet_number}` : '';
            const date = commission[dateField] || commission.attributed_at;
            const paymentReference = commission.payment_reference
                ? `<div class="small text-muted mt-1">Réf. versement : ${escapeHtml(commission.payment_reference)}</div>`
                : '';

            return `
                <article class="card border-0 shadow-sm rounded-4 mb-2">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <div class="fw-semibold text-dark">${escapeHtml(client)}</div>
                                <div class="small text-muted">Cycle ${escapeHtml(cycleLabel)}${escapeHtml(carnet)}</div>
                                <div class="small text-muted">${escapeHtml(formatDate(date))}</div>
                                ${paymentReference}
                            </div>
                            <div class="text-end flex-shrink-0">
                                <div class="fw-bold text-primary">${formatMoney(commission.amount)}</div>
                                <div class="mt-1">${getCommissionStatus(commission)}</div>
                            </div>
                        </div>
                    </div>
                </article>`;
        }).join('');
    }

    function renderReport(report, stale = false, details = '') {
        document.getElementById('salary-commission-total').textContent =
            report.commission_salary_basis === null ? '—' : formatMoney(report.commission_salary_basis);
        const salaryStatusLabels = {
            brouillon: 'brouillon',
            rejete: 'rejetée',
            valide: 'validée',
            paye: 'payée'
        };
        const salaryStatus = report.salary_status
            ? `Paie ${salaryStatusLabels[report.salary_status] || report.salary_status} · `
            : '';
        document.getElementById('salary-commission-caption').textContent = report.salary_recorded
            ? `Base retenue · ${salaryStatus.replace(' · ', '')}`
            : `${salaryStatus}prévision selon les commissions déjà versées`;
        document.getElementById('attributed-total').textContent =
            report.commission_attributed_total === null ? '—' : formatMoney(report.commission_attributed_total);
        document.getElementById('paid-total').textContent =
            report.commission_paid_total === null ? '—' : formatMoney(report.commission_paid_total);
        document.getElementById('outstanding-total').textContent = formatMoney(report.commission_outstanding_total);

        const attributed = report.attributed_commissions || [];
        const paid = report.paid_commissions || [];
        const rejected = report.rejected_commissions || [];
        const outstanding = report.outstanding_commissions || [];
        document.getElementById('attributed-count').textContent = attributed.length;
        document.getElementById('paid-count').textContent = paid.length;
        document.getElementById('rejected-count').textContent = rejected.length;
        renderCommissionRows('attributed-list', attributed, 'attributed_at');
        renderCommissionRows('paid-list', paid, 'payment_date');
        renderCommissionRows('rejected-list', rejected, 'attributed_at');
        renderCommissionRows('outstanding-list', outstanding, 'attributed_at');

        if (stale) {
            const updated = report.generated_at ? `Dernier rapport reçu le ${formatDate(report.generated_at)}.` : '';
            reportStatus.textContent = [details, updated, 'Données locales : le rapport peut ne pas inclure les changements récents.']
                .filter(Boolean).join(' ');
            reportStatus.className = 'small text-warning-emphasis mb-3';
        } else {
            reportStatus.textContent = `Rapport actualisé le ${new Intl.DateTimeFormat('fr-FR', {
                dateStyle: 'medium',
                timeStyle: 'short'
            }).format(new Date(report.generated_at))}.`;
            reportStatus.className = 'small text-success mb-3';
        }
    }

    function cacheKey(month) {
        const matricule = getCurrentAgentMatricule() || 'agent';
        return `pwa_commission_report_v1_${matricule}_${month}`;
    }

    function getCachedReport(month) {
        try {
            return JSON.parse(localStorage.getItem(cacheKey(month)) || 'null');
        } catch (error) {
            console.error('Le rapport de commissions local est illisible.', error);
            return null;
        }
    }

    async function getOfflineReport(month) {
        const database = getAgentDB();
        if (!database) return null;
        if (!database.isOpen()) await database.open();

        const monthStart = `${month}-01`;
        const pending = (await database.bonus_en_attente.toArray())
            .filter(item => item.cycle_id !== null && item.cycle_id !== undefined)
            .map(item => ({
                id: item.id,
                amount: item.montant,
                motif: item.motif,
                status: item.statut,
                attributed_at: item.date_attribution,
                cycle_id: item.cycle_id
            }));
        const monthPending = pending.filter(item => String(item.attributed_at || '').slice(0, 7) === month);

        return {
            month,
            generated_at: getAgentLastSync(),
            salary_recorded: false,
            salary_status: null,
            commission_salary_basis: null,
            commission_attributed_total: null,
            commission_paid_total: null,
            commission_outstanding_total: pending.reduce((total, item) => total + Number(item.amount || 0), 0),
            attributed_commissions: monthPending,
            paid_commissions: [],
            outstanding_commissions: pending,
            report_complete: false,
            month_start: monthStart
        };
    }

    async function loadReport() {
        const month = monthInput.value;
        if (!month) return;

        reportStatus.textContent = 'Actualisation du relevé...';
        reportStatus.className = 'small text-muted mb-3';
        const url = new URL(reportUrl, window.location.origin);
        url.searchParams.set('month', month);
        url.searchParams.set('matricule', getCurrentAgentMatricule());

        try {
            const response = await fetch(url.toString(), {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) {
                if (response.status === 403 && response.headers.get('content-type')?.includes('application/json')) {
                    const serverError = await response.json();
                    throw new Error(serverError.code === 'account_mismatch'
                        ? 'La session serveur correspond à un autre compte. Reconnectez-vous avec ce matricule pour actualiser les commissions.'
                        : serverError.message || 'Le relevé serveur est temporairement indisponible.');
                }
                throw new Error(response.status === 401
                    ? 'La session serveur a expiré.'
                    : 'Le relevé serveur est temporairement indisponible.');
            }

            const report = await response.json();
            if (!report.success) throw new Error(report.message || 'Le relevé n’a pas pu être chargé.');
            const matricule = getCurrentAgentMatricule();
            const authData = JSON.parse(localStorage.getItem(`auth_v1_${matricule}`) || 'null');
            if (Number(report.agent_id) !== Number(authData?.id)) {
                throw new Error('La session serveur correspond à un autre compte. Reconnectez-vous avec ce matricule pour actualiser les commissions.');
            }
            try {
                localStorage.setItem(cacheKey(month), JSON.stringify(report));
            } catch (storageError) {
                console.error('Le rapport a été chargé mais n’a pas pu être conservé hors ligne.', storageError);
            }
            renderReport(report);
        } catch (error) {
            console.error('Erreur de chargement du relevé de commissions.', error);
            const failureMessage = error instanceof TypeError || !navigator.onLine
                ? 'Serveur injoignable. Affichage des dernières données locales.'
                : error.message;
            const cached = getCachedReport(month);
            if (cached) {
                renderReport(cached, true, failureMessage);
                return;
            }

            try {
                const offlineReport = await getOfflineReport(month);
                if (offlineReport) {
                    renderReport(offlineReport, true,
                        `${failureMessage} Les commissions en attente sont locales; les totaux du mois et la base salariale nécessitent une connexion.`);
                    return;
                }
            } catch (offlineError) {
                console.error('Impossible de lire les commissions locales.', offlineError);
            }

            reportStatus.textContent = `${failureMessage} Aucun relevé local n’est disponible.`;
            reportStatus.className = 'small text-danger mb-3';
        }
    }

    const now = new Date();
    monthInput.value = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
    monthInput.addEventListener('change', loadReport);
    loadReport();
</script>
@endsection
