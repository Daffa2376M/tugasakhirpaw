<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';
    public $timestamps = false;

    protected $fillable = [
        'jenis',
        'id_sesi',
        'no_pc',
        'nominal_makanan',
        'waktu_bayar',
    ];

    protected $casts = [
        'waktu_bayar' => 'datetime',
        'nominal_makanan' => 'integer',
    ];

    public function transaksiSesi()
    {
        return $this->belongsTo(TransaksiSesi::class, 'id_sesi', 'id_sesi');
    }

    public function komputer()
    {
        return $this->belongsTo(Komputer::class, 'no_pc', 'no_pc');
    }

    public function getNominalTotalAttribute(): int
    {
        if ($this->jenis === 'Billing PC') {
            return $this->transaksiSesi ? (int) $this->transaksiSesi->total_harga : 0;
        }
        return (int) ($this->nominal_makanan ?? 0);
    }
}
