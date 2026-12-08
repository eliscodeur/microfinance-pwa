<?php

use App\Http\Controllers\Admin\AgentController;
use App\Http\Controllers\Admin\AgentAuditLogController;
use App\Http\Controllers\Admin\AgentPerformanceController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BonusController;
use App\Http\Controllers\Admin\CarnetController;
use App\Http\Controllers\Admin\cashclosingController;
use App\Http\Controllers\Admin\CashSessionController;
use App\Http\Controllers\Admin\CategoryTontineController;
use App\Http\Controllers\Admin\ChargeController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\CollecteController;
use App\Http\Controllers\Admin\CreditConfigurationController;
use App\Http\Controllers\Admin\CreditController;
use App\Http\Controllers\Admin\CycleController as AdminCycleController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepenseController;
use App\Http\Controllers\Admin\EmployeAdministratifController;
use App\Http\Controllers\Admin\FonctionController;
use App\Http\Controllers\Admin\JournalCaisseController;
use App\Http\Controllers\Admin\PayrollController;
use App\Http\Controllers\Admin\PayrollEmployerController;
use App\Http\Controllers\Admin\PersonnelLoanController;
use App\Http\Controllers\Admin\RecetteController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SalaryAdvanceController;
use App\Http\Controllers\Admin\SalaryGridController;
use App\Http\Controllers\Admin\StockCarnetController;
use App\Http\Controllers\Admin\SyncBatchController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Api\AgentActivityController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PretInstructionController;
use App\Http\Controllers\Pwa\PwaController;
use App\Models\Agent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// --- AUTHENTIFICATION ---
Route::get('/', function () {return redirect()->route('agent.login');});
Route::get('/refresh-csrf', function () {
    return response()->json(['token' => csrf_token()]);
});
// Login Admin
Route::get('admin/login', [LoginController::class, 'showAdminLogin'])->name('admin.login');
Route::post('admin/login', [LoginController::class, 'adminLogin']);

// Login Agent (PWA)
Route::get('agent/login', [LoginController::class, 'showAgentLogin'])->name('agent.login');
Route::post('agent/login-submit', [LoginController::class, 'agentLogin'])->name('agent.login.submit');

Route::post('logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/pwa/login', [LoginController::class, 'showAgentLogin'])->name('pwa.login');

Route::middleware(['auth', 'role:Admin', 'no-cache'])->prefix('admin')->name('admin.')->group(function () {

    // ==========================================
    // 1. DASHBOARD & PROFIL
    // ==========================================
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/chart-data', [DashboardController::class, 'getChartData'])
        ->name('dashboard.chart-data')
        ->middleware('can:treasury.view');
    Route::get('/profile', [UserController::class, 'profile'])->name('profile');
    Route::put('/profile', [UserController::class, 'updateProfile'])->name('profile.update');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->name('audit-logs.index')
        ->middleware('can:audits.view');
    Route::get('/audit-logs/export', [AuditLogController::class, 'export'])
        ->name('audit-logs.export')
        ->middleware('can:audits.export');
    Route::get('/audit-logs/agents', [AgentAuditLogController::class, 'index'])
        ->name('audit-logs.agents.index')
        ->middleware('can:audits.view');
    Route::get('/audit-logs/agents/export', [AgentAuditLogController::class, 'export'])
        ->name('audit-logs.agents.export')
        ->middleware('can:audits.export');

    // ==========================================
    // 2. GESTION DES SESSIONS & CAISSE (Ouverture & Clôture)
    // ==========================================
    Route::get('/caisse/ouvrir', [CashSessionController::class, 'create'])
        ->name('caisse.ouvrir')
        ->middleware('can:treasury.open');
    Route::post('/caisse/ouvrir', [CashSessionController::class, 'store'])
        ->name('caisse.ouvrir.store')
        ->middleware('can:treasury.open');

    // Routes de clôture et journal (protégées par la session ouverte)
    Route::get('/caisse/journal', [JournalCaisseController::class, 'index'])
        ->name('caisse.journal')
        ->middleware('can:treasury.view');
    Route::middleware(['cash.open'])->group(function () {
        Route::get('/caisse/approvisionner', [CashSessionController::class, 'replenish'])
            ->name('caisse.approvisionner')
            ->middleware('can:treasury.replenish');
        Route::post('/caisse/approvisionner', [CashSessionController::class, 'storeReplenishment'])
            ->name('caisse.approvisionner.store')
            ->middleware('can:treasury.replenish');
        Route::get('/caisse/cloture', [CashClosingController::class, 'index'])
            ->name('caisse.cloture')
            ->middleware('can:treasury.close');
        Route::post('/caisse/cloture', [CashClosingController::class, 'store'])
            ->name('caisse.cloture.store')
            ->middleware('can:treasury.close');
    });
    Route::get('/caisse/audit', [JournalCaisseController::class, 'audit'])
        ->name('caisse.audit')
        ->middleware('can:treasury.audit');

    // ==========================================
    // 3. OPÉRATIONS FINANCIÈRES PROTÉGÉES PAR CAISSE OUVERTE
    // ==========================================
    Route::middleware(['cash.open'])->group(function () {
        // Collectes et Mouvements Carnets (Dépôts / Retraits)
        Route::post('/collectes/store', [CollecteController::class, 'store'])
            ->name('collectes.store')
            ->middleware('can:carnets.deposit');
        Route::post('/carnets/depot', [CarnetController::class, 'storeDepot'])
            ->name('carnets.depot')
            ->middleware('can:carnets.deposit');
        Route::post('/carnets/retrait', [CarnetController::class, 'storeRetrait'])
            ->name('carnets.retrait')
            ->middleware('can:carnets.withdraw');
        Route::get('/retraits/{retrait}/recu', [CarnetController::class, 'receipt'])
            ->name('retraits.receipt')
            ->middleware('can:carnets.view');

        // Crédits & Règlements
        Route::patch('credits/{credit}/payments/{payment}', [CreditController::class, 'updatePayment'])
            ->name('credits.payments.update')
            ->middleware('can:credits.payments');
    });
    Route::post('credits/{credit}/approve', [CreditController::class, 'approve'])
        ->name('credits.approve')
        ->middleware(['can:credits.approve', 'cash.open']);
    Route::post('prets/{id}/valider', [PretInstructionController::class, 'valider'])
        ->name('prets.valider')
        ->middleware(['can:credits.approve', 'cash.open']);
    Route::get('/collectes/{collecte}/recu', [CollecteController::class, 'receipt'])
        ->name('collectes.receipt')
        ->middleware('can:carnets.view');
    Route::get('/depots/{depot}/recu', [CarnetController::class, 'depotReceipt'])
        ->name('depots.receipt')
        ->middleware('can:carnets.view');
    Route::post('credits/{credit}/settle-with-savings', [CreditController::class, 'settleCreditWithSavings'])
        ->name('credits.settle-with-savings')
        ->middleware('can:credits.settle');
    Route::get('credits/{credit}/settlements/{settlement}/receipt', [CreditController::class, 'settlementReceipt'])
        ->name('credits.settlements.receipt')
        ->middleware('can:credits.view');
    Route::post('prets/{id}/decaisser', [PretInstructionController::class, 'decaisser'])
        ->name('prets.decaisser')
        ->middleware(['permission.feedback:credits.disburse', 'can:credits.disburse', 'cash.open']);

    // ==========================================
    // 4. SYNCHRONISATIONS & CYCLES
    // ==========================================
    Route::middleware(['can:sync.view'])->group(function () {
        Route::get('/sync-batches', [SyncBatchController::class, 'index'])->name('sync-batches.index');
        Route::get('/sync-batches/{syncBatch}', [SyncBatchController::class, 'show'])->name('sync-batches.show');
        Route::post('/sync-batches/{syncBatch}/approve', [SyncBatchController::class, 'approve'])
            ->name('sync-batches.approve')
            ->middleware('can:sync.validate');
        Route::post('/sync-batches/{syncBatch}/reject', [SyncBatchController::class, 'reject'])
            ->name('sync-batches.reject')
            ->middleware('can:sync.validate');
    });

    Route::get('/cycles', [AdminCycleController::class, 'index'])->name('cycles.index')->middleware('can:cycles.view');
    Route::post('/cycles/store', [AdminCycleController::class, 'store'])->name('cycles.store')->middleware('can:cycles.manage');
    Route::patch('/cycles/{cycle}/mark-withdrawn', [AdminCycleController::class, 'markWithdrawn'])
        ->name('cycles.mark-withdrawn')
        ->middleware('can:cycles.manage');
    Route::get('/performance-terrain', [AgentPerformanceController::class, 'index'])
        ->name('performance-terrain.index')
        ->middleware('can:performance.view');
    Route::get('/performance-terrain/export', [AgentPerformanceController::class, 'export'])
        ->name('performance-terrain.export')
        ->middleware(['can:performance.view', 'can:performance.export']);

    // ==========================================
    // 5. GESTION DU PERSONNEL & RESSOURCES HUMAINES
    // ==========================================
    // Fonctions & Employés Administratifs
    Route::resource('fonctions', FonctionController::class)->except(['create', 'show', 'edit'])->middleware('can:employees.update');
    Route::resource('employes', EmployeAdministratifController::class)->only(['index'])->middleware('can:employees.view');
    Route::resource('employes', EmployeAdministratifController::class)->only(['create', 'store'])->middleware('can:employees.create');
    Route::get('/employes/{employe}', [EmployeAdministratifController::class, 'show'])
        ->name('employes.show')
        ->middleware('can:employees.view');
    Route::resource('employes', EmployeAdministratifController::class)->only(['edit', 'update'])->middleware('can:employees.update');
    Route::resource('employes', EmployeAdministratifController::class)->only(['destroy'])->middleware('can:employees.delete');
    Route::patch('/employes/{employe}/toggle-status', [EmployeAdministratifController::class, 'toggleStatus'])
        ->name('employes.toggle-status')
        ->middleware('can:employees.update');
    // Agents
    Route::resource('agents', AgentController::class)->only(['create', 'store'])->middleware('can:agents.create');
    Route::resource('agents', AgentController::class)->only(['index', 'show'])->middleware('can:agents.view');
    Route::resource('agents', AgentController::class)->only(['edit', 'update'])->middleware('can:agents.update');
    Route::resource('agents', AgentController::class)->only(['destroy'])->middleware('can:agents.delete');
    Route::patch('agents/{agent}/toggle-status', [AgentController::class, 'toggleStatus'])->name('agents.toggleStatus')->middleware('can:agents.activate');
    Route::get('agents/export/{format}', [AgentController::class, 'export'])->name('agents.export')->middleware('can:agents.export');
    Route::post('agents/{agent}/bonus', [AgentController::class, 'storeBonus'])->name('agents.storeBonus')->middleware('can:agents.commissions');
    Route::post('agents/{agent}/calculate-commissions', [AgentController::class, 'calculateCommissions'])->name('agents.calculateCommissions')->middleware('can:agents.commissions');
    Route::get('/agents/{id}/chart-data', [AgentController::class, 'getChartData'])->name('agents.chartData')->middleware('can:agents.view');
    Route::patch('/agents/{id}/toggle-sync', [AgentController::class, 'toggleSync'])->name('agents.toggle-sync')->middleware('can:sync.validate');
    Route::get('/agents/sync-status', function () {
        return response()->json(Agent::pluck('can_sync', 'id'));
    })->name('agents.sync-status')->middleware('can:agents.view');
    Route::get('/agents-list/{historyUlid}', [AgentController::class, 'getAgentsExceptCurrent'])->name('agents.list.except')->middleware('can:agents.view');
    Route::post('agents/{agent}/reset-pin', [AgentController::class, 'resetPin'])->name('agents.reset-pin')->middleware('can:agents.reset-pin');
    // Paies, prêts au personnel et avances sur salaire ont des parcours distincts.
    Route::post('/agents/{agent}/personnel-loans', [PersonnelLoanController::class, 'storeAgent'])->name('agents.personnel-loans.store')->middleware('can:personnel_loans.create');
    Route::post('/employes/{employe}/personnel-loans', [PersonnelLoanController::class, 'storeEmploye'])->name('employes.personnel-loans.store')->middleware('can:personnel_loans.create');
    Route::post('/agents/{agent}/salary-advances', [SalaryAdvanceController::class, 'storeAgent'])->name('agents.salary-advances.store')->middleware('can:salary_advances.create');
    Route::post('/employes/{employe}/salary-advances', [SalaryAdvanceController::class, 'storeEmploye'])->name('employes.salary-advances.store')->middleware('can:salary_advances.create');
    Route::get('/salary-grids', [SalaryGridController::class, 'index'])->name('salary-grids.index')->middleware('can:payroll.view');
    Route::post('/salary-grids', [SalaryGridController::class, 'store'])->name('salary-grids.store')->middleware('can:payroll.prepare');
    Route::put('/salary-grids/{salary_grid}', [SalaryGridController::class, 'update'])->name('salary-grids.update')->middleware('can:payroll.prepare');
    Route::patch('/salary-grids/{salary_grid}/close', [SalaryGridController::class, 'close'])
        ->name('salary-grids.close')
        ->middleware('can:payroll.prepare');
    Route::get('/payrolls/agents', [PayrollController::class, 'index'])->name('payrolls.index')->middleware('can:payroll.view');
    Route::post('/payroll/store', [PayrollController::class, 'store'])->name('payrolls.store')->middleware('can:payroll.prepare');
    Route::get('/payrolls/bulletin/{id}', [PayrollController::class, 'showValidated'])->name('payrolls.validated')->middleware('can:payroll.view');
    Route::patch('/payrolls/{id}/approve', [PayrollController::class, 'approve'])->name('payrolls.approve')->middleware('can:payroll.approve');
    Route::patch('/payrolls/{id}/reject', [PayrollController::class, 'reject'])->name('payrolls.reject')->middleware('can:payroll.reject');
    Route::patch('/payrolls/{id}/pay', [PayrollController::class, 'pay'])->name('payrolls.pay')->middleware('can:payroll.pay');
    Route::put('/payrolls/personnel-loans/{loan}/tranches', [PayrollController::class, 'updateTranches'])->name('payrolls.personnel-loans.updateTranches')->middleware('can:payroll.prepare');
    Route::get('/payrolls/preview-details', [PayrollController::class, 'previewDetails'])->name('payrolls.details')->middleware('can:payroll.view');
    Route::get('/payrolls/employes', [PayrollEmployerController::class, 'index'])->name('payrolls.employes.index')->middleware('can:payroll.view');
    Route::get('payrolls/employes/{ulid}', [PayrollEmployerController::class, 'previewDetails'])->name('payrolls.employes.details')->middleware('can:payroll.view');
    Route::post('/payrolls/employes/store', [PayrollEmployerController::class, 'store'])->name('payrolls.employes.store')->middleware('can:payroll.prepare');
    Route::get('/payrolls/bulletin/{id}/employe', [PayrollEmployerController::class, 'showValidated'])->name('payrolls.employe.validated')->middleware('can:payroll.view');
    Route::patch('/payrolls/employes/{ulid}/approve', [PayrollEmployerController::class, 'approve'])->name('payrolls.employes.approve')->middleware('can:payroll.approve');
    Route::patch('/payrolls/employes/{ulid}/reject', [PayrollEmployerController::class, 'reject'])->name('payrolls.employes.reject')->middleware('can:payroll.reject');
    Route::patch('/payrolls/employes/{ulid}/pay', [PayrollEmployerController::class, 'pay'])->name('payrolls.employes.pay')->middleware('can:payroll.pay');
    Route::put('/payrolls/personnel-loans/employe/{loan}/tranches', [PayrollEmployerController::class, 'updateTranches'])->name('payrolls.personnel-loans.employe.updateTranches')->middleware('can:payroll.prepare');
    Route::post('/payrolls/employes/{ulid}/payroll/store-brouillon', [PayrollEmployerController::class, 'storeBrouillon'])->name('payrolls.employe.store-brouillon')->middleware('can:payroll.prepare');
    Route::get('/payrolls/avances', [SalaryAdvanceController::class, 'index'])->name('payrolls.avance')->middleware('can:salary_advances.view');
    Route::patch('/salary-advances/{uid}/approve', [SalaryAdvanceController::class, 'approve'])->name('salary-advances.approve')->middleware('can:salary_advances.approve');
    Route::patch('/salary-advances/{uid}/reject', [SalaryAdvanceController::class, 'reject'])->name('salary-advances.reject')->middleware('can:salary_advances.reject');
    Route::patch('/salary-advances/{uid}/disburse', [SalaryAdvanceController::class, 'disburse'])->name('salary-advances.disburse')->middleware('can:salary_advances.disburse');
    Route::get('/personnel-loans', [PersonnelLoanController::class, 'index'])->name('personnel-loans.index')->middleware('can:personnel_loans.view');
    Route::get('/personnel-loans/{uid}/edit', [PersonnelLoanController::class, 'edit'])->name('personnel-loans.edit')->middleware('can:personnel_loans.update');
    Route::put('/personnel-loans/{uid}', [PersonnelLoanController::class, 'update'])->name('personnel-loans.update')->middleware('can:personnel_loans.update');
    Route::delete('/personnel-loans/{uid}', [PersonnelLoanController::class, 'destroy'])->name('personnel-loans.destroy')->middleware('can:personnel_loans.delete');
    Route::patch('/personnel-loans/{uid}/approve', [PersonnelLoanController::class, 'approve'])->name('personnel-loans.approve')->middleware('can:personnel_loans.approve');
    Route::patch('/personnel-loans/{uid}/reject', [PersonnelLoanController::class, 'reject'])->name('personnel-loans.reject')->middleware('can:personnel_loans.reject');
    Route::patch('/personnel-loans/{uid}/disburse', [PersonnelLoanController::class, 'disburse'])->name('personnel-loans.disburse')->middleware('can:personnel_loans.disburse');

    // ==========================================
    // 6. CLIENTS, CARNETS & CRÉDITS (Général)
    // ==========================================
    Route::resource('clients', ClientController::class)->only(['create', 'store'])->middleware('can:clients.create');
    Route::resource('clients', ClientController::class)->only(['index', 'show'])->middleware('can:clients.view');
    Route::resource('clients', ClientController::class)->only(['edit', 'update'])->middleware('can:clients.update');
    Route::resource('clients', ClientController::class)->only(['destroy'])->middleware('can:clients.delete');
    Route::get('clients/export/{format}', [ClientController::class, 'export'])->name('clients.export')->middleware('can:clients.export');
    Route::get('clients/{client}/export-history', [ClientController::class, 'exportHistory'])->name('clients.exportHistory')->middleware('can:clients.export');
    Route::post('/client-carnets', [ClientController::class, 'storeNumCarnet'])->name('client-carnets.store')->middleware('can:carnets.create');

    Route::resource('credits', CreditController::class)->only(['create', 'store'])->middleware('can:credits.create');
    Route::resource('credits', CreditController::class)->only(['index', 'show'])->middleware('can:credits.view');
    Route::get('/credit-settings', [CreditConfigurationController::class, 'index'])->name('credit-settings.index')->middleware('can:credits.configure');
    Route::post('/credit-settings/types', [CreditConfigurationController::class, 'storeType'])->name('credit-settings.types.store')->middleware('can:credits.configure');
    Route::put('/credit-settings/types/{creditType}', [CreditConfigurationController::class, 'updateType'])->name('credit-settings.types.update')->middleware('can:credits.configure');
    Route::post('/credit-settings/products', [CreditConfigurationController::class, 'storeProduct'])->name('credit-settings.products.store')->middleware('can:credits.configure');
    Route::put('/credit-settings/products/{creditProduct}', [CreditConfigurationController::class, 'updateProduct'])->name('credit-settings.products.update')->middleware('can:credits.configure');
    Route::post('/credit-settings/objects', [CreditConfigurationController::class, 'storeObject'])->name('credit-settings.objects.store')->middleware('can:credits.configure');
    Route::put('/credit-settings/objects/{creditObject}', [CreditConfigurationController::class, 'updateObject'])->name('credit-settings.objects.update')->middleware('can:credits.configure');
    Route::get('/credits/check-pending/{carnetId}', [CreditController::class, 'checkPending'])->name('credits.check-pending')->middleware('can:credits.view');

    // Carnets & API associées
    Route::get('/carnets/get-tontines/{clientId}', [CarnetController::class, 'getTontinesByClient'])->name('carnets.get-tontines')->middleware('can:carnets.view');
    Route::get('/carnets/get-available-numbers/{clientId}', [CarnetController::class, 'getAvailableCarnetNumbers'])->name('carnets.get-available-numbers')->middleware('can:carnets.view');
    Route::get('/carnets/get-by-client/{clientId}', [CarnetController::class, 'getCarnetsByClient'])->name('carnets.get-by-client')->middleware('can:carnets.view');
    Route::get('/carnets/get-by-client-credit/{clientId}', [CreditController::class, 'getCarnetsByClient'])->name('carnets.get-by-client-credit')->middleware('can:credits.view');
    Route::get('/carnets/details/{id}', [CreditController::class, 'getCarnetDetails'])->name('carnets.details')->middleware('can:credits.view');
    Route::get('/carnets/{type?}', [CarnetController::class, 'index'])->name('carnets.index')->middleware('can:carnets.view')->where('type', 'tontine|compte');
    Route::get('/carnets/{carnet}', [CarnetController::class, 'show'])->name('carnets.show')->middleware('can:carnets.view');
    Route::post('/carnets/store', [CarnetController::class, 'store'])->name('carnets.store')->middleware(['can:carnets.create', 'cash.open']);
    Route::put('/carnets/{carnet}', [CarnetController::class, 'update'])->name('carnets.update')->middleware('can:carnets.update');
    Route::delete('/carnets/{carnet}', [CarnetController::class, 'destroy'])->name('carnets.destroy')->middleware('can:carnets.delete');
    Route::post('/carnet-historique/{ulid}/reassign', [CarnetController::class, 'reassign'])->name('carnets.reassign')->middleware('can:carnets.update');

    // Prêts (Affichage / Index)
    Route::get('prets', [PretInstructionController::class, 'index'])->name('prets.index')->middleware('can:credits.view');
    Route::get('prets/{id}', [PretInstructionController::class, 'show'])->name('prets.show')->middleware('can:credits.view');

    // ==========================================
    // 7. COMPTABILITÉ, CHARGES, DÉPENSES & RECETTES
    // ==========================================
    Route::get('/stocks', [StockCarnetController::class, 'index'])->name('stocks.index')->middleware('can:carnets.stock');
    Route::post('/stocks/entree', [StockCarnetController::class, 'storeEntree'])->name('stocks.entree')->middleware('can:carnets.stock');

    Route::prefix('charges')->name('charges.')->group(function () {
        Route::get('/', [ChargeController::class, 'index'])->name('index')->middleware('can:charges.view');
        Route::get('/categories/create', [ChargeController::class, 'createCategory'])->name('categories.create')->middleware('can:charges.manage');
        Route::post('/categories', [ChargeController::class, 'storeCategory'])->name('categories.store')->middleware('can:charges.manage');
        Route::patch('/categories/{ulid}/toggle', [ChargeController::class, 'toggleCategoryStatus'])->name('categories.toggle')->middleware('can:charges.manage');
        Route::post('/types', [ChargeController::class, 'storeType'])->name('types.store')->middleware('can:charges.manage');
    });

    Route::resource('depenses', DepenseController::class)->only(['index', 'show'])->parameters(['depenses' => 'depense:ulid'])->middleware('can:expenses.view');
    Route::resource('depenses', DepenseController::class)->only(['create', 'store'])->parameters(['depenses' => 'depense:ulid'])->middleware('can:expenses.create');
    Route::resource('depenses', DepenseController::class)->only(['edit', 'update'])->parameters(['depenses' => 'depense:ulid'])->middleware('can:expenses.update');
    Route::resource('depenses', DepenseController::class)->only(['destroy'])->parameters(['depenses' => 'depense:ulid'])->middleware('can:expenses.delete');
    Route::get('/recettes', [RecetteController::class, 'index'])->name('recettes.index')->middleware('can:revenues.view');

    // ==========================================
    // 8. COMMISSIONS, BONUS & PARAMÈTRES
    // ==========================================
    Route::resource('bonuses', BonusController::class)->only(['index'])->middleware('can:commissions.view');
    Route::resource('bonuses', BonusController::class)->only(['store', 'destroy'])->middleware('can:commissions.manage');
    Route::post('/bonuses/store', [BonusController::class, 'store'])->name('admin.bonuses.store')->middleware('can:commissions.manage');
    Route::post('bonuses/bulk-approve', [BonusController::class, 'bulkApprove'])->name('bonuses.bulk-approve')->middleware('can:commissions.manage');
    Route::post('bonuses/{id}/approve-single', [BonusController::class, 'approveSingle'])->name('bonuses.approve-single')->middleware('can:commissions.manage');
    Route::post('bonuses/{id}/reject-single', [BonusController::class, 'rejectSingle'])->name('bonuses.reject-single')->middleware('can:commissions.manage');
    Route::get('paiements/historique', [BonusController::class, 'history'])->name('bonuses.history')->middleware('can:commissions.view');

    Route::put('/parametres-tarifs', [CategoryTontineController::class, 'updateTarifEpargne'])->name('parametres-tarifs.update')->middleware('can:carnets.update');
    Route::resource('categories', CategoryTontineController::class)->middleware('can:carnets.update');

    // ==========================================
    // 9. UTILISATEURS, RÔLES & API STATS GRAPHIQUES
    // ==========================================
    Route::resource('roles', RoleController::class)->only(['index', 'show'])->middleware('can:roles.view');
    Route::resource('roles', RoleController::class)->only(['create', 'store'])->middleware('can:roles.create');
    Route::resource('roles', RoleController::class)->only(['edit', 'update'])->middleware('can:roles.update');
    Route::resource('roles', RoleController::class)->only(['destroy'])->middleware('can:roles.delete');
    Route::resource('users', UserController::class)->only(['index', 'show'])->middleware('can:users.view');
    Route::resource('users', UserController::class)->only(['create', 'store'])->middleware('can:users.create');
    Route::resource('users', UserController::class)->only(['edit', 'update'])->middleware('can:users.update');
    Route::resource('users', UserController::class)->only(['destroy'])->middleware('can:users.delete');

    Route::get('/api/evolution-ventes', [CarnetController::class, 'evolutionVentes'])->name('evolution-ventes')->middleware('can:carnets.view');
    Route::get('/api/repartition-tontines', [CarnetController::class, 'repartitionTontines'])->name('repartition-tontines')->middleware('can:carnets.view');

});

Route::get('/api/sync-batches/partial', function (Request $request) {
    $since     = $request->query('since');
    $sinceDate = \Carbon\Carbon::parse($since);

    $batches = \App\Models\SyncBatch::where('created_at', '>', $sinceDate)->latest()->get();

    if ($batches->isEmpty()) {
        return response()->json(['html' => '']);
    }

    return response()->json([
        'html'       => view('admin.partials.sync-table-rows', compact('batches'))->render(),
        'serverTime' => now()->toDateTimeString(),
    ]);
})->middleware(['auth', 'role:Admin', 'can:sync.view']);

// --- ESPACE AGENT (PWA / MOBILE) ---

// 1. ROUTE PUBLIQUE : Indispensable pour que le shell se charge hors-connexion
Route::get('/pwa/pointage-shell', [PwaController::class, 'pointageShell'])->name('pwa.shell');
// Les pages PWA sont des shells locaux. Les données et actions serveur restent protégées ci-dessous.
Route::prefix('pwa')->name('pwa.')->group(function () {
    Route::get('/dashboard', [PwaController::class, 'index'])->name('index');
    Route::get('/carnet', [PwaController::class, 'showCarnets'])->name('carnets');
    Route::get('/clients', [PwaController::class, 'clients'])->name('clients');
    Route::get('/cycles-liste', [PwaController::class, 'cyclesList'])->name('cycles-list');
    Route::get('/collectes-liste', [PwaController::class, 'collectesList'])->name('collectes-list');
    Route::get('/sync', [PwaController::class, 'showSyncPage'])->name('sync');
    Route::get('/security-pin', [PwaController::class, 'showSecurityPin'])->name('pin');
    Route::get('/gains', function () {
        return view('pwa/gains');
    })->name('gains');
    Route::get('/stats', function () {
        return view('pwa/stats');
    })->name('stats');
});

// 2. ROUTES SERVEUR PROTEGEES
Route::middleware(['auth', 'role:Agent'])->prefix('pwa')->name('pwa.')->group(function () {
    Route::get('/get-initial-data', [PwaController::class, 'getInitialData'])->name('initial-data');
    Route::post('/update-pin-hash-setup', [PwaController::class, 'updatePinHash'])->name('pin.update');
    Route::post('/activity-events', [AgentActivityController::class, 'store'])
        ->name('activity-events')
        ->middleware('throttle:sync');
    Route::post('/lock-sync', [PwaController::class, 'lockSync'])->name('lock-sync');
    Route::post('/sync-data-post', [SyncController::class, 'store'])
        ->name('sync-data-post')
        ->middleware('throttle:sync');
    Route::get('/sync-batches/{syncUuid}/status', [SyncController::class, 'batchStatus'])
        ->name('sync-batches.status')
        ->middleware('throttle:sync');
    Route::post('/sync-batches/{syncUuid}/cancel', [SyncController::class, 'cancelBatch'])
        ->name('sync-batches.cancel')
        ->middleware('throttle:sync');
    Route::get('/check-sync-permission', [PwaController::class, 'checkPermission'])->name('check-sync-permission');
    Route::get('/gains/rapport', [PwaController::class, 'gainsData'])->name('gains.data');
    Route::get('/nouveau-carnet/{client_id}', [CarnetController::class, 'agentCreate'])->name('carnets.create');
    Route::post('/store-carnet', [CarnetController::class, 'store'])->name('carnets.store');
    Route::get('/check-status/{matricule}', [PwaController::class, 'checkAgentStatus']);

});

// Route::middleware('throttle:sync')->group(function () {
//     Route::post('/lock-sync', [PwaController::class, 'lockSync'])->name('lock-sync');
//     Route::post('/sync-data-post', [SyncController::class, 'store'])->name('sync-data-post');
//     Route::get('/sync-batches/{syncUuid}/status', [SyncController::class, 'batchStatus'])->name('sync-batches.status');
//     Route::post('/sync-batches/{syncUuid}/cancel', [SyncController::class, 'cancelBatch'])->name('sync-batches.cancel');
// });
Route::get('/api/ping', function () {
    return response()->json(['status' => 'ok']);
});
Route::middleware(['auth:sanctum', 'role:Agent', 'throttle:sync'])->post('/sync', [SyncController::class, 'synchroniser']);
