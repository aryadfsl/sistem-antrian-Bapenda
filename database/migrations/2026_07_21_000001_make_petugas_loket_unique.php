<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                "UPDATE users u
                 JOIN (
                    SELECT loket_id, MIN(id) AS keep_id
                    FROM users
                    WHERE loket_id IS NOT NULL
                    GROUP BY loket_id
                    HAVING COUNT(*) > 1
                 ) d ON u.loket_id = d.loket_id
                 SET u.loket_id = NULL, u.is_active = 0
                 WHERE u.id <> d.keep_id"
            );
        }

        if (Schema::hasIndex('users', 'users_loket_id_index')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['loket_id']);
            });
        }

        if (! Schema::hasIndex('users', 'users_loket_id_unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('loket_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('users', 'users_loket_id_unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['loket_id']);
            });
        }

        if (! Schema::hasIndex('users', 'users_loket_id_index')) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('loket_id');
            });
        }
    }
};
