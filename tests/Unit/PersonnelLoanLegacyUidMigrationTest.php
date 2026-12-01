<?php

namespace Tests\Unit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PersonnelLoanLegacyUidMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'personnel_loan_uid_migration_test',
            'database.connections.personnel_loan_uid_migration_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('personnel_loan_uid_migration_test');

        Schema::create('personnel_loans', function (Blueprint $table) {
            $table->id();
            $table->char('advance_uid', 26);
            $table->unique('advance_uid', 'salary_advances_advance_uid_unique');
            $table->char('loan_uid', 26)->unique();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('personnel_loan_uid_migration_test');
        parent::tearDown();
    }

    public function test_migration_removes_the_required_legacy_uid_and_can_restore_it(): void
    {
        DB::table('personnel_loans')->insert([
            'advance_uid' => '01H00000000000000000000001',
            'loan_uid' => '01H00000000000000000000001',
        ]);

        $migration = require base_path('database/migrations/2026_12_01_131500_remove_legacy_advance_uid_from_personnel_loans.php');
        $migration->up();

        $this->assertFalse(Schema::hasColumn('personnel_loans', 'advance_uid'));
        $this->assertSame('01H00000000000000000000001', DB::table('personnel_loans')->value('loan_uid'));

        $migration->down();

        $this->assertTrue(Schema::hasColumn('personnel_loans', 'advance_uid'));
        $this->assertSame('01H00000000000000000000001', DB::table('personnel_loans')->value('advance_uid'));
    }
}
