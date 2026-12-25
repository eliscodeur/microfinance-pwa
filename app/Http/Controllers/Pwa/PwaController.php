<?php
namespace App\Http\Controllers\Pwa;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Bonus;
use App\Models\Carnet;
use App\Models\Client;
use App\Models\Cycle;
use App\Models\Paiement;
use App\Models\Salaire;
use App\Models\SyncBatch;
use App\Models\SyncHistory;
use App\Services\PayrollService;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PwaController extends Controller
{
    // Affiche le cockpit (Accueil)
    public function index()
    {
        return response()
            ->view('pwa.index')
            ->header('Cache-Control', 'no-cache, must-revalidate');
    }

    // Affiche la page de collecte
    public function showCarnets($id = null)
    {
        // On protège aussi cette page contre le cache
        return response()
            ->view('pwa.carnets');
    }

    // Affiche la liste des clients
    public function clients()
    {
        return view('pwa.clients');
    }

    // API de synchronisation initiale
    public function getInitialData(Request $request)
    {
        try {
            /** @var \App\Models\User $user */
            $user  = Auth::user();
            $agent = $user?->agent;

            if (! $agent) {
                return response()->json(['error' => 'Profil agent non trouvé'], 404);
            }
            $requestedMatricule = $request->query('matricule');
            if ($requestedMatricule && ! hash_equals((string) $agent->code_agent, (string) $requestedMatricule)) {
                return response()->json([
                    'success' => false,
                    'code' => 'account_mismatch',
                    'message' => 'La session serveur ne correspond pas au compte local.',
                ], 403);
            }
            if (! $agent->actif) {
                return response()->json(['error' => 'Compte agent désactivé'], 403);
            }

            // 1. VERIFICATION ADMIN
            if (! $agent->can_sync) {
                return response()->json([
                    'error'   => 'Synchronisation non autorisée.',
                    'message' => 'Veuillez demander l\'activation à votre administrateur.',
                ], 403);
            }

            // 2. Récupération des clients (uniquement tontine active)
            $clients = Client::whereHas('carnets', function ($query) use ($agent) {
                $query->where('agent_id', $agent->id)
                    ->where('type', 'tontine')
                    ->where('statut', 'actif');
            })->get();

            $clientIds = $clients->pluck('id');

            // 3. Récupération des carnets actifs
            $carnets = Carnet::whereIn('client_id', $clientIds)
                ->where('agent_id', $agent->id)
                ->where('statut', 'actif')
                ->where('type', 'tontine')
                ->with('categoryTontine')
                ->withCount(['cycles as total_cycles_termines' => fn($q) => $q->where('statut', 'termine')])
                ->get()
                ->map(function ($carnet) {
                    $data = $carnet->toArray();
                    if ($carnet->categoryTontine) {
                        $data['nombre_cycles'] = $carnet->categoryTontine->nombre_cycles;
                        $data['nom_categorie'] = $carnet->categoryTontine->libelle;
                    }

                    return $data;
                });

            $carnetIds = $carnets->pluck('id');

            // 4. Récupération des cycles avec calcul du solde restant net
            $cycles = Cycle::whereIn('carnet_id', $carnetIds)
                ->where('agent_id', $agent->id)
                ->visibleForAgentSync()
                ->with(['collectes', 'retraits']) // Eager loading pour les calculs
                ->get()
                ->map(function ($cycle) {
                    $cycle->cycle_uid = $cycle->cycle_uid ?: (string) $cycle->id;

                    // Calcul du solde net (Collectes - Commission - Retraits)
                    $totalColl  = (float) $cycle->collectes->sum('montant');
                    $totalRetr  = (float) $cycle->retraits->sum('montant_net');
                    $commission = (float) ($cycle->montant_journalier ?? 0);

                    $cycle->solde_restant_net = max(0, $totalColl - $commission - $totalRetr);

                    // On injecte le cycle_uid dans les retraits pour Dexie
                    $cycle->retraits->each(function ($r) use ($cycle) {
                        $r->cycle_uid = $cycle->cycle_uid;
                        $r->synced    = 1;
                    });

                    return $cycle;
                });

            // 5. Extraction des données à plat (Collectes et Retraits)
            $cycleUidMap = $cycles->pluck('cycle_uid', 'id');

            $collectes = $cycles->pluck('collectes')->flatten()->map(function ($c) use ($cycleUidMap) {
                $c->cycle_id = (string) ($cycleUidMap[$c->cycle_id] ?? $c->cycle_id);
                $c->synced   = 1;
                return $c;
            });

            $retraits       = $cycles->pluck('retraits')->flatten();
            $bonusEnAttente = Bonus::where('agent_id', $agent->id)
                ->where('statut', 'en_attente')
                ->orderBy('date_attribution', 'desc')
                ->get();

            // 🆕 7. Récupération de l'historique des paiements validés (Limité à 10, Nettoyés pour Dexie)
            $historiquePaiements = Paiement::where('agent_id', $agent->id)
                ->with(['bonuses']) // Charge les lignes associées
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            // 📊 Calcul des statistiques historiques pour la courbe (CORRIGÉ)
            $debutPeriodeHistorique = now()->subMonths(5)->startOfMonth();
            $historiqueVolumeMensuel = DB::table('collectes')
                ->join('cycles', 'collectes.cycle_id', '=', 'cycles.id')
                ->join('carnets', 'cycles.carnet_id', '=', 'carnets.id')
                ->where('carnets.agent_id', $agent->id) // CORRIGÉ : Passage direct par carnets.agent_id
                ->where('collectes.created_at', '>=', $debutPeriodeHistorique)
                ->select(
                    DB::raw("DATE_FORMAT(collectes.created_at, '%Y-%m') as mois"),
                    DB::raw("SUM(collectes.montant) as total_volume")
                )
                ->groupBy('mois')
                ->orderBy('mois', 'asc')
                ->get();

            // Volume total brassé par l'agent depuis ses débuts (CORRIGÉ)
            $volumeHistoriqueGlobal = DB::table('collectes')
                ->join('cycles', 'collectes.cycle_id', '=', 'cycles.id')
                ->join('carnets', 'cycles.carnet_id', '=', 'carnets.id')
                ->where('carnets.agent_id', $agent->id) // CORRIGÉ
                ->sum('collectes.montant');

            // Compteur cumulé des cycles clôturés à 100% dans sa carrière (CORRIGÉ)
            $totalHistoriqueCyclesTermines = DB::table('cycles')
                ->join('carnets', 'cycles.carnet_id', '=', 'carnets.id')
                ->where('carnets.agent_id', $agent->id) // CORRIGÉ
                ->where('cycles.statut', 'termine')
                ->count();

            // 6. Historique de synchro
            $existingSync = SyncHistory::where('agent_id', $agent->id)
                ->where('sync_uuid', 'like', 'initial-sync-' . $agent->id . '-%')
                ->exists();

            if (! $existingSync) {
                SyncHistory::create([
                    'agent_id'      => $agent->id,
                    'sync_uuid'     => 'initial-sync-' . $agent->id . '-' . now()->timestamp,
                    'nb_collectes'  => $collectes->count(),
                    'nb_cycles'     => $cycles->count(),
                    'total_montant' => 0,
                    'status'        => 'success',
                    'ip_address'    => request()->ip(),
                ]);
            }

            $syncBatches = SyncBatch::where('agent_id', $agent->id)
                ->latest()
                ->take(10)
                ->get(['id', 'sync_uuid', 'status', 'nb_collectes', 'total_montant', 'nb_cycles', 'created_at']);

            // 7. Verrouillage et réponse
            $agent->update(['can_sync' => false]);

            return response()->json([
                'success'              => true,
                'agent'                => [
                    'id'        => $agent->id,
                    'nom'       => $agent->nom ?? $user->name,
                    'matricule' => $user->username,
                    'pin_hash'  => $agent->pin_hash, // CRITIQUE pour le mode offline
                    'photo'     => $agent->image ? (filter_var($agent->image, FILTER_VALIDATE_URL) ? $agent->image : asset('storage/' . $agent->image)) : null,
                ],
                'server_time'          => now()->toIso8601String(),
                'offline_access_until' => now()->addDays(7)->toIso8601String(),
                'clients'              => $clients,
                'carnets'              => $carnets,
                'cycles'               => $cycles->makeHidden(['collectes', 'retraits']),
                'collectes'            => $collectes,
                'retraits'             => $retraits,
                'bonus_en_attente'     => $bonusEnAttente->toArray(),
                'historique_paiements' => $historiquePaiements->toArray(),

                // 📊 Transmission du bloc de données statistiques au JSON
                'stats_performance'    => [
                    'historique_courbe'                => $historiqueVolumeMensuel,
                    'volume_historique_global'         => (float) ($volumeHistoriqueGlobal ?? 0),
                    'total_historique_cycles_termines' => (int) $totalHistoriqueCyclesTermines,
                ],
                'sync_batches'         => $syncBatches,
                'server_date'          => now()->format('Y-m-d'),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                $e->getMessage(),
                'line'    => $e->getLine(), // Optionnel pour le debug
            ], 500);
        }
    }

    public function updatePinHash(Request $request)
    {
        $request->validate([
            'matricule' => 'required|string|max:64',
            'pin_hash'  => ['required', 'string', 'regex:/^[a-f0-9]{64}$/i'],
        ]);

        $agent = $request->user()?->agent;
        if (! $agent || ! hash_equals((string) $agent->code_agent, (string) $request->matricule)) {
            return response()->json(['success' => false, 'message' => 'Accès refusé.'], 403);
        }

        $agent->update(['pin_hash' => $request->pin_hash]);

        return response()->json(['success' => true]);
    }
    public function lockSync(Request $request)
    {
        $user  = Auth::user();
        $agent = $user->agent;

        if ($agent) {
            // On verrouille la synchro immédiatement après le succès
            $agent->update(['can_sync' => false]);
            return response()->json(['message' => 'Synchro verrouillée avec succès'], 200);
        }

        return response()->json(['error' => 'Agent non trouvé'], 404);
    }

    /**
     * Affiche la page de pointage pour un carnet spécifique
     * * @param int $carnetId
     */
    public function pointage(int $carnetId)
    {
        // 1. On récupère le carnet avec ses relations pour l'affichage initial (si en ligne)
        // Sinon, Blade affichera une structure vide que JS remplira via Dexie
        $carnet = Carnet::with(['client', 'cycles' => function ($q) {
            $q->visibleForAgentSync();
        }])->find($carnetId);

        // 2. Préparation des données pour la vue
        // On passe $carnetId explicitement pour que le JS de la page sache quoi chercher dans Dexie
        return response()
            ->view('pwa.pointage', [
                'carnetId' => $carnetId,
                'carnet'   => $carnet, // Optionnel : utile pour le premier chargement en ligne
            ])
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }
    public function pointageShell()
    {
        // On ne cherche rien en BDD. On renvoie la vue vide.
        // Le JS récupérera le carnet_id dans l'URL et chargera Dexie.
        return response()
            ->view('pwa.pointage', [
                'carnetId' => null,
                'carnet'   => null,
            ])
            ->header('Cache-Control', 'no-cache, must-revalidate');
    }

    public function showSyncPage()
    {
        return view('pwa.sync');
    }

    public function gainsData(Request $request, PayrollService $payrollService)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'matricule' => ['nullable', 'string', 'max:64'],
        ]);

        $agent = $request->user()?->agent;
        $requestedMatricule = $validated['matricule'] ?? null;
        if ($agent && $requestedMatricule && ! hash_equals((string) $agent->code_agent, $requestedMatricule)) {
            return response()->json([
                'success' => false,
                'code' => 'account_mismatch',
                'message' => 'La session serveur ne correspond pas au compte local.',
            ], 403);
        }
        if (! $agent || ! $agent->actif) {
            return response()->json([
                'success' => false,
                'message' => 'Le compte agent est introuvable ou désactivé.',
            ], 403);
        }

        $month = $validated['month'] ?? now()->format('Y-m');
        $periodStart = Carbon::parse($month . '-01')->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $attributedCommissions = Bonus::query()
            ->with(['cycle.carnet.client', 'paiement'])
            ->where('agent_id', $agent->id)
            ->whereNotNull('cycle_id')
            ->where('statut', '!=', 'refuse')
            ->whereBetween('date_attribution', [
                $periodStart->toDateString(),
                $periodEnd->toDateString(),
            ])
            ->orderByDesc('date_attribution')
            ->get();

        $rejectedCommissions = Bonus::query()
            ->with(['cycle.carnet.client', 'paiement'])
            ->where('agent_id', $agent->id)
            ->whereNotNull('cycle_id')
            ->where('statut', 'refuse')
            ->whereBetween('date_attribution', [
                $periodStart->toDateString(),
                $periodEnd->toDateString(),
            ])
            ->orderByDesc('date_attribution')
            ->get();

        $paidCommissions = Bonus::query()
            ->with(['cycle.carnet.client', 'paiement'])
            ->where('agent_id', $agent->id)
            ->whereNotNull('cycle_id')
            ->whereHas('paiement', function ($query) use ($periodStart, $periodEnd) {
                $query->whereBetween('created_at', [$periodStart, $periodEnd])
                    ->where('type', '!=', 'rejet');
            })
            ->get()
            ->sortByDesc(fn (Bonus $bonus) => $bonus->paiement?->created_at)
            ->values();

        $outstandingCommissions = Bonus::query()
            ->with(['cycle.carnet.client', 'paiement'])
            ->where('agent_id', $agent->id)
            ->whereNotNull('cycle_id')
            ->whereNull('paiement_id')
            ->where('statut', 'en_attente')
            ->orderByDesc('date_attribution')
            ->get();

        $savedSalary = Salaire::query()
            ->where('agent_id', $agent->id)
            ->where('mois', $periodStart->month)
            ->where('annee', $periodStart->year)
            ->first(['commission_cycle', 'statut']);

        $salaryIsFinal = $savedSalary
            && in_array(strtolower((string) $savedSalary->statut), ['valide', 'paye'], true);

        $payrollCalculation = $salaryIsFinal
            ? null
            : $payrollService->calculerCommissionGlobaleCarnets(
                $agent,
                $periodStart->toDateString(),
                $periodEnd->toDateString()
            );

        $formatCommission = static function (Bonus $bonus): array {
            $cycle = $bonus->cycle;
            $client = $cycle?->carnet?->client;
            $payment = $bonus->paiement;
            $clientName = trim(($client?->prenom ?? '') . ' ' . ($client?->nom ?? ''));

            return [
                'id' => $bonus->id,
                'amount' => (float) $bonus->montant,
                'motif' => $bonus->motif,
                'status' => $bonus->statut,
                'attributed_at' => $bonus->date_attribution?->toDateString(),
                'cycle_id' => $bonus->cycle_id,
                'cycle_uid' => $cycle?->cycle_uid,
                'cycle_status' => $cycle?->statut,
                'cycle_started_at' => $cycle?->date_debut?->toDateString(),
                'carnet_number' => $cycle?->carnet?->numero,
                'client_name' => $clientName !== '' ? $clientName : null,
                'payment_reference' => $payment?->reference,
                'payment_date' => $payment?->created_at?->toIso8601String(),
                'included_in_salary' => (bool) $payment?->inclus_dans_salaire_at,
            ];
        };

        return response()->json([
            'success' => true,
            'agent_id' => $agent->id,
            'month' => $month,
            'generated_at' => now()->toIso8601String(),
            'salary_recorded' => (bool) $salaryIsFinal,
            'salary_status' => $savedSalary?->statut,
            'commission_salary_basis' => $salaryIsFinal
                ? (float) $savedSalary->commission_cycle
                : (float) ($payrollCalculation['montant_total_commission_cycle'] ?? 0),
            'commission_attributed_total' => (float) $attributedCommissions->sum('montant'),
            'commission_paid_total' => (float) $paidCommissions->sum('montant'),
            'commission_outstanding_total' => (float) $outstandingCommissions->sum('montant'),
            'attributed_commissions' => $attributedCommissions->map($formatCommission)->values(),
            'rejected_commissions' => $rejectedCommissions->map($formatCommission)->values(),
            'paid_commissions' => $paidCommissions->map($formatCommission)->values(),
            'outstanding_commissions' => $outstandingCommissions->map($formatCommission)->values(),
        ]);
    }

    public function cyclesList()
    {
        return view('pwa.cycles-list');
    }
    public function collectesList()
    {
        return view('pwa.collectes-list');
    }

    public function checkAgentStatus(string $matricule)
    {
        $agent = request()->user()?->agent;
        if (! $agent || ! hash_equals((string) $agent->code_agent, $matricule)) {
            return response()->json(['actif' => false, 'message' => 'Accès refusé.'], 403);
        }

        return response()->json([
            'actif' => (bool) $agent->actif,
            'nom'   => $agent->nom,
        ]);
    }

    public function checkSyncPermission(Request $request)
    {
        $agent = $request->user()?->agent;
        $matricule = $request->query('matricule');

        if (! $agent || ! hash_equals((string) $agent->code_agent, (string) $matricule)) {
            return response()->json([
                'can_sync' => false,
                'code' => 'account_mismatch',
                'message' => 'La session serveur ne correspond pas au compte local.',
            ], 403);
        }

        return response()->json(['can_sync' => (bool) $agent->can_sync]);
    }

    /**
     * Alias ou autre point d'entrée qui redirige vers la même vérification.
     */
    public function checkPermission(Request $request)
    {
        // On passe l'objet $request pour que la query string soit lue correctement
        return $this->checkSyncPermission($request);
    }

    public function showSecurityPin()
    {
        return view('pwa.pin');
    }

}
