<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTanggapansTable extends Migration
{
    public function up()
    {
        Schema::create('tanggapans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporans')->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->text('isi_tanggapan');
            $table->timestamps();

            $table->index(['laporan_id']);
            $table->index(['admin_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('tanggapans');
    }
}
