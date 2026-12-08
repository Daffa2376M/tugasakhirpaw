<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class TransaksiSesi extends Model
{
    protected $table = 'transaksi_sesi';
    protected $primaryKey = 'id_sesi';
    public $timestamps = false;

    protected $fillable = [
        'jenis_pemesanan',
        'tipe_pelanggan',
        'id_user',
        'nama_tamu',
        'no_pc',
        'jam_mulai_main',
        'total_jam',
        'tarif_per_jam',
        'diskon_persen',
        'status_sesi',
        'waktu_selesai_aktual',
    ];

    protected $casts = [
        'jam_mulai_main' => 'datetime',
        'waktu_selesai_aktual' => 'datetime',
        'total_jam' => 'float',
        'tarif_per_jam' => 'integer',
        'diskon_persen' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function komputer()
    {
        return $this->belongsTo(Komputer::class, 'no_pc', 'no_pc');
    }

    public function pembayaran()
    {
        return $this->hasOne(Pembayaran::class, 'id_sesi', 'id_sesi')
            ->where('jenis', 'Billing PC');
    }

    public function semuaPembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'id_sesi', 'id_sesi');
    }

    public function getNamaPemainAttribute(): string
    {
        if ($this->tipe_pelanggan === 'member') {
            return $this->user ? "{$this->user->nama} ({$this->id_user})" : ($this->id_user ?? 'Member');
        }

        return $this->nama_tamu ?: 'Tamu Non-Member';
    }

    public function getJamSelesaiAttribute(): Carbon
    {
        $menit = (int) round($this->total_jam * 60);

        return $this->jam_mulai_main->copy()->addMinutes($menit);
    }

    public function getHargaNormalAttribute(): int
    {
        return (int) round($this->tarif_per_jam * $this->total_jam);
    }

    public function getNominalDiskonAttribute(): int
    {
        return (int) round($this->harga_normal * ($this->diskon_persen / 100));
    }

    public function getTotalHargaAttribute(): int
    {
        return $this->harga_normal - $this->nominal_diskon;
    }
}
