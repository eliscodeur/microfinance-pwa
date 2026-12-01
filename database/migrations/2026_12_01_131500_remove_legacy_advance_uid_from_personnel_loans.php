<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('personnel_loans')
            || ! Schema::hasColumn('personnel_loans', 'advance_uid')
            || ! Schema::hasColumn('personnel_loans', 'loan_uid')) {
            return;
        }

        DB::table('personnel_loans')
            ->whereNull('loan_uid')
            ->update(['loan_uid' => DB::raw('advance_uid')]);

        Schema::table('personnel_loans', function (Blueprint $table) {
            $table->dropUnique('salary_advances_advance_uid_unique');
            $table->dropColumn('advance_uid');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('personnel_loans')
            || ! Schema::hasColumn('personnel_loans', 'loan_uid')
            || Schema::hasColumn('personnel_loans', 'advance_uid')) {
            return;
        }

        Schema::table('personnel_loans', function (Blueprint $table) {
            $table->char('advance_uid', 26)->nullable();
        });

        DB::table('personnel_loans')
            ->whereNull('advance_uid')
            ->update(['advance_uid' => DB::raw('loan_uid')]);

        Schema::table('personnel_loans', function (Blueprint $table) {
            $table->char('advance_uid', 26)->nullable(false)->change();
            $table->unique('advance_uid', 'personnel_loans_advance_uid_unique');
        });
    }
};
