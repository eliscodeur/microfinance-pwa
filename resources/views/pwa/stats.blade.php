@extends('pwa.layouts.app') 
@section('header')
<div class="d-flex align-items-center w-100 bg-white py-1">
    <button type="button" onclick="toggleSidebar()" class="btn btn-link text-dark p-0 me-3 border-0"
            aria-label="Ouvrir le menu">
        <i class="bi bi-list fs-3" aria-hidden="true"></i>
    </button>
    <div class="d-flex align-items-center flex-grow-1">
        <h1 class="h5 fw-bold mb-0" style="color:var(--nana-blue)">Performances &amp; statistiques</h1>
    </div>
</div>
@endsection
@section('content')
<div class="container-fluid px-3 py-4 stats-page">
    <div class="row g-3 mb-4">
        <div class="col-6">
            <div class="card border-0 shadow-sm rounded-4 bg-gradient-primary text-white p-3 h-100">
                <small class="opacity-75 text-uppercase fw-semibold" style="font-size: 0.75rem;">Volume Global</small>
                <h3 class="fw-bold my-2" id="kpi-volume-global">0 F</h3>
                <small class="opacity-50" style="font-size: 0.7rem;">Depuis mes débuts</small>
            </div>
        </div>

        <div class="col-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white p-3 h-100">
                <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.75rem;">Cycles Terminés</small>
                <h3 class="fw-bold text-dark my-2" id="kpi-cycles-termines">0</h3>
                <small class="text-success fw-medium" style="font-size: 0.7rem;">
                    <i class="bi bi-check-circle-fill"></i> Clôturés à 100%
                </small>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="fw-bold mb-0 text-dark">Évolution des collectes</h6>
            <span class="badge bg-light text-muted rounded-pill px-2 py-1" style="font-size: 0.7rem;">6 derniers mois</span>
        </div>
        
        <div id="chart-evolution" style="min-height: 250px;"></div>
        
        <div id="chart-empty" class="text-center py-5 d-none">
            <i class="bi bi-bar-chart text-muted opacity-50" style="font-size: 2.5rem;"></i>
            <p class="text-muted small mt-2 mb-0">Aucune donnée mensuelle disponible.<br>Synchronisez vos données pour actualiser le graphique.</p>
        </div>
        <p id="stats-last-sync" class="text-muted small border-top pt-3 mt-2 mb-0" aria-live="polite"></p>
        <div id="stats-error" class="alert alert-danger mt-3 mb-0 d-none" role="alert">
            <p id="stats-error-message" class="mb-2"></p>
            <button type="button" id="stats-retry" class="btn btn-sm btn-outline-danger">Réessayer</button>
        </div>
    </div>
</div>

<style>
    .stats-page {
        max-width: 900px;
        padding-bottom: max(6rem, env(safe-area-inset-bottom));
    }

    .bg-gradient-primary {
        background: linear-gradient(135deg, var(--nana-blue, #134e5e) 0%, #0c3944 100%);
    }
</style>
<script src="{{ asset('js/apexcharts.min.js') }}"></script>

<script type="module">
    import { getAgentDB, getAgentLastSync } from '/js/db-manager.js';

    function formatMoney(amount) {
        const value = Number(amount);
        return new Intl.NumberFormat('fr-FR').format(Number.isFinite(value) ? value : 0) + ' F';
    }

    const listMoisMappage = {
        '01': 'Jan', '02': 'Fév', '03': 'Mar', '04': 'Avr', '05': 'Mai', '06': 'Juin',
        '07': 'Juil', '08': 'Aoû', '09': 'Sep', '10': 'Oct', '11': 'Nov', '12': 'Déc'
    };

    function formatLibelleMois(anneeMois) {
        if (!anneeMois || !anneeMois.includes('-')) return anneeMois;
        const [annee, mois] = anneeMois.split('-');
        return listMoisMappage[mois] ? `${listMoisMappage[mois]} ${annee.substring(2)}` : anneeMois;
    }

    async function initialiserInterfaceStats() {
        const chartContainer = document.getElementById('chart-evolution');
        const emptyState = document.getElementById('chart-empty');
        const errorState = document.getElementById('stats-error');
        const errorMessage = document.getElementById('stats-error-message');
        const syncStatus = document.getElementById('stats-last-sync');

        const afficherErreur = (message) => {
            chartContainer.classList.add('d-none');
            emptyState.classList.add('d-none');
            errorMessage.textContent = message;
            errorState.classList.remove('d-none');
            syncStatus.innerText = 'Statistiques locales indisponibles.';
        };

        chartContainer.classList.add('d-none');
        emptyState.classList.add('d-none');
        errorState.classList.add('d-none');
        syncStatus.innerText = 'Chargement des statistiques...';

        const activeDB = getAgentDB();
        if (!activeDB) {
            afficherErreur('Base locale indisponible. Reconnectez-vous à votre espace agent.');
            return;
        }
        
        try {
            if (typeof activeDB.isOpen === 'function' && !activeDB.isOpen()) {
                await activeDB.open();
            }

            const localAgent = await activeDB.agents.limit(1).first();
            if (!localAgent) {
                afficherErreur('Agent introuvable dans les données locales. Reconnectez-vous puis réessayez.');
                return;
            }

            const statsData = await activeDB.agent_stats.get(Number(localAgent.id));
            document.getElementById('kpi-volume-global').innerText = formatMoney(statsData?.volume_historique_global);
            document.getElementById('kpi-cycles-termines').innerText =
                new Intl.NumberFormat('fr-FR').format(Number(statsData?.total_historique_cycles_termines) || 0);

            const lastSync = getAgentLastSync();
            const lastSyncDate = lastSync ? new Date(lastSync) : null;
            syncStatus.innerText = lastSyncDate && Number.isFinite(lastSyncDate.getTime())
                ? `Dernière synchronisation : ${lastSyncDate.toLocaleString('fr-FR')}`
                : 'Aucune synchronisation enregistrée.';

            const courbeData = Array.isArray(statsData?.historique_courbe)
                ? statsData.historique_courbe
                : [];
            if (courbeData.length === 0) {
                emptyState.classList.remove('d-none');
                return;
            }

            const categoriesX = courbeData.map(item => formatLibelleMois(item.mois));
            const dataY = courbeData.map(item => {
                const volume = Number(item.total_volume);
                return Number.isFinite(volume) ? volume : 0;
            });

            const options = {
                chart: {
                    type: 'area',
                    height: 230, 
                    toolbar: { show: false }, 
                    sparkline: { enabled: false },
                    animations: { enabled: true }
                },
                dataLabels: {
                    enabled: true,
                    offsetY: -8,
                    formatter: function (value) {
                        const amount = Number(value) || 0;
                        return new Intl.NumberFormat('fr-FR', {
                            notation: 'compact',
                            maximumFractionDigits: 1
                        }).format(amount) + ' F';
                    },
                    style: {
                        fontSize: '10px',
                        fontWeight: 600,
                        colors: ['#134E5E']
                    },
                    background: {
                        enabled: true,
                        foreColor: '#134E5E',
                        borderRadius: 4,
                        borderWidth: 1,
                        borderColor: '#dce5e3',
                        opacity: 0.9,
                        padding: 4
                    }
                },
                stroke: {
                    curve: 'smooth',
                    width: 2.5, // Ligne légèrement affinée pour écran mobile
                    colors: ['#134E5E']
                },
                fill: {
                    type: 'gradient',
                    gradient: {
                        shadeIntensity: 1,
                        opacityFrom: 0.4,
                        opacityTo: 0.03,
                        stops: [0, 90, 100]
                    }
                },
                series: [{
                    name: 'Volume Collecté',
                    data: dataY
                }],
                xaxis: {
                    categories: categoriesX,
                    labels: {
                        style: { colors: '#6e707e', fontSize: '10px' },
                        hideOverlappingLabels: true, // Empêche les mois de se chevaucher en largeur
                        rotate: 0 // Force l'écriture horizontale pour une lecture facile
                    },
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: {
                    labels: {
                        formatter: function (val) {
                            // Affiche le montant brut formaté proprement sans le suffixe "k"
                            return new Intl.NumberFormat('fr-FR').format(val);
                        },
                        style: { colors: '#6e707e', fontSize: '10px' }
                    }
                },
                // 📱 BULLE D'INFO FIXÉE EN HAUT À DROITE POUR NE PAS ÊTRE MASQUÉE PAR LE POUCE
                tooltip: {
                    shared: true,
                    intersect: false,
                    followCursor: false, 
                    fixed: {
                        enabled: true,
                        position: 'topRight',
                        offsetX: -10,
                        offsetY: -20,
                    },
                    y: {
                        formatter: function (val) { return formatMoney(val); }
                    }
                },
                grid: {
                    borderColor: '#eaecf4',
                    strokeDashArray: 4,
                    padding: { left: 0, right: 10, bottom: 0 } // On serre les marges au maximum
                },
                theme: {
                    monochrome: {
                        enabled: true,
                        color: '#134E5E',
                        shadeTo: 'light',
                        shadeIntensity: 0.65
                    }
                }
            };

            if (typeof window.ApexCharts !== 'function') {
                throw new Error('La bibliothèque du graphique n’a pas pu être chargée.');
            }

            chartContainer.innerHTML = '';
            chartContainer.classList.remove('d-none');
            const chart = new window.ApexCharts(chartContainer, options);
            await chart.render();

        } catch (error) {
            console.error('Erreur au chargement des statistiques locales :', error);
            afficherErreur('Impossible de charger les statistiques. Vérifiez vos données locales puis réessayez.');
        }
    }

    document.getElementById('stats-retry').addEventListener('click', initialiserInterfaceStats);

    // 🚀 EXÉCUTION SÉCURISÉE POUR LES MODULES JS
    if (document.readyState === "loading") {
        document.addEventListener('DOMContentLoaded', initialiserInterfaceStats);
    } else {
        initialiserInterfaceStats();
    }
</script>
@endsection


