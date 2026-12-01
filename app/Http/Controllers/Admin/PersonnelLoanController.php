<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\EmployeAdministratif;
use App\Models\PersonnelLoan;
use App\Services\PayrollWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PersonnelLoanController extends Controller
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
            'montant_principal' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'taux_interet' => ['required', 'numeric', 'between:0,100'],
            'nombre_tranches' => ['required', 'integer', 'between:1,60'],
            'motif' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        try {
            $loan = DB::transaction(function () use ($data, $modelClass, $id, $foreignKey) {
                $modelClass::whereKey($id)->lockForUpdate()->firstOrFail();

                $hasPendingLoan = PersonnelLoan::where($foreignKey, $id)
                    ->where('statut', 'en_attente')
                    ->where('approval_status', 'pending')
                    ->exists();

                if ($hasPendingLoan) {
                    throw ValidationException::withMessages([
                        'loan' => 'Une demande de prêt est déjà en attente de décision pour cette personne.',
                    ]);
                }

                $principal = round((float) $data['montant_principal'], 2);
                $interest = round($principal * (float) $data['taux_interet'] / 100, 2);
                $totalDue = $principal + $interest;

                return PersonnelLoan::create([
                    $foreignKey => $id,
                    'montant_principal' => $principal,
                    'taux_interet' => $data['taux_interet'],
                    'interet_total' => $interest,
                    'montant_total' => $totalDue,
                    'montant_mensuel' => round($totalDue / (int) $data['nombre_tranches'], 2),
                    'nombre_tranches' => (int) $data['nombre_tranches'],
                    'tranches_payees' => 0,
                    'montant_restant' => $totalDue,
                    'date_demande' => now()->toDateString(),
                    'statut' => 'en_attente',
                    'motif' => $data['motif'],
                    'created_by' => auth()->id(),
                    'approval_status' => 'pending',
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Demande de prêt au personnel enregistrée. Elle doit être approuvée avant tout décaissement.',
                'loan' => $loan,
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
            Log::error('Échec de création du prêt au personnel.', [
                'beneficiary_type' => $modelClass,
                'beneficiary_id' => $id,
                'exception' => $exception,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Impossible d’enregistrer la demande de prêt.',
            ], 500);
        }
    }

    public function index(Request $request)
    {
        $query = PersonnelLoan::with(['agent', 'employe', 'creator', 'approver', 'rejecter', 'disburser']);

        if ($request->filled('statut')) {
            $query->where('statut', $request->input('statut'));
        }

        $loans = $query->latest()->paginate(15);

        return view('admin.payrolls.personnel-loans', compact('loans'));
    }

    public function destroy(string $uid)
    {
        $loan = PersonnelLoan::where('loan_uid', $uid)
            ->where('statut', 'en_attente')
            ->where('approval_status', 'pending')
            ->firstOrFail();
        $loan->delete();

        return response()->json(['success' => true, 'message' => 'Demande de prêt supprimée.']);
    }

    public function edit(string $uid)
    {
        $loan = PersonnelLoan::where('loan_uid', $uid)
            ->where('statut', 'en_attente')
            ->where('approval_status', 'pending')
            ->firstOrFail();

        return response()->json(['success' => true, 'loan' => $loan]);
    }

    public function update(Request $request, string $uid)
    {
        $data = $request->validate([
            'montant_principal' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'taux_interet' => ['required', 'numeric', 'between:0,100'],
            'nombre_tranches' => ['required', 'integer', 'between:1,60'],
            'motif' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $uid) {
            $loan = PersonnelLoan::where('loan_uid', $uid)
                ->where('statut', 'en_attente')
                ->where('approval_status', 'pending')
                ->lockForUpdate()
                ->firstOrFail();

            $principal = round((float) $data['montant_principal'], 2);
            $interest = round($principal * (float) $data['taux_interet'] / 100, 2);
            $totalDue = $principal + $interest;

            $loan->update([
                'montant_principal' => $principal,
                'taux_interet' => $data['taux_interet'],
                'interet_total' => $interest,
                'montant_total' => $totalDue,
                'montant_mensuel' => round($totalDue / (int) $data['nombre_tranches'], 2),
                'montant_restant' => $totalDue,
                'nombre_tranches' => (int) $data['nombre_tranches'],
                'motif' => $data['motif'],
            ]);
        });

        return response()->json(['success' => true, 'message' => 'Demande de prêt mise à jour.']);
    }

    public function approve(string $uid, PayrollWorkflowService $workflow)
    {
        $workflow->approvePersonnelLoan($uid);

        return back()->with('success', 'Le prêt est approuvé et attend son décaissement.');
    }

    public function reject(Request $request, string $uid, PayrollWorkflowService $workflow)
    {
        $data = $request->validate([
            'motif_rejet' => ['required', 'string', 'min:3', 'max:1000'],
        ]);
        $workflow->rejectPersonnelLoan($uid, $data['motif_rejet']);

        return back()->with('success', 'La demande de prêt a été rejetée.');
    }

    public function disburse(string $uid, PayrollWorkflowService $workflow)
    {
        $workflow->disbursePersonnelLoan($uid);

        return back()->with('success', 'Le prêt a été décaissé et enregistré comme créance sur le bénéficiaire.');
    }
}
