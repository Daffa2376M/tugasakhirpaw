<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('laporan_kendala')) {
            Schema::create('laporan_kendala', function (Blueprint $table) {
                $table->increments('id_laporan');
                $table->string('id_user', 20);
                $table->integer('no_pc');
                $table->enum('kategori', ['hardware', 'software']);
                $table->text('deskripsi');
                $table->enum('status', ['menunggu', 'diproses', 'selesai'])->default('menunggu');
                $table->string('catatan_admin', 255)->nullable();
                $table->timestamps();

                $table->foreign('id_user', 'fk_kendala_user')
                    ->references('id_user')
                    ->on('user')
                    ->onUpdate('cascade');

                $table->foreign('no_pc', 'fk_kendala_komputer')
                    ->references('no_pc')
                    ->on('komputer')
                    ->onUpdate('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_kendala');
    }
};
