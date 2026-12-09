<?php

namespace App\Http\Controllers;

use App\Models\Komputer;
use App\Models\Pembayaran;
use App\Models\Ruangan;
use App\Models\TransaksiSesi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MemberController extends Controller
{
    public function dashboard()
    {
        $user = Auth::user();
        $ruangans = Ruangan::with(['komputers' => function ($q) {
            $q->orderBy('no_pc', 'asc')->with('sesiAktif');
        }])->get();

        $komputersTersedia = Komputer::with('ruangan')
            ->where('status', 'kosong')
            ->where('kondisi', 'baik')
            ->orderBy('no_pc', 'asc')
            ->get();

        $sesiAktifSaya = TransaksiSesi::with('komputer.ruangan')
            ->where('id_user', $user->id_user)
            ->where('status_sesi', 'aktif')
            ->orderByDesc('id_sesi')
            ->get();

        $totalSesiSaya = TransaksiSesi::where('id_user', $user->id_user)->count();

        return view('member.dashboard', compact(
            'user',
            'ruangans',
            'komputersTersedia',
            'sesiAktifSaya',
            'totalSesiSaya'
        ));
    }

    public function storeBooking(Request $request)
    {
        $request->validate([
            'no_pc' => 'required|integer|exists:komputer,no_pc',
            'jam_mulai_main' => 'required|date',
            'total_jam' => 'required|numeric|min:0.5|max:24',
        ], [
            'no_pc.required' => 'Pilih unit PC terlebih dahulu.',
            'jam_mulai_main.required' => 'Waktu mulai bermain wajib diisi.',
            'total_jam.required' => 'Durasi bermain wajib diisi.',
            'total_jam.min' => 'Minimal durasi bermain adalah 0.5 jam (30 menit).',
        ]);

        $user = Auth::user();

        try {
            $hasil = DB::transaction(function () use ($request, $user) {
                $komputer = Komputer::with('ruangan')
                    ->where('no_pc', $request->no_pc)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($komputer->status !== 'kosong' || $komputer->kondisi !== 'baik') {
                    throw new \RuntimeException("PC #{$komputer->no_pc} sedang digunakan atau dalam kondisi rusak.");
                }

                $tarifPerJam = $komputer->ruangan->harga_per_jam;
                $totalJam = (float) $request->total_jam;
                $hargaNormal = (int) round($tarifPerJam * $totalJam);
                $diskon = (int) round($hargaNormal * 0.10);
                $totalHarga = $hargaNormal - $diskon;

                $sesi = TransaksiSesi::create([
                    'tipe_pelanggan' => 'member',
                    'id_user' => $user->id_user,
                    'nama_tamu' => null,
                    'no_pc' => $komputer->no_pc,
                    'jam_mulai_main' => Carbon::parse($request->jam_mulai_main),
                    'total_jam' => $totalJam,
                    'total_harga' => $totalHarga,
                    'status_sesi' => 'aktif',
                ]);

                Pembayaran::create([
                    'jenis' => 'Billing PC',
                    'id_sesi' => $sesi->id_sesi,
                    'no_pc' => $komputer->no_pc,
                    'nominal_makanan' => null,
                    'waktu_bayar' => now(),
                ]);

                $komputer->update([
                    'status' => 'digunakan',
                ]);

                return [
                    'no_pc' => $komputer->no_pc,
                    'ruangan' => $komputer->nama_ruangan,
                    'total_harga' => $totalHarga,
                ];
            });

            return redirect()->route('member.dashboard')->with(
                'success',
                "Booking berhasil! PC #{$hasil['no_pc']} ({$hasil['ruangan']}) siap digunakan. Total bayar setelah diskon member 10%: Rp " . number_format($hasil['total_harga'], 0, ',', '.')
            );
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function riwayat()
    {
        $user = Auth::user();
        $riwayatSesi = TransaksiSesi::with(['komputer.ruangan', 'pembayaran'])
            ->where('id_user', $user->id_user)
            ->orderByDesc('id_sesi')
            ->get();

        return view('member.riwayat', compact('user', 'riwayatSesi'));
    }
}
