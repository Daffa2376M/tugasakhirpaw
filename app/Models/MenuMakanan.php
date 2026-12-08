<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuMakanan extends Model
{
    protected $table = 'menu_makanan';
    protected $primaryKey = 'id_makanan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_makanan',
        'nama_makanan',
        'harga',
    ];

    protected $casts = [
        'harga' => 'integer',
    ];

    public function detailPesanans()
    {
        return $this->hasMany(DetailPesananMakanan::class, 'id_makanan', 'id_makanan');
    }
}
