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
        'total_bayar',
        'waktu_bayar',
        'status_penyajian',
    ];

    protected $casts = [
        'waktu_bayar' => 'datetime',
        'total_bayar' => 'integer',
    ];

    public function transaksiSesi()
    {
        return $this->belongsTo(TransaksiSesi::class, 'id_sesi', 'id_sesi');
    }

    public function komputer()
    {
        return $this->belongsTo(Komputer::class, 'no_pc', 'no_pc');
    }

    public function detailMakanans()
    {
        return $this->hasMany(DetailPesananMakanan::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function getNomorPcTerkaitAttribute(): ?int
    {
        return $this->transaksiSesi?->no_pc ?? $this->no_pc;
    }

    public function getNamaRuanganTerkaitAttribute(): ?string
    {
        return $this->transaksiSesi?->komputer?->nama_ruangan ?? $this->komputer?->nama_ruangan;
    }

    public function getRingkasanMakananAttribute(): string
    {
        if ($this->detailMakanans->isEmpty()) {
            return 'Pesanan Kafe / Makanan';
        }

        return $this->detailMakanans
            ->map(function (DetailPesananMakanan $detail) {
                $nama = $detail->menuMakanan->nama_makanan ?? $detail->id_makanan;
                return "{$nama} x{$detail->qty}";
            })
            ->implode(', ');
    }
}
