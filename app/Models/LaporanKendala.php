<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanKendala extends Model
{
    protected $table = 'laporan_kendala';
    protected $primaryKey = 'id_laporan';

    protected $fillable = [
        'id_user',
        'no_pc',
        'kategori',
        'deskripsi',
        'status',
        'catatan_admin',
    ];

    protected $casts = [
        'no_pc' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function komputer()
    {
        return $this->belongsTo(Komputer::class, 'no_pc', 'no_pc');
    }
}
