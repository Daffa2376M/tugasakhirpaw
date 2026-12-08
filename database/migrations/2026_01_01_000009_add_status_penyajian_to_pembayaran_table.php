<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pembayaran') && !Schema::hasColumn('pembayaran', 'status_penyajian')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                $table->enum('status_penyajian', ['disiapkan', 'diantar', 'selesai'])
                    ->nullable()
                    ->after('waktu_bayar');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pembayaran') && Schema::hasColumn('pembayaran', 'status_penyajian')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                $table->dropColumn('status_penyajian');
            });
        }
    }
};
