<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Bonus;
use App\Models\Paiement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BonusController extends Controller
{
    /**
     * Affiche la liste des bonus groupés par agent (Non payés).
     */
    public function index(Request $request)
    {
        // 1. Récupération des bonus/commissions non traités
        // On filtre sur statut 'en_attente' et paiement_id NULL pour la sécurité
        $bonusesByAgent = Bonus::where('statut', 'en_attente')
            ->whereNull('paiement_id')
            ->with(['agent', 'cycle'])
            ->get()
            ->groupBy('agent_id')
            ->map(function ($group) {
                // Extraction des informations par agent
                return (object) [
                    'agent_id'          => $group->first()->agent_id,
                    'agent'             => $group->first()->agent,
                    'items'             => $group,

                    // Utilisation de cycle_id pour différencier Commissions et Bonus
                    'total_commissions' => $group->whereNotNull('cycle_id')->sum('montant'),
                    'total_manuels'     => $group->whereNull('cycle_id')->sum('montant'),

                    'total_global'      => $group->sum('montant'),
                    'nb_items'          => $group->count(),
                ];
            })
            ->sortByDesc('total_global'); // On affiche les plus gros montants en premier

        // 2. Calcul des statistiques globales pour les badges d'en-tête
        $stats = (object) [
            'montant_total_attente'   => $bonusesByAgent->sum('total_global'),
            'nombre_agents_concernes' => $bonusesByAgent->count(),
            'nombre_lignes_total'     => $bonusesByAgent->sum('nb_items'),
        ];

        // 3. Liste exhaustive des agents (pour un formulaire d'ajout manuel de bonus par exemple)
        $agents = Agent::orderBy('nom')->get();

        // 4. Retour vers la vue avec toutes les données nécessaires
        return view('admin.bonuses.index', [
            'bonusesByAgent' => $bonusesByAgent,
            'agents'         => $agents,
            'stats'          => $stats,
            'pageTitle'      => 'Gestion des Commissions et Bonus',
        ]);
    }

    /**
     * Enregistre un nouveau bonus manuel (Attente de paiement).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'agent_id'         => 'required|exists:agents,id',
            'montant'          => 'required|numeric|min:0',
            'motif'            => 'required|string|max:255',
            'date_attribution' => 'required|date',
        ]);

        $validated['admin_id']          = Auth::id();
        $validated['commission_genere'] = 0;
        $validated['statut']            = 'en_attente'; // Sécurité pour forcer le statut initial

        try {
            Bonus::create($validated);

            // 💡 Ajustement crucial pour SweetAlert2 (Requête AJAX / Fetch)
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Le bonus a été enregistré avec succès et mis en attente.',
                ]);
            }

                                                      // Fallback classique (si tu as encore un formulaire normal quelque part)
            return redirect()->route('bonuses.index') // Route corrigée selon ton Route::resource
                ->with('success', 'Le bonus a été enregistré en attente de paiement.');

        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la sauvegarde : ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()
                ->with('error', 'Erreur : ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Valider TOUTES les commissions d'un agent et générer UN reçu de paiement.
     */
    public function bulkApprove(Request $request)
    {
        $validated = $request->validate(['agent_id' => 'required|exists:agents,id']);
        $validatedBy = Auth::id();

        $totalMontant = DB::transaction(function () use ($validated, $validatedBy) {
            $bonusesToPay = Bonus::where('agent_id', $validated['agent_id'])
                ->where('statut', 'en_attente')
                ->whereNull('paiement_id')
                ->lockForUpdate()
                ->get();

            if ($bonusesToPay->isEmpty()) {
                return null;
            }

            $total = $bonusesToPay->sum('montant');
            $paiement = Paiement::create([
                'agent_id'      => $validated['agent_id'],
                'montant_total' => $total,
                'type'          => 'deboursement',
                'reference'     => 'PAY-' . strtoupper(Str::random(8)) . '-' . now()->format('Ymd'),
                'validated_by'  => $validatedBy,
            ]);

            Bonus::whereIn('id', $bonusesToPay->pluck('id'))
                ->where('statut', 'en_attente')
                ->whereNull('paiement_id')
                ->update([
                    'paiement_id'  => $paiement->id,
                    'statut'       => 'valide',
                    'validated_at' => now(),
                    'validated_by' => $validatedBy,
                ]);

            return $total;
        });

        if ($totalMontant === null) {
            return back()->with('error', 'Aucun élément à payer pour cet agent.');
        }

        return back()->with('success', 'Paiement de ' . number_format($totalMontant, 0, ',', ' ') . ' F validé avec succès.');
    }

    /**
     * Valider un seul élément et générer un reçu spécifique.
     */
    public function approveSingle(int $id)
    {
        $validatedBy = Auth::id();

        DB::transaction(function () use ($id, $validatedBy) {
            $bonus = Bonus::where('statut', 'en_attente')
                ->whereNull('paiement_id')
                ->lockForUpdate()
                ->findOrFail($id);

            $paiement = Paiement::create([
                'agent_id'      => $bonus->agent_id,
                'montant_total' => $bonus->montant,
                'type'          => 'deboursement',
                'reference'     => 'PAY-S-' . strtoupper(Str::random(5)) . '-' . now()->format('Ymd'),
                'validated_by'  => $validatedBy,
            ]);

            $bonus->update([
                'paiement_id'  => $paiement->id,
                'statut'       => 'valide',
                'validated_at' => now(),
                'validated_by' => $validatedBy,
            ]);
        });

        return back()->with('success', 'Paiement effectué et bonus mis à jour.');
    }

    /**
     * Refuser un bonus en attente.
     */
    public function rejectSingle(int $id)
    {
        $validatedBy = Auth::id();

        DB::transaction(function () use ($id, $validatedBy) {
            $bonus = Bonus::where('statut', 'en_attente')
                ->whereNull('paiement_id')
                ->lockForUpdate()
                ->findOrFail($id);

            $paiement = Paiement::create([
                'agent_id'      => $bonus->agent_id,
                'montant_total' => 0,
                'type'          => 'rejet',
                'reference'     => 'REJ-S-' . strtoupper(Str::random(5)) . '-' . now()->format('Ymd'),
                'validated_by'  => $validatedBy,
            ]);

            $bonus->update([
                'paiement_id'  => $paiement->id,
                'statut'       => 'refuse',
                'validated_at' => now(),
                'validated_by' => $validatedBy,
            ]);
        });

        return back()->with('info', 'Le bonus a été marqué comme refusé (archivé).');
    }

    /**
     * Affiche l'historique des paiements effectués.
     */
    public function history()
    {
        $paiements = Paiement::with(['agent', 'bonuses'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('admin.bonuses.history', compact('paiements'));
    }
}
