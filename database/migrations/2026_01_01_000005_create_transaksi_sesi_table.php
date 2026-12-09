<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transaksi_sesi')) {
            Schema::create('transaksi_sesi', function (Blueprint $table) {
                $table->increments('id_sesi');
                $table->enum('tipe_pelanggan', ['member', 'non-member']);
                $table->string('id_user', 20)->nullable();
                $table->string('nama_tamu', 100)->nullable();
                $table->integer('no_pc');
                $table->dateTime('jam_mulai_main');
                $table->decimal('total_jam', 5, 2);
                $table->integer('total_harga');
                $table->enum('status_sesi', ['aktif', 'selesai'])->default('aktif');

                $table->foreign('id_user', 'fk_sesi_user')
                    ->references('id_user')
                    ->on('user')
                    ->onDelete('set null')
                    ->onUpdate('cascade');

                $table->foreign('no_pc', 'fk_sesi_komputer')
                    ->references('no_pc')
                    ->on('komputer')
                    ->onUpdate('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_sesi');
    }
};
