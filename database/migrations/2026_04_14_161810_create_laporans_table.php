<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLaporansTable extends Migration
{
    public function up()
    {
        Schema::create('laporans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul');
            $table->text('deskripsi');
            $table->string('kategori', 100);
            $table->string('lokasi')->nullable();
            $table->string('foto')->nullable();
            $table->enum('status', ['menunggu', 'diproses', 'selesai', 'ditolak'])->default('menunggu');
            $table->string('kode_token', 64)->unique();
            $table->timestamps();

            $table->index(['status']);
            $table->index(['kategori']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('laporans');
    }
}
