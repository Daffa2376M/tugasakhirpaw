<?php

namespace App\Http\Controllers;

use App\Models\Komputer;
use App\Models\LaporanKendala;
use App\Models\Ruangan;
use App\Models\TransaksiSesi;
use App\Services\SesiLifecycleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberController extends Controller
{
    public function __construct(
        private readonly SesiLifecycleService $sesiService
    ) {
    }

    public function dashboard()
    {
        $this->sesiService->syncStatusPc();

        $user = Auth::user();
        $ruangans = Ruangan::with(['komputers' => function ($q) {
            $q->orderBy('no_pc', 'asc')->with(['sesiAktif', 'bookingMendatang']);
        }])->get();

        $komputersBaik = Komputer::with('ruangan')
            ->where('kondisi', 'baik')
            ->orderBy('no_pc', 'asc')
            ->get();

        $sesiDanBookingSaya = TransaksiSesi::with(['komputer.ruangan', 'pembayaran'])
            ->where('id_user', $user->id_user)
            ->whereIn('status_sesi', ['aktif', 'booking'])
            ->orderBy('jam_mulai_main', 'asc')
            ->get();

        $kendalaSaya = LaporanKendala::with('komputer.ruangan')
            ->where('id_user', $user->id_user)
            ->orderByDesc('id_laporan')
            ->limit(10)
            ->get();

        return view('member.dashboard', compact(
            'user',
            'ruangans',
            'komputersBaik',
            'sesiDanBookingSaya',
            'kendalaSaya'
        ));
    }

    public function storeBooking(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'id_member' => 'required|string|max:20',
            'nama_member' => 'required|string|max:100',
            'nama_ruangan' => 'required|string|exists:ruangan,nama_ruangan',
            'no_pc' => 'required|integer|exists:komputer,no_pc',
            'jam_mulai_main' => 'required|date',
            'total_jam' => 'required|numeric|min:0.5|max:24',
        ], [
            'id_member.required' => 'ID Member wajib terisi.',
            'nama_member.required' => 'Nama Member wajib terisi.',
            'nama_ruangan.required' => 'Pilih kategori ruangan terlebih dahulu.',
            'no_pc.required' => 'Pilih unit PC terlebih dahulu.',
            'jam_mulai_main.required' => 'Waktu mulai bermain wajib diisi.',
            'total_jam.required' => 'Durasi bermain wajib diisi.',
            'total_jam.min' => 'Minimal durasi bermain adalah 0.5 jam (30 menit).',
        ]);

        if (strcasecmp(trim($data['id_member']), $user->id_user) !== 0
            || strcasecmp(trim($data['nama_member']), $user->nama) !== 0) {
            return back()->withInput()->with('error', 'ID & Nama Member tidak cocok dengan akun yang sedang login.');
        }

        try {
            $hasil = $this->sesiService->buatSesiDanPembayaran([
                'jenis_pemesanan' => 'booking',
                'tipe_pelanggan' => 'member',
                'id_user' => $user->id_user,
                'nama_tamu' => null,
                'nama_ruangan' => $data['nama_ruangan'],
                'no_pc' => (int) $data['no_pc'],
                'jam_mulai_main' => $data['jam_mulai_main'],
                'total_jam' => (float) $data['total_jam'],
            ]);

            $sesi = $hasil['sesi'];
            $statusTeks = $sesi->status_sesi === 'aktif'
                ? 'Sesi langsung AKTIF dan tercatat di Monitoring Karyawan.'
                : 'Jadwal BOOKING tercatat dan dikirim ke Monitoring Karyawan.';

            return redirect()->route('member.dashboard')->with(
                'success',
                "Booking berhasil! PC #{$sesi->no_pc} ({$sesi->komputer->nama_ruangan}) pada "
                . "{$sesi->jam_mulai_main->format('d M Y H:i')} WIB. {$statusTeks} "
                . 'Total bayar (Diskon Member 10%): Rp ' . number_format($hasil['total_bayar'], 0, ',', '.')
            );
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function storeKendala(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'no_pc' => 'required|integer|exists:komputer,no_pc',
            'kategori' => 'required|in:hardware,software',
            'deskripsi' => 'required|string|min:5|max:1000',
        ], [
            'no_pc.required' => 'Pilih unit PC yang mengalami kendala.',
            'kategori.required' => 'Pilih kategori kendala (Hardware atau Software).',
            'deskripsi.required' => 'Jelaskan detail kendala yang terjadi.',
            'deskripsi.min' => 'Deskripsi kendala minimal 5 karakter.',
        ]);

        LaporanKendala::create([
            'id_user' => $user->id_user,
            'no_pc' => (int) $data['no_pc'],
            'kategori' => $data['kategori'],
            'deskripsi' => trim($data['deskripsi']),
            'status' => 'menunggu',
        ]);

        return redirect()->route('member.dashboard')
            ->with('success', "Laporan kendala untuk PC #{$data['no_pc']} berhasil dikirim ke Admin.");
    }
}
