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
        'tipe_pelanggan',
        'id_user',
        'nama_tamu',
        'no_pc',
        'jam_mulai_main',
        'total_jam',
        'total_harga',
        'status_sesi',
    ];

    protected $casts = [
        'jam_mulai_main' => 'datetime',
        'total_jam' => 'float',
        'total_harga' => 'integer',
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
        return $this->hasOne(Pembayaran::class, 'id_sesi', 'id_sesi');
    }

    public function getNamaPemainAttribute(): string
    {
        if ($this->tipe_pelanggan === 'member') {
            return $this->user ? "{$this->user->nama} ({$this->id_user})" : ($this->id_user ?? 'Member (Terhapus)');
        }
        return $this->nama_tamu ?: 'Tamu Non-Member';
    }

    public function getJamSelesaiAttribute(): Carbon
    {
        $menit = (int) round($this->total_jam * 60);
        return $this->jam_mulai_main->copy()->addMinutes($menit);
    }
}
