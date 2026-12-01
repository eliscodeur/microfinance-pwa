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
            $table->char('loan_uid', 26)->nullable()->unique();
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
            $table->char('advance_uid', 26)->unique();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('employe_administratif_id')->nullable()->constrained('employe_administratifs')->nullOnDelete();
            $table->decimal('montant', 12, 2);
            $table->unsignedTinyInteger('mois_recuperation')->nullable();
            $table->unsignedSmallInteger('annee_recuperation')->nullable();
            $table->string('statut')->default('en_attente');
            $table->text('motif')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('disbursed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disbursed_at')->nullable();
            $table->timestamps();
            $table->index(['agent_id', 'statut']);
            $table->index(['employe_administratif_id', 'statut']);
            $table->index(['annee_recuperation', 'mois_recuperation']);
        });

        Schema::create('salary_advance_repayments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salary_advance_id')->constrained('salary_advances')->cascadeOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('employe_administratif_id')->nullable()->constrained('employe_administratifs')->nullOnDelete();
            $table->unsignedTinyInteger('mois');
            $table->unsignedSmallInteger('annee');
            $table->decimal('montant', 12, 2);
            $table->string('statut')->default('prepare');
            $table->timestamps();
            $table->unique('salary_advance_id');
            $table->index(['agent_id', 'mois', 'annee']);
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
                $table->dropUnique('personnel_loans_loan_uid_unique');
                $table->dropColumn(['loan_uid', 'montant_principal', 'taux_interet', 'interet_total']);
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
};
