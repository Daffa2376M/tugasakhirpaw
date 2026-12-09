<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('komputer')) {
            Schema::create('komputer', function (Blueprint $table) {
                $table->integer('no_pc')->primary();
                $table->string('nama_ruangan', 30);
                $table->enum('status', ['digunakan', 'kosong'])->default('kosong');
                $table->enum('kondisi', ['baik', 'rusak'])->default('baik');

                $table->foreign('nama_ruangan', 'fk_komputer_ruangan')
                    ->references('nama_ruangan')
                    ->on('ruangan')
                    ->onUpdate('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('komputer');
    }
};
