<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('warnet:info', function () {
    $this->info('Sistem Manajemen Warnet - Kelompok 11 Teknik Informatika UTM');
})->purpose('Menampilkan informasi aplikasi');
