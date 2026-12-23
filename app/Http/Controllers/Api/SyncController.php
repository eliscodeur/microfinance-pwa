<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Bonus;
use App\Models\Carnet;
use App\Models\Client;
use App\Models\Collecte;
use App\Models\Cycle;
use App\Models\Paiement;
use App\Models\SyncBatch;
use App\Models\SyncBatchCollecte;
use App\Models\SyncBatchCycle;
use App\Services\SyncFinalizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncController extends Controller
{
    private SyncFinalizationService $finalizationService;

    public function __construct(SyncFinalizationService $finalizationService)
    {
        $this->finalizationService = $finalizationService;
    }
    /**
     * Point d'entrée synchronisation montante (Mobile → Serveur).
     */
    public function synchroniser(Request $request): JsonResponse
    {
        return $this->store($request);
    }

    /**
     * Payload complet pour l'agent (Serveur → Mobile).
     * Utilisé à la première connexion et après chaque validation.
     */
    public function getInitialData(): JsonResponse
    {
        $agent = Auth::user()->agent;

        if (! $agent) {
            return response()->json(['success' => false, 'message' => 'Agent non trouvé'], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->buildSyncPayload($agent),
        ]);
    }

    /**
     * Reçoit et stocke les données offline de l'agent.
     */
    // public function store(Request $request): JsonResponse
    // {
    //     $request->validate([
    //         'matricule' => 'required|string',
    //         'sync_uuid' => 'required|string',
    //         'cycles'    => 'nullable|array',
    //         'collectes' => 'nullable|array',
    //     ]);

    //     $agent = Agent::where('code_agent', $request->matricule)->first();

    //     if (! $agent || ! $agent->can_sync) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Synchronisation interdite ou agent introuvable.',
    //         ], 403);
    //     }

    //     Auth::login($agent->user);
    //     // Idempotence — on retourne le batch existant si déjà reçu
    //     $existingBatch = SyncBatch::where('sync_uuid', $request->sync_uuid)->first();
    //     if ($existingBatch) {
    //         return response()->json([
    //             'success' => true,
    //             'message' => $this->batchMessage($existingBatch),
    //             'batch'   => $this->serializeBatch($existingBatch),
    //             'data'    => $existingBatch->status === 'approved'
    //                 ? $this->buildSyncPayload($agent)
    //                 : null,
    //         ]);
    //     }

    //     DB::beginTransaction();
    //     try {
    //         $collectes = $request->input('collectes', []);
    //         $cycles    = $request->input('cycles', []);

    //         $batch = SyncBatch::create([
    //             'agent_id'      => $agent->id,
    //             'sync_uuid'     => $request->sync_uuid,
    //             'agents'        => $request->input('agents'),
    //             'status'        => 'pending_review',
    //             'nb_collectes'  => count($collectes),
    //             'nb_cycles'     => count($cycles),
    //             'total_montant' => collect($collectes)->sum('montant'),
    //         ]);

    //         // On bloque l'agent dès réception pour éviter les doubles envois
    //         $agent->update(['can_sync' => false]);

    //         $cycleMap = $this->storeBatchCycles($batch, $cycles, $agent->id);
    //         $this->storeBatchCollectes($batch, $collectes, $agent->id, $cycleMap);

    //         DB::commit();

    //         return response()->json([
    //             'success' => true,
    //             'batch'   => $this->serializeBatch($batch),
    //         ], 202);

    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         Log::error('SyncController@store — Erreur: ' . $e->getMessage(), [
    //             'agent'     => $request->matricule,
    //             'sync_uuid' => $request->sync_uuid,
    //         ]);
    //         return response()->json(['success' => false, 'message' => 'Erreur serveur'], 500);
    //     }
    // }

    /**
     * Reçoit et stocke les données offline de l'agent. Applique le principe du "tout ou rien" avec détection automatique des conflits Bureau vs Terrain.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'matricule'                   => ['required', 'string', 'max:64'],
            'sync_uuid'                   => ['required', 'string', 'max:191'],
            'cycles'                      => ['nullable', 'array', 'max:500'],
            'cycles.*.cycle_uid'          => ['required', 'string', 'max:191'],
            'cycles.*.carnet_id'          => ['required', 'integer', 'exists:carnets,id'],
            'cycles.*.client_id'          => ['required', 'integer', 'exists:clients,id'],
            'cycles.*.montant_journalier' => ['required', 'numeric', 'min:1'],
            'cycles.*.statut'             => ['nullable', 'in:en_cours,termine,annule'],
            'collectes'                   => ['nullable', 'array', 'max:2000'],
            'collectes.*.collecte_uid'    => ['required', 'string', 'max:191'],
            'collectes.*.cycle_uid'       => ['required', 'string', 'max:191'],
            'collectes.*.client_id'       => ['required', 'integer', 'exists:clients,id'],
            'collectes.*.montant'         => ['required', 'numeric', 'min:1'],
            'collectes.*.pointage'        => ['required', 'integer', 'min:1', 'max:31'],
            'collectes.*.date_saisie'     => ['required', 'date'],
            'agents'                      => ['nullable', 'array', 'max:1'],
            'agents.*.id'                 => ['required', 'integer'],
            'agents.*.pin_hash'           => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/i'],
        ]);

        $agent = $request->user()?->agent;

        if (! $agent || ! $agent->actif) {
            return response()->json([
                'success' => false,
                'message' => 'Synchronisation interdite ou compte agent non autorisé.',
            ], 403);
        }
        if (! hash_equals((string) $agent->code_agent, (string) $request->matricule)) {
            return response()->json([
                'success' => false,
                'code'    => 'account_mismatch',
                'message' => 'La session serveur ne correspond pas au compte local.',
            ], 403);
        }
        if (! $agent->can_sync) {
            return response()->json([
                'success' => false,
                'message' => 'Synchronisation interdite ou compte agent non autorisé.',
            ], 403);
        }

        // Idempotence — on retourne le batch existant si déjà reçu
        $existingBatch = SyncBatch::where('sync_uuid', $request->sync_uuid)->first();
        if ($existingBatch) {
            if ((int) $existingBatch->agent_id !== (int) $agent->id) {
                return response()->json(['success' => false, 'message' => 'Identifiant de synchronisation déjà utilisé.'], 409);
            }

            return response()->json([
                'success' => true,
                'message' => $this->batchMessage($existingBatch),
                'batch'   => $this->serializeBatch($existingBatch),
                'data'    => $existingBatch->status === 'approved'
                    ? $this->buildSyncPayload($agent)
                    : null,
            ]);
        }

        foreach ($request->input('agents', []) as $agentData) {
            if ((int) ($agentData['id'] ?? 0) !== (int) $agent->id) {
                return response()->json(['success' => false, 'message' => 'Données agent non autorisées.'], 403);
            }
        }

        $cycles          = $request->input('cycles', []);
        $collectes       = $request->input('collectes', []);
        $submittedCycles = collect($cycles)->keyBy('cycle_uid');

        foreach ($cycles as $cycleData) {
            $carnet = Carnet::where('id', $cycleData['carnet_id'])
                ->where('agent_id', $agent->id)
                ->first();

            if (! $carnet || (int) $carnet->client_id !== (int) $cycleData['client_id']) {
                return response()->json(['success' => false, 'message' => 'Un cycle concerne un carnet non attribué à cet agent.'], 422);
            }
        }

        foreach ($collectes as $collecteData) {
            $cycleUid = $collecteData['cycle_uid'];
            $cycle    = Cycle::where('cycle_uid', $cycleUid)
                ->where('agent_id', $agent->id)
                ->first();
            $newCycle      = $submittedCycles->get($cycleUid);
            $cycleClientId = $cycle?->client_id ?? ($newCycle['client_id'] ?? null);

            if (! $cycleClientId || (int) $cycleClientId !== (int) $collecteData['client_id']) {
                return response()->json(['success' => false, 'message' => 'Une collecte concerne un cycle non attribué à cet agent.'], 422);
            }
        }

        DB::beginTransaction();
        try {
            // =========================================================================
            // 1. VÉRIFICATION DES CONFLITS SUR LES NOUVEAUX CYCLES (Création concurrente)
            // =========================================================================
            foreach ($cycles as $cycleData) {
                $cycleUid = $cycleData['cycle_uid'] ?? null;
                $carnetId = $cycleData['carnet_id'] ?? null;
                $statut   = $cycleData['statut'] ?? 'en_cours';

                if ($carnetId && $statut === 'en_cours') {
                    $cycleActifServeur = Cycle::where('carnet_id', $carnetId)
                        ->where('statut', 'en_cours')
                        ->where('cycle_uid', '!=', $cycleUid)
                        ->lockForUpdate()
                        ->first();

                    if ($cycleActifServeur) {
                        DB::rollBack();
                        $carnetNumero = $cycleActifServeur->carnet->numero ?? "#{$carnetId}";

                        return response()->json([
                            'success' => false,
                            'motif'   => 'conflit_cycle_existant',
                            'message' => "Synchronisation refusée : Un cycle est déjà en cours sur le serveur pour le carnet {$carnetNumero} (ouvert au bureau). Veuillez actualiser vos données.",
                        ], 422);
                    }
                }
            }

            // =========================================================================
            // 2. VÉRIFICATION DES CONFLITS & CLÔTURE AUTOMATIQUE SUR LES COLLECTES
            // =========================================================================
            $pointagesParCycle = [];
            foreach ($collectes as $col) {
                $cycleUid = $col['cycle_uid'] ?? null;
                if ($cycleUid) {
                    $pointagesParCycle[$cycleUid] = ($pointagesParCycle[$cycleUid] ?? 0) + (int) ($col['pointage'] ?? 1);
                }
            }

            foreach ($pointagesParCycle as $cycleUid => $pointsLocaux) {
                $serverCycle = Cycle::with('carnet')
                    ->where('cycle_uid', $cycleUid)
                    ->lockForUpdate()
                    ->first();

                if ($serverCycle) {
                    $carnetNumero = $serverCycle->carnet->numero ?? "#{$serverCycle->carnet_id}";

                    // Cas A : Le cycle a déjà été clôturé entre-temps (ex: paiement au bureau)
                    if ($serverCycle->statut === 'termine') {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'motif'   => 'cycle_deja_cloture',
                            'message' => "Synchronisation refusée : Le cycle du carnet {$carnetNumero} est déjà clôturé sur le serveur (paiement enregistré au bureau). Actualisez vos données pour régulariser.",
                        ], 422);
                    }

                    // Calculs des objectifs
                    $totalServeur = (int) $serverCycle->collectes()->sum('pointage');
                    $objectifMax  = (int) ($serverCycle->nombre_jours_objectif ?? 31);
                    $nouveauTotal = $totalServeur + $pointsLocaux;
                    $restants     = max(0, $objectifMax - $totalServeur);

                    // Cas B : Dépassement d'objectif -> Refus net
                    if ($nouveauTotal > $objectifMax) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'motif'   => 'depassement_objectif',
                            'message' => "Synchronisation refusée : Dépassement d'objectif sur le carnet {$carnetNumero}. Vous tentez d'envoyer {$pointsLocaux} pointage(s) alors qu'il n'en reste que {$restants} disponible(s) sur le serveur (encaissement effectué au bureau). Régularisation requise.",
                        ], 422);
                    }

                    // Cas C : Atteinte exacte de l'objectif -> Validation et clôture automatique
                    if ($nouveauTotal === $objectifMax) {
                        $serverCycle->statut              = 'termine';
                        $serverCycle->date_cloture_reelle = now()->toDateString();
                        $serverCycle->save();
                    }
                }
            }

            // =========================================================================
            // 3. ENREGISTREMENT DU BATCH (Si tout est conforme)
            // =========================================================================
            $batch = SyncBatch::create([
                'agent_id'      => $agent->id,
                'sync_uuid'     => $request->sync_uuid,
                'agents'        => $request->input('agents'),
                'status'        => 'pending_review',
                'nb_collectes'  => count($collectes),
                'nb_cycles'     => count($cycles),
                'total_montant' => collect($collectes)->sum('montant'),
            ]);

            // On bloque l'agent dès réception pour éviter les doubles envois
            $agent->update(['can_sync' => false]);

            $cycleMap = $this->storeBatchCycles($batch, $cycles, $agent->id);
            $this->storeBatchCollectes($batch, $collectes, $agent->id, $cycleMap);

            DB::commit();

            return response()->json([
                'success' => true,
                'batch'   => $this->serializeBatch($batch),
            ], 202);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('SyncController@store — Erreur: ' . $e->getMessage(), [
                'agent'     => $request->matricule,
                'sync_uuid' => $request->sync_uuid,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Erreur serveur lors de la synchronisation.',
            ], 500);
        }
    }

    /**
     * Délègue la finalisation au service dédié.
     * Appelée par l'admin depuis le back-office.
     */
    public function finalizeBatch(SyncBatch $batch, ?int $adminId = null): void
    {
        $this->finalizationService->handle($batch, $adminId ?? auth()->id());
    }

    /**
     * Statut d'un batch — polling depuis le mobile.
     */
    public function batchStatus(string $syncUuid): JsonResponse
    {
        $agent = auth()->user()?->agent;
        if (! $agent || ! $agent->actif) {
            return response()->json(['status' => 'forbidden'], 403);
        }
        $matricule = request()->query('matricule');
        if ($matricule && ! hash_equals((string) $agent->code_agent, (string) $matricule)) {
            return response()->json([
                'status'  => 'forbidden',
                'code'    => 'account_mismatch',
                'message' => 'La session serveur ne correspond pas au compte local.',
            ], 403);
        }

        $batch = SyncBatch::where('sync_uuid', $syncUuid)
            ->where('agent_id', $agent->id)
            ->first();

        if (! $batch) {
            return response()->json(['status' => 'not_found'], 404);
        }

        $response = [
            'status' => $batch->status,
            'batch'  => $this->serializeBatch($batch),
        ];

        if ($batch->status === 'approved') {
            $response['data'] = $this->buildSyncPayload($batch->agent);
        }

        return response()->json($response);
    }

    public function cancelBatch(string $syncUuid): JsonResponse
    {
        $agent = auth()->user()?->agent;
        if (! $agent || ! $agent->actif) {
            return response()->json(['success' => false, 'message' => 'Compte agent non autorisé.'], 403);
        }
        $matricule = request()->query('matricule');
        if ($matricule && ! hash_equals((string) $agent->code_agent, (string) $matricule)) {
            return response()->json([
                'success' => false,
                'code'    => 'account_mismatch',
                'message' => 'La session serveur ne correspond pas au compte local.',
            ], 403);
        }

        $batch = SyncBatch::where('sync_uuid', $syncUuid)
            ->where('agent_id', $agent->id)
            ->first();

        if (! $batch) {
            return response()->json(['success' => false, 'message' => 'Synchronisation introuvable.'], 404);
        }

        if ($batch->status !== 'pending_review') {
            return response()->json(['success' => false, 'message' => 'Cette synchronisation ne peut plus être annulée.'], 409);
        }

        DB::transaction(function () use ($batch) {
            $batch->update([
                'status'       => 'cancelled',
                'cancelled_at' => now(),
            ]);
        });

        return response()->json(['success' => true, 'status' => 'cancelled']);
    }

    /**
     * Enregistre les cycles temporaires et retourne le map [cycle_uid => batch_cycle_id].
     */
    private function storeBatchCycles(SyncBatch $batch, array $cycles, int $agentId): array
    {
        $cycleMap = [];

        foreach ($cycles as $cycleData) {
            $uid = $cycleData['cycle_uid'] ?? $cycleData['id'] ?? null;
            if (! $uid) {
                continue;
            }

            $batchCycle = SyncBatchCycle::create([
                'sync_batch_id'         => $batch->id,
                'cycle_uid'             => $uid,
                'carnet_id'             => $cycleData['carnet_id'],
                'client_id'             => $cycleData['client_id'],
                'agent_id'              => $agentId,
                'montant_journalier'    => $cycleData['montant_journalier'],
                'nombre_jours_objectif' => $cycleData['nombre_jours_objectif'] ?? 31,
                'statut'                => $cycleData['statut'] ?? 'en_cours',
                'date_debut'            => Carbon::parse($cycleData['date_debut'] ?? now())->toDateTimeString(),
                'payload'               => $cycleData,
            ]);

            $cycleMap[$uid] = $batchCycle->id;
        }

        return $cycleMap;
    }

    /**
     * Enregistre les collectes temporaires.
     */
    private function storeBatchCollectes(SyncBatch $batch, array $collectes, int $agentId, array $cycleMap): void
    {
        foreach ($collectes as $colData) {
            $cycleRef = $colData['cycle_uid'] ?? $colData['cycle_id'] ?? null;

            SyncBatchCollecte::create([
                'sync_batch_id'       => $batch->id,
                'sync_batch_cycle_id' => $cycleMap[$cycleRef] ?? null,
                'collecte_uid'        => $colData['collecte_uid'],
                'cycle_uid'           => $colData['cycle_uid'] ?? null,
                'cycle_ref'           => $colData['cycle_id'] ?? null,
                'client_id'           => $colData['client_id'],
                'agent_id'            => $agentId,
                'montant'             => $colData['montant'],
                'pointage'            => $colData['pointage'] ?? 1,
                'date_saisie'         => Carbon::parse($colData['date_saisie'] ?? now())->toDateTimeString(),
                'payload'             => $colData,
            ]);
        }
    }

    private function buildSyncPayload(Agent $agent): array
    {
        // 1. Correction de la récupération des clients via les carnets de l'agent
        $clients = Client::whereHas('carnets', function ($q) use ($agent) {
            $q->where('agent_id', $agent->id)
                ->where('statut', 'actif')
                ->where('type', 'tontine');
        })
            ->get();

        $clientIds = $clients->pluck('id');

        // 2. Récupération des carnets de l'agent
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

        $cycles = Cycle::whereIn('carnet_id', $carnets->pluck('id'))
            ->where(fn($q) => $q
                    ->where('statut', 'en_cours')
                    ->orWhere(fn($q2) => $q2->where('statut', 'termine')->whereNull('retire_at'))
            )
            ->with(['collectes', 'retraits'])
            ->get()
            ->map(function ($cycle) {
                $totalCollectes  = (float) $cycle->collectes->sum('montant');
                $totalDejaRetire = (float) $cycle->retraits->sum('montant_net');
                $commission      = (float) ($cycle->montant_journalier ?? 0);

                $cycle->solde_restant_net = max(0, $totalCollectes - $commission - $totalDejaRetire);

                $cycle->retraits->each(function ($retrait) use ($cycle) {
                    $retrait->cycle_uid = $cycle->cycle_uid;
                    $retrait->synced    = 1;
                });

                return $cycle;
            });

        $collectes = $cycles->pluck('collectes')->filter()->flatten()->map(function ($col) {
            $col->synced = 1;
            return $col;
        });

        $retraits = $cycles->pluck('retraits')->filter()->flatten();

        $bonusEnAttente = Bonus::where('agent_id', $agent->id)
            ->where('statut', 'en_attente')
            ->orderBy('date_attribution', 'desc')
            ->get();

        $historiquePaiements = Paiement::where('agent_id', $agent->id)
            ->with(['bonuses'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // 1. Historique du volume collecté par mois sur les 6 derniers mois
        $historiqueVolumeMensuel = DB::table('collectes')
            ->join('cycles', 'collectes.cycle_id', '=', 'cycles.id')
            ->join('carnets', 'cycles.carnet_id', '=', 'carnets.id')
            ->where('carnets.agent_id', $agent->id) // CORRIGÉ : Utilisation directe de carnets.agent_id
            ->where('collectes.created_at', '>=', now()->subMonths(6)->startOfMonth())
            ->select(
                DB::raw("DATE_FORMAT(collectes.created_at, '%Y-%m') as mois"),
                DB::raw("SUM(collectes.montant) as total_volume")
            )
            ->groupBy('mois')
            ->orderBy('mois', 'asc')
            ->get();

        // 2. Volume total historique amassé par cet agent
        $volumeHistoriqueGlobal = DB::table('collectes')
            ->join('cycles', 'collectes.cycle_id', '=', 'cycles.id')
            ->join('carnets', 'cycles.carnet_id', '=', 'carnets.id')
            ->where('carnets.agent_id', $agent->id)
            ->sum('collectes.montant');

        // 3. Compteur global des cycles menés à terme
        $totalHistoriqueCyclesTermines = DB::table('cycles')
            ->join('carnets', 'cycles.carnet_id', '=', 'carnets.id')
            ->where('carnets.agent_id', $agent->id)
            ->where('cycles.statut', 'termine')
            ->count();

        $syncBatches = SyncBatch::where('agent_id', $agent->id)
            ->latest()
            ->take(10)
            ->get(['id', 'sync_uuid', 'status', 'nb_collectes', 'total_montant', 'nb_cycles', 'created_at']);

        return [
            'success'              => true,
            'agent'                => [
                'id'       => $agent->id,
                'nom'      => $agent->nom,
                'pin_hash' => $agent->pin_hash,
            ],
            'clients'              => $clients,
            'carnets'              => $carnets,
            'cycles'               => $cycles->makeHidden(['collectes', 'retraits']),
            'collectes'            => $collectes,
            'retraits'             => $retraits,
            'bonus_en_attente'     => $bonusEnAttente,
            'historique_paiements' => $historiquePaiements,
            'sync_batches'         => $syncBatches,
            'server_time'          => now()->toIso8601String(),
            'offline_access_until' => now()->addDays(7)->toIso8601String(),
            'server_time'          => now()->toIso8601String(),
            'offline_access_until' => now()->addDays(7)->toIso8601String(),
            'stats_performance'    => [
                'historique_courbe'                => $historiqueVolumeMensuel,
                'volume_historique_global'         => (float) $volumeHistoriqueGlobal,
                'total_historique_cycles_termines' => $totalHistoriqueCyclesTermines,
            ],
            'server_date'          => now()->toDateString(),
        ];
    }

    private function serializeBatch(SyncBatch $batch): array
    {
        return [
            'id'        => $batch->id,
            'sync_uuid' => $batch->sync_uuid,
            'status'    => $batch->status,
        ];
    }

    // private function batchMessage(SyncBatch $batch): string
    // {
    //     return match ($batch->status) {
    //         'approved' => 'Batch déjà validé.',
    //         'rejected' => 'Batch rejeté.',
    //         default    => 'Batch en attente de validation.',
    //     };
    // }
    private function batchMessage(SyncBatch $batch): string
    {
        switch ($batch->status) {
            case 'approved':
                return 'Batch déjà validé.';
            case 'rejected':
                return 'Batch rejeté.';
            default:
                return 'Batch en attente de validation.';
        }
    }
}
