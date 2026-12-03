<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('salary_advances', 'personnel_loans');
        Schema::rename('deductions_avances', 'personnel_loan_repayments');

        Schema::table('personnel_loans', function (Blueprint $table) {
            $table->char('loan_uid', 26)->nullable()->unique('pl_loan_uid_uq');
            $table->decimal('montant_principal', 12, 2)->default(0);
            $table->decimal('taux_interet', 8, 4)->default(0);
            $table->decimal('interet_total', 12, 2)->default(0);
        });

        DB::table('personnel_loans')
            ->orderBy('id')
            ->get(['id', 'advance_uid', 'montant_total'])
            ->each(function ($loan) {
                DB::table('personnel_loans')
                    ->where('id', $loan->id)
                    ->update([
                        'loan_uid'          => $loan->advance_uid,
                        'montant_principal' => $loan->montant_total,
                        'interet_total'     => 0,
                    ]);
            });

        if (Schema::hasTable('mouvements_caisses')) {
            DB::table('mouvements_caisses')
                ->where('source_type', \App\Models\SalaryAdvance::class)
                ->update(['source_type' => \App\Models\PersonnelLoan::class]);
        }

        if (Schema::hasTable('audits') && Schema::hasColumn('audits', 'auditable_type')) {
            DB::table('audits')
                ->where('auditable_type', \App\Models\SalaryAdvance::class)
                ->update(['auditable_type' => \App\Models\PersonnelLoan::class]);
        }

        Schema::table('personnel_loan_repayments', function (Blueprint $table) {
            $table->renameColumn('salary_advance_id', 'personnel_loan_id');
        });

        Schema::create('salary_advances', function (Blueprint $table) {
            $table->id();
            $table->char('advance_uid', 26)->unique('sa_advance_uid_uq');
            $table->unsignedBigInteger('agent_id')->nullable();
            $table->unsignedBigInteger('employe_administratif_id')->nullable();
            $table->decimal('montant', 12, 2);
            $table->unsignedTinyInteger('mois_recuperation')->nullable();
            $table->unsignedSmallInteger('annee_recuperation')->nullable();
            $table->string('statut')->default('en_attente');
            $table->text('motif')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('rejected_by')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('disbursed_by')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->timestamps();

            $table->foreign('agent_id', 'sa_agent_fk')->references('id')->on('agents')->nullOnDelete();
            $table->foreign('employe_administratif_id', 'sa_emp_admin_fk')->references('id')->on('employe_administratifs')->nullOnDelete();
            $table->foreign('created_by', 'sa_created_by_fk')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by', 'sa_approved_by_fk')->references('id')->on('users')->nullOnDelete();
            $table->foreign('rejected_by', 'sa_rejected_by_fk')->references('id')->on('users')->nullOnDelete();
            $table->foreign('disbursed_by', 'sa_disbursed_by_fk')->references('id')->on('users')->nullOnDelete();

            $table->index(['agent_id', 'statut'], 'sa_agent_statut_idx');
            $table->index(['employe_administratif_id', 'statut'], 'sa_emp_admin_statut_idx');
            $table->index(['annee_recuperation', 'mois_recuperation'], 'sa_annee_mois_recup_idx');
        });

        Schema::create('salary_advance_repayments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('salary_advance_id');
            $table->unsignedBigInteger('agent_id')->nullable();
            $table->unsignedBigInteger('employe_administratif_id')->nullable();
            $table->unsignedTinyInteger('mois');
            $table->unsignedSmallInteger('annee');
            $table->decimal('montant', 12, 2);
            $table->string('statut')->default('prepare');
            $table->timestamps();

            $table->foreign('salary_advance_id', 'sar_salary_advance_fk')->references('id')->on('salary_advances')->cascadeOnDelete();
            $table->foreign('agent_id', 'sar_agent_fk')->references('id')->on('agents')->nullOnDelete();
            $table->foreign('employe_administratif_id', 'sar_emp_admin_fk')->references('id')->on('employe_administratifs')->nullOnDelete();

            $table->unique('salary_advance_id', 'sar_salary_advance_uq');
            $table->index(['agent_id', 'mois', 'annee'], 'sar_agent_mois_annee_idx');
            $table->index(['employe_administratif_id', 'mois', 'annee'], 'sar_emp_admin_mois_annee_idx');
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            Schema::dropIfExists('salary_advance_repayments');
            Schema::dropIfExists('salary_advances');

            if (Schema::hasTable('mouvements_caisses')) {
                DB::table('mouvements_caisses')
                    ->where('source_type', \App\Models\PersonnelLoan::class)
                    ->update(['source_type' => \App\Models\SalaryAdvance::class]);
            }

            if (Schema::hasTable('audits') && Schema::hasColumn('audits', 'auditable_type')) {
                DB::table('audits')
                    ->where('auditable_type', \App\Models\PersonnelLoan::class)
                    ->update(['auditable_type' => \App\Models\SalaryAdvance::class]);
            }

            Schema::rename('personnel_loans', 'salary_advances');

            Schema::table('personnel_loan_repayments', function (Blueprint $table) {
                $table->renameColumn('personnel_loan_id', 'salary_advance_id');
            });

            Schema::rename('personnel_loan_repayments', 'deductions_avances');

            Schema::table('salary_advances', function (Blueprint $table) {
                if (Schema::hasIndex('salary_advances', 'pl_loan_uid_uq')) {
                    $table->dropUnique('pl_loan_uid_uq');
                }
                $table->dropColumn(['loan_uid', 'montant_principal', 'taux_interet', 'interet_total']);
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
};
