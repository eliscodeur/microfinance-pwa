<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeAdministratif;
use App\Models\Fonction;
use App\Models\SalaireEmploye;
use Illuminate\Http\Request;

class EmployeAdministratifController extends Controller
{
    public function index()
    {
        $employes  = EmployeAdministratif::with('fonction')->latest()->get();

        return view('admin.employes.index', compact('employes'));
    }

    public function show(EmployeAdministratif $employe)
    {
        $employe->load('fonction');

        $loans = $employe->personnelLoans()
            ->with(['creator', 'approver', 'rejecter', 'disburser'])
            ->latest()
            ->get();
        $salaryAdvances = $employe->salaryAdvances()
            ->with(['creator', 'approver', 'rejecter', 'disburser'])
            ->latest()
            ->get();
        $payrolls = SalaireEmploye::where('employe_id', $employe->id)
            ->orderByDesc('annee')
            ->orderByDesc('mois')
            ->limit(12)
            ->get();

        $activeLoans = $loans->where('statut', 'en_cours');
        $activeSalaryAdvances = $salaryAdvances->where('statut', 'en_cours');
        $monthlyLoanRepayment = $activeLoans->sum(function ($loan) {
            return min((float) $loan->montant_mensuel, (float) $loan->montant_restant);
        });
        $pendingLoanRequest = $loans->contains(function ($loan) {
            return $loan->statut === 'en_attente' && $loan->approval_status === 'pending';
        });

        return view('admin.employes.show', compact(
            'employe',
            'loans',
            'salaryAdvances',
            'payrolls',
            'activeLoans',
            'activeSalaryAdvances',
            'monthlyLoanRepayment',
            'pendingLoanRequest'
        ));
    }

    public function create()
    {
        $fonctions = Fonction::all();
        return view('admin.employes.create', compact('fonctions'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'telephone' => str_replace([' ', '+228'], '', $request->telephone),
        ]);
        $request->validate([
            'nom'            => 'required|string|max:255',
            'prenoms'        => 'required|string|max:255',
            'telephone'      => 'required|digits:8',
            'fonction_id'    => 'required|exists:fonctions,id',
            'salaire_base'   => 'nullable|numeric|min:0',
            'statut_contrat' => 'required|in:essai,confirme,cdd,cdi',
            'date_embauche'  => 'required|date',
            'email'          => 'nullable|email|max:255',
        ]);

        EmployeAdministratif::create($request->all());

        return redirect()->route('admin.employes.index')->with('success', 'Employé administratif enregistré avec succès.');
    }

    public function edit(EmployeAdministratif $employe)
    {
        $fonctions = Fonction::all();
        return view('admin.employes.edit', compact('employe', 'fonctions'));
    }

    public function update(Request $request, EmployeAdministratif $employe)
    {
        $request->validate([
            'nom'            => 'required|string|max:255',
            'prenoms'        => 'required|string|max:255',
            'telephone'      => 'required|string|max:50',
            'fonction_id'    => 'required|exists:fonctions,id',
            'salaire_base'   => 'nullable|numeric|min:0',
            'statut_contrat' => 'required|in:essai,confirme,cdd,cdi',
            'date_embauche'  => 'required|date',
            'email'          => 'nullable|email|max:255',
        ]);

        $employe->update($request->all());

        return redirect()->route('admin.employes.index')->with('success', 'Informations mises à jour avec succès.');
    }

    public function destroy(EmployeAdministratif $employe)
    {
        $employe->delete();
        return redirect()->route('admin.employes.index')->with('success', 'Employé supprimé avec succès.');
    }

    public function toggleStatus(Request $request, EmployeAdministratif $employe)
    {
        $employe->actif = ! $employe->actif;
        $employe->save();

        return response()->json([
            'success' => true,
            'message' => 'Le statut de l\'employé a été mis à jour avec succès.',
            'actif'   => $employe->actif,
        ]);
    }
}
