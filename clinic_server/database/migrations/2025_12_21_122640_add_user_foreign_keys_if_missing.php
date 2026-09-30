<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            !Schema::hasTable('users') ||
            !Schema::hasTable('clinic_infos') ||
            !Schema::hasTable('roles')
        ) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (!$this->foreignKeyExists('users', 'users_clinic_id_foreign')) {
                $table->foreign('clinic_id', 'users_clinic_id_foreign')
                    ->references('id')
                    ->on('clinic_infos')
                    ->nullOnDelete();
            }

            if (!$this->foreignKeyExists('users', 'users_role_id_foreign')) {
                $table->foreign('role_id', 'users_role_id_foreign')
                    ->references('id')
                    ->on('roles')
                    ->cascadeOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if ($this->foreignKeyExists('users', 'users_clinic_id_foreign')) {
                $table->dropForeign('users_clinic_id_foreign');
            }

            if ($this->foreignKeyExists('users', 'users_role_id_foreign')) {
                $table->dropForeign('users_role_id_foreign');
            }
        });
    }

    private function foreignKeyExists(string $table, string $constraint): bool
    {
        $database = DB::getDatabaseName();

        return !empty(DB::select(
            'select constraint_name from information_schema.table_constraints
             where table_schema = ? and table_name = ? and constraint_name = ? and constraint_type = ?',
            [$database, $table, $constraint, 'FOREIGN KEY']
        ));
    }
};
