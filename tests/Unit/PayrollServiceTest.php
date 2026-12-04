<?php

namespace Tests\Unit;

use App\Models\Agent;
use App\Services\PayrollService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PayrollServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'payroll_test',
            'database.connections.payroll_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('payroll_test');

        Schema::create('carnet_agent_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agent_id');
            $table->unsignedBigInteger('carnet_id');
            $table->dateTime('assigned_at');
        });
        Schema::create('carnets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_tontine_id')->nullable();
        });
        Schema::create('category_tontines', function (Blueprint $table) {
            $table->id();
            $table->decimal('prix', 12, 2)->nullable();
        });
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agent_id');
            $table->decimal('montant_total', 12, 2);
            $table->string('type')->default('deboursement');
            $table->dateTime('created_at');
            $table->dateTime('inclus_dans_salaire_at')->nullable();
        });
        Schema::create('bonuses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agent_id');
            $table->unsignedBigInteger('cycle_id')->nullable();
            $table->unsignedBigInteger('paiement_id')->nullable();
            $table->decimal('montant', 12, 2);
        });
        Schema::create('salary_grids', function (Blueprint $table) {
            $table->id();
            $table->string('ulid')->nullable();
            $table->decimal('seuil_min', 12, 2)->nullable();
            $table->decimal('seuil_max', 12, 2);
            $table->decimal('salaire_base', 12, 2)->default(0);
            $table->decimal('commission_travail', 12, 2)->default(0);
            $table->decimal('taux_carnet', 5, 2)->default(0);
            $table->date('date_debut');
            $table->date('date_fin')->nullable();
            $table->boolean('est_actif')->default(true);
        });
    }

    protected function tearDown(): void
    {
        DB::purge('payroll_test');
        parent::tearDown();
    }

    public function test_monthly_payroll_uses_cycle_commission_lines_not_the_whole_mixed_payment(): void
    {
        DB::table('salary_grids')->insert([
            'seuil_min' => 0,
            'seuil_max' => 10000,
            'date_debut' => '2026-01-01',
            'est_actif' => true,
        ]);
        DB::table('paiements')->insert([
            [
                'id' => 1,
                'agent_id' => 7,
                'montant_total' => 700,
                'type' => 'deboursement',
                'created_at' => '2026-12-10 10:00:00',
                'inclus_dans_salaire_at' => null,
            ],
            [
                'id' => 2,
                'agent_id' => 7,
                'montant_total' => 900,
                'type' => 'deboursement',
                'created_at' => '2026-12-11 10:00:00',
                'inclus_dans_salaire_at' => '2026-12-12 10:00:00',
            ],
            [
                'id' => 3,
                'agent_id' => 7,
                'montant_total' => 500,
                'type' => 'deboursement',
                'created_at' => '2026-11-30 10:00:00',
                'inclus_dans_salaire_at' => null,
            ],
            [
                'id' => 4,
                'agent_id' => 7,
                'montant_total' => 0,
                'type' => 'rejet',
                'created_at' => '2026-12-13 10:00:00',
                'inclus_dans_salaire_at' => null,
            ],
        ]);
        DB::table('bonuses')->insert([
            ['agent_id' => 7, 'cycle_id' => null, 'paiement_id' => 1, 'montant' => 400],
            ['agent_id' => 7, 'cycle_id' => 11, 'paiement_id' => 1, 'montant' => 100],
            ['agent_id' => 7, 'cycle_id' => 12, 'paiement_id' => 1, 'montant' => 200],
            ['agent_id' => 7, 'cycle_id' => 13, 'paiement_id' => 2, 'montant' => 900],
            ['agent_id' => 7, 'cycle_id' => 14, 'paiement_id' => 3, 'montant' => 500],
            ['agent_id' => 7, 'cycle_id' => 15, 'paiement_id' => 4, 'montant' => 120],
        ]);

        $agent = new Agent();
        $agent->setRawAttributes(['id' => 7], true);

        $result = (new PayrollService())->calculerCommissionGlobaleCarnets(
            $agent,
            '2026-12-01',
            '2026-12-31'
        );

        $this->assertSame(300.0, $result['montant_total_commission_cycle']);
        $this->assertSame(400.0, $result['montant_total_bonus']);
    }
}
