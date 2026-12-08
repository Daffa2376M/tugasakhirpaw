<?php

namespace App\Services;

use App\Models\Komputer;
use App\Models\Pembayaran;
use App\Models\TransaksiSesi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SesiLifecycleService
{
    /**
     * Sinkronisasi status PC & sesi secara real-time:
     * - Auto-kosong jika sesi aktif melewati jam_selesai.
     * - Aktivasi otomatis jadwal booking yang waktunya sudah tiba.
     */
    public function syncStatusPc(): int
    {
        return DB::transaction(function () {
            $now = Carbon::now();
            $perubahan = 0;

            $sesiAktifs = TransaksiSesi::where('status_sesi', 'aktif')
                ->lockForUpdate()
                ->get();

            foreach ($sesiAktifs as $sesi) {
                if ($sesi->jam_selesai->lte($now)) {
                    $sesi->update([
                        'status_sesi' => 'selesai',
                        'waktu_selesai_aktual' => $sesi->jam_selesai,
                    ]);
                    $perubahan++;
                }
            }

            $bookings = TransaksiSesi::where('status_sesi', 'booking')
                ->orderBy('jam_mulai_main', 'asc')
                ->lockForUpdate()
                ->get();

            $pcAktifIds = TransaksiSesi::where('status_sesi', 'aktif')
                ->pluck('no_pc')
                ->unique()
                ->all();

            foreach ($bookings as $booking) {
                if ($booking->jam_selesai->lte($now)) {
                    $booking->update([
                        'status_sesi' => 'selesai',
                        'waktu_selesai_aktual' => $booking->jam_selesai,
                    ]);
                    $perubahan++;
                    continue;
                }

                if ($booking->jam_mulai_main->lte($now) && !in_array($booking->no_pc, $pcAktifIds, true)) {
                    $pc = Komputer::where('no_pc', $booking->no_pc)->lockForUpdate()->first();
                    if ($pc && $pc->kondisi === 'baik') {
                        $booking->update(['status_sesi' => 'aktif']);
                        $pcAktifIds[] = $booking->no_pc;
                        $perubahan++;
                    }
                }
            }

            $komputers = Komputer::lockForUpdate()->get();
            foreach ($komputers as $pc) {
                $seharusnyaStatus = in_array($pc->no_pc, $pcAktifIds, true) ? 'digunakan' : 'kosong';
                if ($pc->status !== $seharusnyaStatus) {
                    $pc->update(['status' => $seharusnyaStatus]);
                    $perubahan++;
                }
            }

            return $perubahan;
        });
    }

    /**
     * Membuat transaksi sesi (Booking Member / Walk-In Member / Walk-In Non-Member)
     * beserta pembayaran billing (termasuk diskon member 10% bila memenuhi syarat)
     * dan validasi anti-bentrok jadwal.
     *
     * @return array{sesi: TransaksiSesi, pembayaran: Pembayaran, harga_normal: int, diskon: int, total_bayar: int}
     */
    public function buatSesiDanPembayaran(array $data): array
    {
        $this->syncStatusPc();

        return DB::transaction(function () use ($data) {
            $komputer = Komputer::with('ruangan')
                ->where('no_pc', $data['no_pc'])
                ->lockForUpdate()
                ->firstOrFail();

            if (!empty($data['nama_ruangan']) && $komputer->nama_ruangan !== $data['nama_ruangan']) {
                throw new \RuntimeException("PC #{$komputer->no_pc} bukan berada di ruangan {$data['nama_ruangan']}.");
            }

            if ($komputer->kondisi !== 'baik') {
                throw new \RuntimeException("PC #{$komputer->no_pc} sedang dalam kondisi RUSAK dan tidak dapat dipilih.");
            }

            $now = Carbon::now();
            $jamMulai = Carbon::parse($data['jam_mulai_main']);
            $totalJam = (float) $data['total_jam'];

            if ($jamMulai->lt($now->copy()->subMinutes(10))) {
                throw new \RuntimeException('Waktu mulai bermain tidak boleh di masa lalu (lebih dari 10 menit yang lalu).');
            }

            $jamSelesai = $jamMulai->copy()->addMinutes((int) round($totalJam * 60));

            $jadwalTerkunci = TransaksiSesi::where('no_pc', $komputer->no_pc)
                ->whereIn('status_sesi', ['booking', 'aktif'])
                ->lockForUpdate()
                ->get();

            foreach ($jadwalTerkunci as $existing) {
                if ($existing->jam_mulai_main->lt($jamSelesai) && $existing->jam_selesai->gt($jamMulai)) {
                    throw new \RuntimeException(
                        "Jadwal bentrok pada PC #{$komputer->no_pc} dengan sesi/booking {$existing->nama_pemain} "
                        . "({$existing->jam_mulai_main->format('d M Y H:i')} - {$existing->jam_selesai->format('H:i')} WIB)."
                    );
                }
            }

            $mulaiSekarang = $jamMulai->lte($now->copy()->addMinutes(5));
            if ($mulaiSekarang && $komputer->status === 'digunakan') {
                throw new \RuntimeException("PC #{$komputer->no_pc} saat ini sedang digunakan.");
            }

            $tarifPerJam = (int) $komputer->ruangan->harga_per_jam;
            $isMember = $data['tipe_pelanggan'] === 'member';
            $diskonPersen = $isMember ? 10 : 0;

            $hargaNormal = (int) round($tarifPerJam * $totalJam);
            $diskon = (int) round($hargaNormal * ($diskonPersen / 100));
            $totalBayar = $hargaNormal - $diskon;

            $statusSesi = $mulaiSekarang ? 'aktif' : 'booking';

            $sesi = TransaksiSesi::create([
                'jenis_pemesanan' => $data['jenis_pemesanan'],
                'tipe_pelanggan' => $data['tipe_pelanggan'],
                'id_user' => $isMember ? $data['id_user'] : null,
                'nama_tamu' => $isMember ? null : trim((string) $data['nama_tamu']),
                'no_pc' => $komputer->no_pc,
                'jam_mulai_main' => $jamMulai,
                'total_jam' => $totalJam,
                'tarif_per_jam' => $tarifPerJam,
                'diskon_persen' => $diskonPersen,
                'status_sesi' => $statusSesi,
                'waktu_selesai_aktual' => null,
            ]);

            // no_pc dibiarkan NULL di pembayaran karena sudah merujuk ke id_sesi (tanpa redundansi)
            $pembayaran = Pembayaran::create([
                'jenis' => 'Billing PC',
                'id_sesi' => $sesi->id_sesi,
                'no_pc' => null,
                'total_bayar' => $totalBayar,
                'waktu_bayar' => $now,
            ]);

            if ($statusSesi === 'aktif') {
                $komputer->update(['status' => 'digunakan']);
            }

            return [
                'sesi' => $sesi->load(['komputer.ruangan', 'user']),
                'pembayaran' => $pembayaran,
                'harga_normal' => $hargaNormal,
                'diskon' => $diskon,
                'total_bayar' => $totalBayar,
            ];
        });
    }

    public function selesaiSesiPc(int $noPc): void
    {
        DB::transaction(function () use ($noPc) {
            $komputer = Komputer::where('no_pc', $noPc)->lockForUpdate()->firstOrFail();

            TransaksiSesi::where('no_pc', $noPc)
                ->where('status_sesi', 'aktif')
                ->update([
                    'status_sesi' => 'selesai',
                    'waktu_selesai_aktual' => Carbon::now(),
                ]);

            $komputer->update(['status' => 'kosong']);
        });
    }

    public function checkInBooking(int $idSesi): TransaksiSesi
    {
        $this->syncStatusPc();

        return DB::transaction(function () use ($idSesi) {
            $sesi = TransaksiSesi::where('id_sesi', $idSesi)->lockForUpdate()->firstOrFail();
            if ($sesi->status_sesi !== 'booking') {
                throw new \RuntimeException('Hanya jadwal berstatus BOOKING yang dapat dimulai.');
            }

            $komputer = Komputer::where('no_pc', $sesi->no_pc)->lockForUpdate()->firstOrFail();
            if ($komputer->kondisi !== 'baik') {
                throw new \RuntimeException("PC #{$komputer->no_pc} sedang rusak.");
            }
            if ($komputer->status === 'digunakan') {
                throw new \RuntimeException("PC #{$komputer->no_pc} masih digunakan sesi lain.");
            }

            $now = Carbon::now();
            $jamMulaiBaru = $now->lt($sesi->jam_mulai_main) ? $now : $sesi->jam_mulai_main;
            $jamSelesaiBaru = $jamMulaiBaru->copy()->addMinutes((int) round($sesi->total_jam * 60));

            $jadwalLain = TransaksiSesi::where('no_pc', $sesi->no_pc)
                ->where('id_sesi', '!=', $sesi->id_sesi)
                ->whereIn('status_sesi', ['booking', 'aktif'])
                ->lockForUpdate()
                ->get();

            foreach ($jadwalLain as $lain) {
                if ($lain->jam_mulai_main->lt($jamSelesaiBaru) && $lain->jam_selesai->gt($jamMulaiBaru)) {
                    throw new \RuntimeException(
                        "Tidak bisa check-in lebih awal karena bentrok dengan jadwal {$lain->nama_pemain} "
                        . "({$lain->jam_mulai_main->format('H:i')} - {$lain->jam_selesai->format('H:i')} WIB)."
                    );
                }
            }

            $sesi->update([
                'status_sesi' => 'aktif',
                'jam_mulai_main' => $jamMulaiBaru,
            ]);

            $komputer->update(['status' => 'digunakan']);

            return $sesi;
        });
    }

    public function batalkanBooking(int $idSesi): void
    {
        DB::transaction(function () use ($idSesi) {
            $sesi = TransaksiSesi::where('id_sesi', $idSesi)->lockForUpdate()->firstOrFail();
            if ($sesi->status_sesi !== 'booking') {
                throw new \RuntimeException('Hanya jadwal berstatus BOOKING yang dapat dibatalkan.');
            }

            Pembayaran::where('id_sesi', $sesi->id_sesi)
                ->where('jenis', 'Billing PC')
                ->delete();

            $sesi->update(['status_sesi' => 'dibatalkan']);
        });
    }
}
