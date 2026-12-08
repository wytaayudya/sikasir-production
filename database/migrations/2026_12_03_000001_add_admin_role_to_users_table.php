<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('kasir', 'distributor', 'admin') NOT NULL DEFAULT 'kasir'");

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['kasir', 'distributor', 'admin'])->default('kasir')->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('kasir', 'distributor') NOT NULL DEFAULT 'kasir'");

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['kasir', 'distributor'])->default('kasir')->change();
        });
    }
};
