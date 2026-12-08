<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('detail_pesanan_makanan')) {
            Schema::create('detail_pesanan_makanan', function (Blueprint $table) {
                $table->increments('id_detail');
                $table->unsignedInteger('id_pembayaran');
                $table->string('id_makanan', 10);
                $table->unsignedInteger('qty');
                $table->integer('harga_satuan');

                $table->unique(['id_pembayaran', 'id_makanan'], 'uq_detail_pembayaran_makanan');

                $table->foreign('id_pembayaran', 'fk_detail_pembayaran')
                    ->references('id_pembayaran')
                    ->on('pembayaran')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');

                $table->foreign('id_makanan', 'fk_detail_makanan')
                    ->references('id_makanan')
                    ->on('menu_makanan')
                    ->onUpdate('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pesanan_makanan');
    }
};
