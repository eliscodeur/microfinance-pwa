<?php

namespace Tests\Unit;

use App\Models\EmployeAdministratif;
use App\Models\Fonction;
use Tests\TestCase;

class EmployeAdministratifSalaryTest extends TestCase
{
    public function test_effective_salary_uses_a_positive_individual_salary(): void
    {
        $employe = new EmployeAdministratif(['salaire_base' => 180000]);
        $employe->setRelation('fonction', new Fonction(['salaire_base_defaut' => 150000]));

        $this->assertEquals(180000, $employe->salaire_effectif);
    }

    public function test_effective_salary_falls_back_to_the_function_scale_when_individual_salary_is_zero(): void
    {
        $employe = new EmployeAdministratif(['salaire_base' => 0, 'fonction_id' => 1]);
        $employe->setRelation('fonction', new Fonction(['salaire_base_defaut' => 150000]));

        $this->assertEquals(150000, $employe->salaire_effectif);
    }
}
