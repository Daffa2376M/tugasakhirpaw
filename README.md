<img src="assets/icon.svg" width="64" height="64" alt="">

# Sistem Manajemen Warnet (Internet Cafe) — Kelompok 11

Aplikasi manajemen operasional warnet berbasis **Laravel** (PHP 8.2+) dan **MySQL/MariaDB** (`db_warnet`) yang diselaraskan dengan rancangan Use Case **Proposal PAW** + **Presentasi Kelompok 11** (*Laporan Kendala* & *Timer Auto-Kosong*), dengan skema basis data yang sudah dinormalisasi (bebas redundansi).

## Daftar Use Case Sesuai Rancangan

### Aktor Member
1. **Login & Logout** (`ID User` + `Password`)
2. **Lihat Daftar Ruangan & Status PC** (Kategori ruangan, tarif/jam, status `kosong`/`digunakan`, kondisi `baik`/`rusak`, jadwal booking)
3. **Booking PC Member** (Validasi `ID & Nama Member`, pilih `Ruangan & No PC`, input waktu & total jam, anti-bentrok jadwal, **Diskon Member 10%**, pembayaran -> masuk Monitoring Karyawan)
4. **Laporkan Kendala** (`Hardware` / `Software` per unit PC -> dikirim ke Monitoring Admin)

### Aktor Karyawan / Admin
1. **Login & Logout**
2. **Pelanggan Walk-In: Member (Datang Langsung)** (Validasi `ID & Nama Member`, pilih `Ruangan & No PC`, cek Data Booking, **Diskon 10%**, pembayaran -> Monitoring)
3. **Pelanggan Walk-In: Non-Member** (Input nama pelanggan, pilih `Ruangan & No PC`, **wajib cek Data Booking**, pembayaran tanpa diskon -> Monitoring)
4. **Monitoring PC Real-Time** (Status okupansi + timer countdown **Auto-Kosong**, kelola kondisi fisik `baik`/`rusak`, panel **Data Booking** + check-in/batal, panel **Data Pelanggan Selesai Bermain**, serta tindak lanjut **Laporan Kendala** dari Member)
5. **Pelayanan & Pesan Makanan Kantin** (Antrean penyajian per bilik `disiapkan` → `diantar` → `selesai`, kasir cepat per `No PC` atau umum, penyimpanan rincian item di `detail_pesanan_makanan`)
6. **Lihat Laporan** (Rekapitulasi transaksi pembayaran Billing PC & Makanan beserta detail menu, serta log riwayat sesi bermain)

## Perbaikan Normalisasi Basis Data (`db_warnet`)

- Menghapus tabel redundan `member` (disatukan ke `user` via `role`).
- Menggabungkan `booking_member`, `no_member`, dan `riwayat_sesi` ke `transaksi_sesi` serta menghapus kolom transitif `nama_ruangan` (diturunkan dari `komputer.nama_ruangan`).
- Menghapus duplikasi `no_pc` di `pembayaran` saat transaksi sudah merujuk ke `id_sesi`, menyeragamkan nominal ke `pembayaran.total_bayar`, dan menambahkan `status_penyajian` (`disiapkan`, `diantar`, `selesai`) khusus transaksi kantin.
- Menambahkan `detail_pesanan_makanan` agar `menu_makanan` berelasi normal dengan `pembayaran`.
- Menambahkan `laporan_kendala` untuk alur laporan kendala hardware/software tanpa duplikasi nama pelapor atau nama ruangan.
- Menyeragamkan password seed di `database/db_warnet_full.sql` dan `database/seeders/DatabaseSeeder.php` menggunakan hash bcrypt.

## Cara Menjalankan di Device Lain

1. Pastikan **PHP 8.2+** (ekstensi `pdo_mysql` & `mysqli` aktif), **Composer**, dan **MySQL / MariaDB** (XAMPP/Laragon/Docker) sudah terpasang.
2. Clone repository lalu pasang dependensi Laravel:
   ```bash
   git clone git@github.com:Daffa2376M/tugasakhirpaw.git
   cd tugasakhirpaw
   composer install
   ```
3. Salin `.env.example` menjadi `.env`, sesuaikan kredensial database `db_warnet`, lalu buat app key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Buat database `db_warnet` lalu jalankan migrasi & seed **atau** langsung import `database/db_warnet_full.sql` via phpMyAdmin:
   ```bash
   php artisan migrate --seed
   ```
5. Jalankan server Laravel:
   ```bash
   php artisan serve
   ```
6. Buka `http://127.0.0.1:8000` dan login dengan akun demo:
   - **Admin**: `ADM01` / `admin123`
   - **Member**: `MBR01` / `member123`, `MBR02` / `member456`, `MBR03` / `member789`
