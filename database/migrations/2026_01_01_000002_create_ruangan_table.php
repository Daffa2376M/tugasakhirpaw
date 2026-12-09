<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ruangan')) {
            Schema::create('ruangan', function (Blueprint $table) {
                $table->string('nama_ruangan', 30)->primary();
                $table->integer('harga_per_jam');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ruangan');
    }
};
