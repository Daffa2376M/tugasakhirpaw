<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'user';
    protected $primaryKey = 'id_user';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id_user',
        'nama',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
    ];

    public function transaksiSesis()
    {
        return $this->hasMany(TransaksiSesi::class, 'id_user', 'id_user');
    }

    public function laporanKendalas()
    {
        return $this->hasMany(LaporanKendala::class, 'id_user', 'id_user');
    }
}
