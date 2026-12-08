<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pembayaran')) {
            Schema::create('pembayaran', function (Blueprint $table) {
                $table->increments('id_pembayaran');
                $table->enum('jenis', ['Billing PC', 'Makanan']);
                $table->unsignedInteger('id_sesi')->nullable();
                $table->integer('no_pc')->nullable();
                $table->integer('total_bayar');
                $table->dateTime('waktu_bayar')->useCurrent();

                $table->foreign('id_sesi', 'fk_pembayaran_sesi')
                    ->references('id_sesi')
                    ->on('transaksi_sesi')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');

                $table->foreign('no_pc', 'fk_pembayaran_komputer')
                    ->references('no_pc')
                    ->on('komputer')
                    ->onUpdate('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
