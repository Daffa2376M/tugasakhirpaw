<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'id_user' => 'ADM01',
                'nama' => 'Admin Warnet',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_user' => 'MBR01',
                'nama' => 'Teq Dusit Anggoro',
                'password' => Hash::make('member123'),
                'role' => 'member',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_user' => 'MBR02',
                'nama' => 'Mochammad Daffa Atha Richo',
                'password' => Hash::make('member456'),
                'role' => 'member',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_user' => 'MBR03',
                'nama' => 'Rizki Gunawan',
                'password' => Hash::make('member789'),
                'role' => 'member',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($users as $u) {
            DB::table('user')->updateOrInsert(['id_user' => $u['id_user']], $u);
        }

        $ruangans = [
            ['nama_ruangan' => 'VIP', 'harga_per_jam' => 10000],
            ['nama_ruangan' => 'Non-VIP', 'harga_per_jam' => 5000],
        ];

        foreach ($ruangans as $r) {
            DB::table('ruangan')->updateOrInsert(['nama_ruangan' => $r['nama_ruangan']], $r);
        }

        $komputers = [
            ['no_pc' => 1, 'nama_ruangan' => 'VIP', 'status' => 'kosong', 'kondisi' => 'baik'],
            ['no_pc' => 2, 'nama_ruangan' => 'VIP', 'status' => 'kosong', 'kondisi' => 'baik'],
            ['no_pc' => 3, 'nama_ruangan' => 'Non-VIP', 'status' => 'kosong', 'kondisi' => 'baik'],
            ['no_pc' => 4, 'nama_ruangan' => 'Non-VIP', 'status' => 'kosong', 'kondisi' => 'baik'],
            ['no_pc' => 5, 'nama_ruangan' => 'Non-VIP', 'status' => 'kosong', 'kondisi' => 'baik'],
        ];

        foreach ($komputers as $k) {
            DB::table('komputer')->updateOrInsert(['no_pc' => $k['no_pc']], $k);
        }

        $menus = [
            ['id_makanan' => 'MK01', 'nama_makanan' => 'Indomie Goreng', 'harga' => 8000],
            ['id_makanan' => 'MK02', 'nama_makanan' => 'Nasi Goreng', 'harga' => 12000],
            ['id_makanan' => 'MK03', 'nama_makanan' => 'Es Teh', 'harga' => 3000],
            ['id_makanan' => 'MK04', 'nama_makanan' => 'Kopi', 'harga' => 5000],
        ];

        foreach ($menus as $m) {
            DB::table('menu_makanan')->updateOrInsert(['id_makanan' => $m['id_makanan']], $m);
        }
    }
}
