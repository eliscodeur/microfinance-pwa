<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $userReferences = collect(DB::select("PRAGMA foreign_key_list('bonuses')"))
                ->where('table', 'users')
                ->pluck('from')
                ->all();

            if (in_array('admin_id', $userReferences, true) && in_array('validated_by', $userReferences, true)) {
                return;
            }

            throw new RuntimeException('SQLite cannot update existing bonus foreign keys; rebuild the bonuses table first.');
        }

        Schema::table('bonuses', function (Blueprint $table) {
            $table->dropForeign(['admin_id']);
            $table->dropForeign(['validated_by']);
        });

        DB::table('bonuses')
            ->whereNotNull('admin_id')
            ->whereNotIn('admin_id', DB::table('users')->select('id'))
            ->update(['admin_id' => null]);

        DB::table('bonuses')
            ->whereNotNull('validated_by')
            ->whereNotIn('validated_by', DB::table('users')->select('id'))
            ->update(['validated_by' => null]);

        Schema::table('bonuses', function (Blueprint $table) {
            $table->foreign('admin_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('validated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('bonuses', function (Blueprint $table) {
            $table->dropForeign(['admin_id']);
            $table->dropForeign(['validated_by']);
        });

        DB::table('bonuses')
            ->whereNotNull('admin_id')
            ->whereNotIn('admin_id', DB::table('admins')->select('id'))
            ->update(['admin_id' => null]);

        DB::table('bonuses')
            ->whereNotNull('validated_by')
            ->whereNotIn('validated_by', DB::table('admins')->select('id'))
            ->update(['validated_by' => null]);

        Schema::table('bonuses', function (Blueprint $table) {
            $table->foreign('admin_id')->references('id')->on('admins')->cascadeOnDelete();
            $table->foreign('validated_by')->references('id')->on('admins');
        });
    }
};
