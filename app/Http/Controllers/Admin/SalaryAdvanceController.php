<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\EmployeAdministratif;
use App\Models\SalaryAdvance;
use App\Services\PayrollWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SalaryAdvanceController extends Controller
{
    public function storeAgent(Request $request, int $agentId)
    {
        return $this->storeForBeneficiary($request, Agent::class, $agentId, 'agent_id');
    }

    public function storeEmploye(Request $request, int $employeId)
    {
        return $this->storeForBeneficiary($request, EmployeAdministratif::class, $employeId, 'employe_administratif_id');
    }

    private function storeForBeneficiary(Request $request, string $modelClass, int $id, string $foreignKey)
    {
        $data = $request->validate([
            'montant' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'motif' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        try {
            $advance = DB::transaction(function () use ($data, $modelClass, $id, $foreignKey) {
                $modelClass::whereKey($id)->lockForUpdate()->firstOrFail();

                $pending = SalaryAdvance::where($foreignKey, $id)
                    ->where('statut', 'en_attente')
                    ->exists();
                if ($pending) {
                    throw ValidationException::withMessages([
                        'advance' => 'Une demande d’avance sur salaire est déjà en attente pour cette personne.',
                    ]);
                }

                return SalaryAdvance::create([
                    $foreignKey => $id,
                    'montant' => round((float) $data['montant'], 2),
                    'statut' => 'en_attente',
                    'motif' => $data['motif'],
                    'created_by' => auth()->id(),
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Demande d’avance sur salaire enregistrée. Elle sera récupérée en une seule fois sur la prochaine paie.',
                'advance' => $advance,
            ]);
        } catch (ValidationException $exception) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $exception->getMessage(),
                    'errors' => $exception->errors(),
                ], 422);
            }

            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Échec de création de l’avance sur salaire.', [
                'beneficiary_type' => $modelClass,
                'beneficiary_id' => $id,
                'exception' => $exception,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Impossible d’enregistrer la demande d’avance sur salaire.',
            ], 500);
        }
    }

    public function index(Request $request)
    {
        $query = SalaryAdvance::with(['agent', 'employe', 'creator', 'approver', 'rejecter', 'disburser']);
        if ($request->filled('statut')) {
            $query->where('statut', $request->input('statut'));
        }
        $avances = $query->latest()->paginate(15);

        return view('admin.payrolls.avance', compact('avances'));
    }

    public function approve(string $uid, PayrollWorkflowService $workflow)
    {
        $workflow->approveSalaryAdvance($uid);

        return back()->with('success', 'L’avance a été approuvée et attend son décaissement.');
    }

    public function reject(Request $request, string $uid, PayrollWorkflowService $workflow)
    {
        $data = $request->validate([
            'motif_rejet' => ['required', 'string', 'min:3', 'max:1000'],
        ]);
        $workflow->rejectSalaryAdvance($uid, $data['motif_rejet']);

        return back()->with('success', 'La demande d’avance sur salaire a été rejetée.');
    }

    public function disburse(string $uid, PayrollWorkflowService $workflow)
    {
        $workflow->disburseSalaryAdvance($uid);

        return back()->with('success', 'L’avance a été décaissée; sa récupération intégrale est affectée à la prochaine paie.');
    }
}
