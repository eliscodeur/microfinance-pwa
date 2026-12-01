<?php

namespace Tests\Unit;

use App\Models\PersonnelLoan;
use App\Models\SalaryAdvance;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PersonnelLoanSplitMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'personnel_loan_split_test',
            'database.connections.personnel_loan_split_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('personnel_loan_split_test');

        foreach (['agents', 'employe_administratifs', 'users'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
            });
        }

        Schema::create('salary_advances', function (Blueprint $table) {
            $table->id();
            $table->char('advance_uid', 26);
            $table->decimal('montant_total', 12, 2);
        });
        Schema::create('deductions_avances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salary_advance_id')->constrained('salary_advances');
        });
        Schema::create('mouvements_caisses', function (Blueprint $table) {
            $table->id();
            $table->string('source_type');
            $table->unsignedBigInteger('source_id');
        });
        Schema::create('audits', function (Blueprint $table) {
            $table->id();
            $table->string('auditable_type');
        });
    }

    protected function tearDown(): void
    {
        DB::purge('personnel_loan_split_test');
        parent::tearDown();
    }

    public function test_migration_splits_legacy_loans_and_preserves_polymorphic_history(): void
    {
        DB::table('salary_advances')->insert([
            'id' => 1,
            'advance_uid' => '01H00000000000000000000001',
            'montant_total' => 125000,
        ]);
        DB::table('deductions_avances')->insert(['id' => 1, 'salary_advance_id' => 1]);
        DB::table('mouvements_caisses')->insert([
            'source_type' => SalaryAdvance::class,
            'source_id' => 1,
        ]);
        DB::table('audits')->insert(['auditable_type' => SalaryAdvance::class]);

        $migration = require base_path('database/migrations/2026_12_01_000000_split_personnel_loans_and_salary_advances.php');
        $migration->up();

        $loan = DB::table('personnel_loans')->where('id', 1)->first();
        $this->assertSame('01H00000000000000000000001', $loan->loan_uid);
        $this->assertEquals(125000, $loan->montant_principal);
        $this->assertEquals(0, $loan->interet_total);
        $this->assertSame(1, DB::table('personnel_loan_repayments')->value('personnel_loan_id'));
        $this->assertSame(PersonnelLoan::class, DB::table('mouvements_caisses')->value('source_type'));
        $this->assertSame(PersonnelLoan::class, DB::table('audits')->value('auditable_type'));
        $this->assertTrue(Schema::hasTable('salary_advances'));
        $this->assertTrue(Schema::hasTable('salary_advance_repayments'));
        $this->assertSame('personnel_loans', DB::select('PRAGMA foreign_key_list("personnel_loan_repayments")')[0]->table);

        $migration->down();

        $this->assertSame(1, DB::table('salary_advances')->where('id', 1)->value('id'));
        $this->assertSame(1, DB::table('deductions_avances')->value('salary_advance_id'));
        $this->assertSame(SalaryAdvance::class, DB::table('mouvements_caisses')->value('source_type'));
        $this->assertSame(SalaryAdvance::class, DB::table('audits')->value('auditable_type'));
    }
}
