<?php

namespace App\Services;

use App\Models\SalaryAdvance;
use App\Models\SalaryAdvanceRepayment;
use Illuminate\Validation\ValidationException;

class SalaryAdvanceRecoveryService
{
    public function scheduledAmount(string $beneficiaryType, int $beneficiaryId, int $month, int $year): float
    {
        return (float) $this->advancesForPeriod($beneficiaryType, $beneficiaryId, $month, $year)
            ->sum('montant');
    }

    public function reserveForPayroll(
        string $beneficiaryType,
        int $beneficiaryId,
        int $month,
        int $year,
        float $grossSalary,
        float $otherDeductions
    ): float {
        $advances = $this->advancesForPeriod($beneficiaryType, $beneficiaryId, $month, $year, true);
        $total = 0;
        $foreignKey = $beneficiaryType === 'agent' ? 'agent_id' : 'employe_administratif_id';

        foreach ($advances as $advance) {
            $repayment = SalaryAdvanceRepayment::where('salary_advance_id', $advance->id)
                ->lockForUpdate()
                ->first();
            $amount = $repayment ? (float) $repayment->montant : (float) $advance->montant;

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'salary_advance' => 'Une avance à récupérer doit avoir un montant strictement positif.',
                ]);
            }

            if ($grossSalary < $otherDeductions + $total + $amount) {
                throw ValidationException::withMessages([
                    'salary_advance' => 'Le salaire disponible ne permet pas de récupérer intégralement l’avance prévue. La paie ne peut pas être validée avec une retenue partielle.',
                ]);
            }

            if (! $repayment) {
                SalaryAdvanceRepayment::create([
                    'salary_advance_id' => $advance->id,
                    $foreignKey => $beneficiaryId,
                    'mois' => $month,
                    'annee' => $year,
                    'montant' => $amount,
                    'statut' => 'prepare',
                ]);
            }

            $total += $amount;
        }

        return $total;
    }

    private function advancesForPeriod(string $beneficiaryType, int $beneficiaryId, int $month, int $year, bool $lock = false)
    {
        $foreignKey = $beneficiaryType === 'agent' ? 'agent_id' : 'employe_administratif_id';

        $query = SalaryAdvance::where($foreignKey, $beneficiaryId)
            ->where('statut', 'en_cours')
            ->where('mois_recuperation', $month)
            ->where('annee_recuperation', $year)
            ->orderBy('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get();
    }
}
