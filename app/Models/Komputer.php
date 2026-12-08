<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Komputer extends Model
{
    protected $table = 'komputer';
    protected $primaryKey = 'no_pc';
    public $incrementing = false;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'no_pc',
        'nama_ruangan',
        'status',
        'kondisi',
    ];

    protected $casts = [
        'no_pc' => 'integer',
    ];

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class, 'nama_ruangan', 'nama_ruangan');
    }

    public function transaksiSesis()
    {
        return $this->hasMany(TransaksiSesi::class, 'no_pc', 'no_pc');
    }

    public function sesiAktif()
    {
        return $this->hasOne(TransaksiSesi::class, 'no_pc', 'no_pc')
            ->where('status_sesi', 'aktif')
            ->latestOfMany('id_sesi');
    }

    public function bookingMendatang()
    {
        return $this->hasMany(TransaksiSesi::class, 'no_pc', 'no_pc')
            ->where('status_sesi', 'booking')
            ->orderBy('jam_mulai_main', 'asc');
    }

    public function laporanKendalas()
    {
        return $this->hasMany(LaporanKendala::class, 'no_pc', 'no_pc');
    }

    public function isTersedia(): bool
    {
        return $this->status === 'kosong' && $this->kondisi === 'baik';
    }
}
