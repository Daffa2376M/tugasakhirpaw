<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ruangan extends Model
{
    protected $table = 'ruangan';
    protected $primaryKey = 'nama_ruangan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'nama_ruangan',
        'harga_per_jam',
    ];

    protected $casts = [
        'harga_per_jam' => 'integer',
    ];

    public function komputers()
    {
        return $this->hasMany(Komputer::class, 'nama_ruangan', 'nama_ruangan');
    }
}
