<?php

namespace App\Http\Controllers;

use App\Models\DetailPesananMakanan;
use App\Models\Komputer;
use App\Models\LaporanKendala;
use App\Models\MenuMakanan;
use App\Models\Pembayaran;
use App\Models\Ruangan;
use App\Models\TransaksiSesi;
use App\Models\User;
use App\Services\SesiLifecycleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function __construct(
        private readonly SesiLifecycleService $sesiService
    ) {
    }

    public function dashboard()
    {
        $this->sesiService->syncStatusPc();

        $komputers = Komputer::with(['ruangan', 'sesiAktif.user'])
            ->orderBy('no_pc', 'asc')
            ->get();

        $totalKosong = $komputers->where('status', 'kosong')->where('kondisi', 'baik')->count();
        $totalDigunakan = $komputers->where('status', 'digunakan')->count();
        $totalRusak = $komputers->where('kondisi', 'rusak')->count();

        $pendapatanHariIni = Pembayaran::whereDate('waktu_bayar', Carbon::today())
            ->sum('total_bayar');

        $totalPendapatanSemua = Pembayaran::sum('total_bayar');

        // Data Booking (Member & Non-Member) mendatang untuk Monitoring & Cek Jadwal
        $dataBooking = TransaksiSesi::with(['user', 'komputer.ruangan'])
            ->where('status_sesi', 'booking')
            ->orderBy('jam_mulai_main', 'asc')
            ->get();

        // Data Member/Pelanggan Selesai Bermain terbaru (Proposal 2.2.8)
        $sesiSelesaiTerbaru = TransaksiSesi::with(['user', 'komputer.ruangan'])
            ->where('status_sesi', 'selesai')
            ->orderByDesc('waktu_selesai_aktual')
            ->orderByDesc('id_sesi')
            ->limit(10)
            ->get();

        // Laporan Kendala dari Member (PPTX ADM-06)
        $laporanKendalas = LaporanKendala::with(['user', 'komputer.ruangan'])
            ->orderByRaw("CASE status WHEN 'menunggu' THEN 1 WHEN 'diproses' THEN 2 ELSE 3 END")
            ->orderByDesc('id_laporan')
            ->get();

        $antreanKantinCount = Pembayaran::where('jenis', 'Makanan')
            ->whereIn('status_penyajian', ['disiapkan', 'diantar'])
            ->count();

        return view('admin.dashboard', compact(
            'komputers',
            'totalKosong',
            'totalDigunakan',
            'totalRusak',
            'pendapatanHariIni',
            'totalPendapatanSemua',
            'dataBooking',
            'sesiSelesaiTerbaru',
            'laporanKendalas',
            'antreanKantinCount'
        ));
    }

    public function syncStatus()
    {
        $perubahan = $this->sesiService->syncStatusPc();

        return response()->json([
            'ok' => true,
            'changed' => $perubahan,
        ]);
    }

    public function showWalkIn()
    {
        $this->sesiService->syncStatusPc();

        $members = User::where('role', 'member')->orderBy('id_user', 'asc')->get();
        $ruangans = Ruangan::orderBy('nama_ruangan', 'asc')->get();
        $komputersBaik = Komputer::with(['ruangan', 'sesiAktif'])
            ->where('kondisi', 'baik')
            ->orderBy('no_pc', 'asc')
            ->get();

        // <<include>> Lihat Data Booking (Member & Non Member) untuk cegah bentrok jadwal
        $jadwalTerkunci = TransaksiSesi::with(['user', 'komputer.ruangan'])
            ->whereIn('status_sesi', ['booking', 'aktif'])
            ->orderBy('jam_mulai_main', 'asc')
            ->get();

        return view('admin.walkin', compact(
            'members',
            'ruangans',
            'komputersBaik',
            'jadwalTerkunci'
        ));
    }

    public function storeWalkIn(Request $request)
    {
        $rules = [
            'tipe_pelanggan' => 'required|in:member,non-member',
            'nama_ruangan' => 'required|string|exists:ruangan,nama_ruangan',
            'no_pc' => 'required|integer|exists:komputer,no_pc',
            'jam_mulai_main' => 'required|date',
            'total_jam' => 'required|numeric|min:0.5|max:24',
        ];

        if ($request->tipe_pelanggan === 'member') {
            $rules['id_user'] = 'required|string|max:20|exists:user,id_user';
            $rules['nama_member'] = 'required|string|max:100';
        } else {
            $rules['nama_tamu'] = 'required|string|max:100';
        }

        $validated = $request->validate($rules, [
            'id_user.required' => 'ID Member wajib diisi atau dipilih.',
            'id_user.exists' => 'ID Member tidak terdaftar.',
            'nama_member.required' => 'Nama Member wajib diisi untuk validasi identitas.',
            'nama_tamu.required' => 'Nama pelanggan Non-Member wajib diisi.',
            'nama_ruangan.required' => 'Pilih kategori ruangan terlebih dahulu.',
            'no_pc.required' => 'Pilih unit PC yang tersedia.',
            'total_jam.min' => 'Minimal durasi bermain adalah 0.5 jam.',
        ]);

        $idUser = null;
        if ($validated['tipe_pelanggan'] === 'member') {
            $idUser = strtoupper(trim($validated['id_user']));
            $member = User::where('id_user', $idUser)
                ->where('role', 'member')
                ->first();

            if (!$member || strcasecmp(trim($validated['nama_member']), $member->nama) !== 0) {
                return back()->withInput()->with('error', 'ID & Nama Member tidak cocok dengan data akun Member terdaftar.');
            }
        }

        try {
            $hasil = $this->sesiService->buatSesiDanPembayaran([
                'jenis_pemesanan' => 'walk-in',
                'tipe_pelanggan' => $validated['tipe_pelanggan'],
                'id_user' => $idUser,
                'nama_tamu' => $validated['nama_tamu'] ?? null,
                'nama_ruangan' => $validated['nama_ruangan'],
                'no_pc' => (int) $validated['no_pc'],
                'jam_mulai_main' => $validated['jam_mulai_main'],
                'total_jam' => (float) $validated['total_jam'],
            ]);

            $sesi = $hasil['sesi'];
            $labelTipe = $validated['tipe_pelanggan'] === 'member'
                ? 'Member (Diskon 10%)'
                : 'Non-Member';

            return redirect()->route('admin.dashboard')->with(
                'success',
                "Transaksi Walk-In {$labelTipe} pada PC #{$sesi->no_pc} ({$sesi->komputer->nama_ruangan}) berhasil! "
                . 'Total bayar: Rp ' . number_format($hasil['total_bayar'], 0, ',', '.')
            );
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function selesaiBermain(int $no_pc)
    {
        $this->sesiService->selesaiSesiPc($no_pc);

        return redirect()->route('admin.dashboard')
            ->with('success', "Sesi pada PC #{$no_pc} telah diselesaikan dan dicatat ke riwayat. Status PC kembali KOSONG.");
    }

    public function mulaiBooking(int $id_sesi)
    {
        try {
            $sesi = $this->sesiService->checkInBooking($id_sesi);

            return redirect()->route('admin.dashboard')
                ->with('success', "Booking #{$sesi->id_sesi} pada PC #{$sesi->no_pc} berhasil dimulai (status PC: DIGUNAKAN).");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function batalBooking(int $id_sesi)
    {
        try {
            $this->sesiService->batalkanBooking($id_sesi);

            return redirect()->route('admin.dashboard')
                ->with('success', "Jadwal booking #{$id_sesi} berhasil dibatalkan.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function toggleKondisi(int $no_pc)
    {
        $komputer = Komputer::findOrFail($no_pc);

        if ($komputer->status === 'digunakan' && $komputer->kondisi === 'baik') {
            return back()->with('error', "PC #{$no_pc} sedang digunakan. Selesaikan sesi bermain terlebih dahulu sebelum menandai rusak.");
        }

        $kondisiBaru = $komputer->kondisi === 'baik' ? 'rusak' : 'baik';
        $komputer->update(['kondisi' => $kondisiBaru]);

        return back()->with('success', "Kondisi PC #{$no_pc} berhasil diubah menjadi " . strtoupper($kondisiBaru) . '.');
    }

    public function updateKendala(Request $request, int $id_laporan)
    {
        $data = $request->validate([
            'status' => 'required|in:menunggu,diproses,selesai',
            'catatan_admin' => 'nullable|string|max:255',
            'set_kondisi_pc' => 'nullable|in:tetap,baik,rusak',
        ]);

        try {
            DB::transaction(function () use ($data, $id_laporan) {
                $laporan = LaporanKendala::with('komputer')->lockForUpdate()->findOrFail($id_laporan);

                $laporan->update([
                    'status' => $data['status'],
                    'catatan_admin' => isset($data['catatan_admin']) ? trim($data['catatan_admin']) : null,
                ]);

                $aksiPc = $data['set_kondisi_pc'] ?? 'tetap';
                if ($aksiPc !== 'tetap' && $laporan->komputer) {
                    if ($aksiPc === 'rusak' && $laporan->komputer->status === 'digunakan') {
                        throw new \RuntimeException("PC #{$laporan->no_pc} sedang digunakan; selesaikan sesi dulu sebelum menandai rusak.");
                    }
                    $laporan->komputer->update(['kondisi' => $aksiPc]);
                }
            });

            return redirect()->route('admin.dashboard')
                ->with('success', "Status laporan kendala #{$id_laporan} berhasil diperbarui.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function showMakanan()
    {
        $this->sesiService->syncStatusPc();

        $menus = MenuMakanan::orderBy('id_makanan', 'asc')->get();
        $komputers = Komputer::with(['ruangan', 'sesiAktif.user'])
            ->orderBy('no_pc', 'asc')
            ->get();

        $antreanSaji = Pembayaran::with(['komputer.ruangan', 'transaksiSesi.komputer.ruangan', 'transaksiSesi.user', 'detailMakanans.menuMakanan'])
            ->where('jenis', 'Makanan')
            ->whereIn('status_penyajian', ['disiapkan', 'diantar'])
            ->orderByRaw("CASE status_penyajian WHEN 'disiapkan' THEN 1 WHEN 'diantar' THEN 2 ELSE 3 END")
            ->orderBy('waktu_bayar', 'asc')
            ->get();

        $riwayatSelesai = Pembayaran::with(['komputer', 'transaksiSesi.komputer', 'transaksiSesi.user', 'detailMakanans.menuMakanan'])
            ->where('jenis', 'Makanan')
            ->where(function ($q) {
                $q->where('status_penyajian', 'selesai')
                    ->orWhereNull('status_penyajian');
            })
            ->orderByDesc('id_pembayaran')
            ->limit(15)
            ->get();

        $jumlahDisiapkan = $antreanSaji->where('status_penyajian', 'disiapkan')->count();
        $jumlahDiantar = $antreanSaji->where('status_penyajian', 'diantar')->count();
        $jumlahSelesaiHariIni = Pembayaran::where('jenis', 'Makanan')
            ->whereDate('waktu_bayar', Carbon::today())
            ->where(function ($q) {
                $q->where('status_penyajian', 'selesai')
                    ->orWhereNull('status_penyajian');
            })
            ->count();
        $omzetKantinHariIni = Pembayaran::where('jenis', 'Makanan')
            ->whereDate('waktu_bayar', Carbon::today())
            ->sum('total_bayar');

        return view('admin.makanan', compact(
            'menus',
            'komputers',
            'antreanSaji',
            'riwayatSelesai',
            'jumlahDisiapkan',
            'jumlahDiantar',
            'jumlahSelesaiHariIni',
            'omzetKantinHariIni'
        ));
    }

    public function storeMakanan(Request $request)
    {
        $request->validate([
            'no_pc' => 'nullable|integer|exists:komputer,no_pc',
            'qty' => 'required|array',
            'qty.*' => 'nullable|integer|min:0|max:50',
            'status_penyajian' => 'nullable|in:disiapkan,selesai',
        ]);

        $menus = MenuMakanan::all()->keyBy('id_makanan');
        $totalNominal = 0;
        $items = [];
        $ringkasan = [];

        foreach ($request->qty as $idMakanan => $jumlah) {
            $qty = (int) $jumlah;
            if ($qty > 0 && isset($menus[$idMakanan])) {
                $menu = $menus[$idMakanan];
                $subtotal = $menu->harga * $qty;
                $totalNominal += $subtotal;
                $items[] = [
                    'id_makanan' => $menu->id_makanan,
                    'qty' => $qty,
                    'harga_satuan' => $menu->harga,
                ];
                $ringkasan[] = "{$menu->nama_makanan} x{$qty}";
            }
        }

        if ($totalNominal <= 0) {
            return back()->withInput()->with('error', 'Pilih minimal 1 item menu dengan jumlah lebih dari 0.');
        }

        $noPcInput = $request->filled('no_pc') ? (int) $request->no_pc : null;
        $statusAwal = $request->input('status_penyajian', 'disiapkan');

        DB::transaction(function () use ($noPcInput, $totalNominal, $items, $statusAwal) {
            $idSesiTerkait = null;
            $noPcPembayaran = $noPcInput;

            if ($noPcInput !== null) {
                $sesiAktif = TransaksiSesi::where('no_pc', $noPcInput)
                    ->where('status_sesi', 'aktif')
                    ->latest('id_sesi')
                    ->first();

                if ($sesiAktif) {
                    // Tautkan ke id_sesi tanpa menduplikasi no_pc di tabel pembayaran
                    $idSesiTerkait = $sesiAktif->id_sesi;
                    $noPcPembayaran = null;
                }
            }

            $pembayaran = Pembayaran::create([
                'jenis' => 'Makanan',
                'id_sesi' => $idSesiTerkait,
                'no_pc' => $noPcPembayaran,
                'total_bayar' => $totalNominal,
                'waktu_bayar' => now(),
                'status_penyajian' => $statusAwal,
            ]);

            foreach ($items as $item) {
                DetailPesananMakanan::create([
                    'id_pembayaran' => $pembayaran->id_pembayaran,
                    'id_makanan' => $item['id_makanan'],
                    'qty' => $item['qty'],
                    'harga_satuan' => $item['harga_satuan'],
                ]);
            }
        });

        $infoPc = $noPcInput ? 'PC-' . str_pad((string) $noPcInput, 2, '0', STR_PAD_LEFT) : 'Meja Kasir (Umum)';
        $labelStatus = $statusAwal === 'selesai' ? 'dicatat & langsung diserahkan' : 'masuk antrean penyajian';

        return redirect()->route('admin.makanan')->with(
            'success',
            "Pesanan {$infoPc} (" . implode(', ', $ringkasan) . ") {$labelStatus}. Total: Rp " . number_format($totalNominal, 0, ',', '.')
        );
    }

    public function updateStatusMakanan(Request $request, int $id_pembayaran)
    {
        $data = $request->validate([
            'status_penyajian' => 'required|in:disiapkan,diantar,selesai',
        ]);

        $pembayaran = Pembayaran::with(['transaksiSesi', 'komputer'])
            ->where('jenis', 'Makanan')
            ->findOrFail($id_pembayaran);

        $pembayaran->update([
            'status_penyajian' => $data['status_penyajian'],
        ]);

        $tujuan = $pembayaran->nomor_pc_terkait
            ? 'PC-' . str_pad((string) $pembayaran->nomor_pc_terkait, 2, '0', STR_PAD_LEFT)
            : 'Meja Kasir';

        $pesan = match ($data['status_penyajian']) {
            'diantar' => "Pesanan #{$pembayaran->id_pembayaran} sedang diantar ke {$tujuan}.",
            'selesai' => "Pesanan #{$pembayaran->id_pembayaran} untuk {$tujuan} selesai disajikan.",
            default => "Status pesanan #{$pembayaran->id_pembayaran} dikembalikan ke disiapkan.",
        };

        return redirect()->route('admin.makanan')->with('success', $pesan);
    }

    public function laporan(Request $request)
    {
        $this->sesiService->syncStatusPc();

        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        $jenis = $request->input('jenis', 'semua');

        $pembayaranQuery = Pembayaran::with([
            'transaksiSesi.user',
            'transaksiSesi.komputer.ruangan',
            'komputer.ruangan',
            'detailMakanans.menuMakanan',
        ])
            ->whereDate('waktu_bayar', '>=', $startDate)
            ->whereDate('waktu_bayar', '<=', $endDate)
            ->orderByDesc('waktu_bayar')
            ->orderByDesc('id_pembayaran');

        if ($jenis !== 'semua') {
            $pembayaranQuery->where('jenis', $jenis);
        }

        $pembayarans = $pembayaranQuery->get();

        $totalBilling = $pembayarans->where('jenis', 'Billing PC')->sum('total_bayar');
        $totalMakanan = $pembayarans->where('jenis', 'Makanan')->sum('total_bayar');
        $totalPendapatan = $totalBilling + $totalMakanan;

        $riwayatSesi = TransaksiSesi::with(['user', 'komputer.ruangan'])
            ->whereDate('jam_mulai_main', '>=', $startDate)
            ->whereDate('jam_mulai_main', '<=', $endDate)
            ->orderByDesc('id_sesi')
            ->get();

        return view('admin.laporan', compact(
            'pembayarans',
            'riwayatSesi',
            'startDate',
            'endDate',
            'jenis',
            'totalBilling',
            'totalMakanan',
            'totalPendapatan'
        ));
    }
}
