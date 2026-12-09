<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('menu_makanan')) {
            Schema::create('menu_makanan', function (Blueprint $table) {
                $table->string('id_makanan', 10)->primary();
                $table->string('nama_makanan', 50);
                $table->integer('harga');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_makanan');
    }
};
