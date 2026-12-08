<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPesananMakanan extends Model
{
    protected $table = 'detail_pesanan_makanan';
    protected $primaryKey = 'id_detail';
    public $timestamps = false;

    protected $fillable = [
        'id_pembayaran',
        'id_makanan',
        'qty',
        'harga_satuan',
    ];

    protected $casts = [
        'qty' => 'integer',
        'harga_satuan' => 'integer',
    ];

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function menuMakanan()
    {
        return $this->belongsTo(MenuMakanan::class, 'id_makanan', 'id_makanan');
    }

    public function getSubtotalAttribute(): int
    {
        return $this->qty * $this->harga_satuan;
    }
}
