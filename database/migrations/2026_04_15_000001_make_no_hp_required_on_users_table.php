<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MakeNoHpRequiredOnUsersTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('users', 'no_hp')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('no_hp', 30)->after('email');
                $table->index(['no_hp']);
            });
        }

        // Pastikan data lama yang masih NULL tidak membuat ALTER TABLE gagal.
        // Dibuat unik-per-baris agar tidak bentrok.
        DB::table('users')
            ->whereNull('no_hp')
            ->update(['no_hp' => DB::raw("CONCAT('0000000000', id)")]);

        // Ubah kolom jadi NOT NULL. Pakai SQL mentah agar tidak butuh doctrine/dbal.
        DB::statement('ALTER TABLE users MODIFY no_hp VARCHAR(30) NOT NULL');
    }

    public function down()
    {
        // Kembalikan jadi nullable.
        DB::statement('ALTER TABLE users MODIFY no_hp VARCHAR(30) NULL');
    }
}
