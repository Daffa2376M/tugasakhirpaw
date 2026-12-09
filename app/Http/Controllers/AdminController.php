<?php

namespace App\Http\Controllers;

use App\Models\Komputer;
use App\Models\MenuMakanan;
use App\Models\Pembayaran;
use App\Models\Ruangan;
use App\Models\TransaksiSesi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function dashboard()
    {
        $komputers = Komputer::with(['ruangan', 'sesiAktif.user'])
            ->orderBy('no_pc', 'asc')
            ->get();

        $totalKosong = $komputers->where('status', 'kosong')->where('kondisi', 'baik')->count();
        $totalDigunakan = $komputers->where('status', 'digunakan')->count();
        $totalRusak = $komputers->where('kondisi', 'rusak')->count();

        $pembayaranHariIni = Pembayaran::with('transaksiSesi')
            ->whereDate('waktu_bayar', Carbon::today())
            ->get();

        $pendapatanHariIni = $pembayaranHariIni->sum(fn ($p) => $p->nominal_total);

        $semuaPembayaran = Pembayaran::with('transaksiSesi')->get();
        $totalPendapatanSemua = $semuaPembayaran->sum(fn ($p) => $p->nominal_total);

        return view('admin.dashboard', compact(
            'komputers',
            'totalKosong',
            'totalDigunakan',
            'totalRusak',
            'pendapatanHariIni',
            'totalPendapatanSemua'
        ));
    }

    public function showWalkIn()
    {
        $members = User::where('role', 'member')->orderBy('nama', 'asc')->get();
        $komputersTersedia = Komputer::with('ruangan')
            ->where('status', 'kosong')
            ->where('kondisi', 'baik')
            ->orderBy('no_pc', 'asc')
            ->get();

        return view('admin.walkin', compact('members', 'komputersTersedia'));
    }

    public function storeWalkIn(Request $request)
    {
        $rules = [
            'tipe_pelanggan' => 'required|in:member,non-member',
            'no_pc' => 'required|integer|exists:komputer,no_pc',
            'jam_mulai_main' => 'required|date',
            'total_jam' => 'required|numeric|min:0.5|max:24',
        ];

        if ($request->tipe_pelanggan === 'member') {
            $rules['id_user'] = 'required|string|exists:user,id_user';
        } else {
            $rules['nama_tamu'] = 'required|string|max:100';
        }

        $request->validate($rules, [
            'id_user.required' => 'Pilih akun Member terlebih dahulu.',
            'nama_tamu.required' => 'Nama pelanggan Non-Member wajib diisi.',
            'no_pc.required' => 'Pilih unit PC yang tersedia.',
            'total_jam.min' => 'Minimal durasi bermain adalah 0.5 jam.',
        ]);

        try {
            $hasil = DB::transaction(function () use ($request) {
                $komputer = Komputer::with('ruangan')
                    ->where('no_pc', $request->no_pc)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($komputer->status !== 'kosong' || $komputer->kondisi !== 'baik') {
                    throw new \RuntimeException("PC #{$komputer->no_pc} sedang tidak tersedia atau rusak.");
                }

                $tarifPerJam = $komputer->ruangan->harga_per_jam;
                $totalJam = (float) $request->total_jam;
                $hargaNormal = (int) round($tarifPerJam * $totalJam);

                $isMember = $request->tipe_pelanggan === 'member';
                $diskon = $isMember ? (int) round($hargaNormal * 0.10) : 0;
                $totalHarga = $hargaNormal - $diskon;

                $sesi = TransaksiSesi::create([
                    'tipe_pelanggan' => $request->tipe_pelanggan,
                    'id_user' => $isMember ? $request->id_user : null,
                    'nama_tamu' => $isMember ? null : trim($request->nama_tamu),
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
                    'total_harga' => $totalHarga,
                    'tipe' => $isMember ? 'Member (Diskon 10%)' : 'Non-Member',
                ];
            });

            return redirect()->route('admin.dashboard')->with(
                'success',
                "Transaksi Walk-In {$hasil['tipe']} pada PC #{$hasil['no_pc']} berhasil! Total bayar: Rp " . number_format($hasil['total_harga'], 0, ',', '.')
            );
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function selesaiBermain(int $no_pc)
    {
        DB::transaction(function () use ($no_pc) {
            $komputer = Komputer::where('no_pc', $no_pc)->lockForUpdate()->firstOrFail();

            TransaksiSesi::where('no_pc', $no_pc)
                ->where('status_sesi', 'aktif')
                ->update(['status_sesi' => 'selesai']);

            $komputer->update(['status' => 'kosong']);
        });

        return redirect()->route('admin.dashboard')
            ->with('success', "Sesi pada PC #{$no_pc} telah diselesaikan. Status PC kembali KOSONG.");
    }

    public function toggleKondisi(int $no_pc)
    {
        $komputer = Komputer::findOrFail($no_pc);

        if ($komputer->status === 'digunakan' && $komputer->kondisi === 'baik') {
            return back()->with('error', "PC #{$no_pc} sedang digunakan. Selesaikan sesi bermain terlebih dahulu sebelum menandai rusak.");
        }

        $kondisiBaru = $komputer->kondisi === 'baik' ? 'rusak' : 'baik';
        $komputer->update(['kondisi' => $kondisiBaru]);

        return back()->with('success', "Kondisi PC #{$no_pc} berhasil diubah menjadi " . strtoupper($kondisiBaru) . ".");
    }

    public function showMakanan()
    {
        $menus = MenuMakanan::orderBy('id_makanan', 'asc')->get();
        $komputers = Komputer::with('ruangan')->orderBy('no_pc', 'asc')->get();
        $riwayatMakanan = Pembayaran::with('komputer')
            ->where('jenis', 'Makanan')
            ->orderByDesc('id_pembayaran')
            ->limit(15)
            ->get();

        return view('admin.makanan', compact('menus', 'komputers', 'riwayatMakanan'));
    }

    public function storeMakanan(Request $request)
    {
        $request->validate([
            'no_pc' => 'nullable|integer|exists:komputer,no_pc',
            'qty' => 'required|array',
            'qty.*' => 'nullable|integer|min:0|max:50',
        ]);

        $menus = MenuMakanan::all()->keyBy('id_makanan');
        $totalNominal = 0;
        $detailItem = [];

        foreach ($request->qty as $idMakanan => $jumlah) {
            $qty = (int) $jumlah;
            if ($qty > 0 && isset($menus[$idMakanan])) {
                $menu = $menus[$idMakanan];
                $subtotal = $menu->harga * $qty;
                $totalNominal += $subtotal;
                $detailItem[] = "{$menu->nama_makanan} x{$qty}";
            }
        }

        if ($totalNominal <= 0) {
            return back()->withInput()->with('error', 'Pilih minimal 1 menu makanan atau minuman dengan jumlah lebih dari 0.');
        }

        Pembayaran::create([
            'jenis' => 'Makanan',
            'id_sesi' => null,
            'no_pc' => $request->no_pc ?: null,
            'nominal_makanan' => $totalNominal,
            'waktu_bayar' => now(),
        ]);

        $infoPc = $request->no_pc ? "untuk PC #{$request->no_pc}" : "(Pembelian Umum)";
        $ringkasan = implode(', ', $detailItem);

        return redirect()->route('admin.makanan')->with(
            'success',
            "Pesanan makanan {$infoPc} ({$ringkasan}) tercatat! Total: Rp " . number_format($totalNominal, 0, ',', '.')
        );
    }

    public function laporan(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        $jenis = $request->input('jenis', 'semua');

        $pembayaranQuery = Pembayaran::with(['transaksiSesi.user', 'komputer.ruangan'])
            ->whereDate('waktu_bayar', '>=', $startDate)
            ->whereDate('waktu_bayar', '<=', $endDate)
            ->orderByDesc('waktu_bayar');

        if ($jenis !== 'semua') {
            $pembayaranQuery->where('jenis', $jenis);
        }

        $pembayarans = $pembayaranQuery->get();

        $totalBilling = $pembayarans->where('jenis', 'Billing PC')
            ->sum(fn ($p) => $p->transaksiSesi->total_harga ?? 0);
        $totalMakanan = $pembayarans->where('jenis', 'Makanan')
            ->sum('nominal_makanan');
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

    public function master()
    {
        $ruangans = Ruangan::withCount('komputers')->get();
        $komputers = Komputer::with('ruangan')->orderBy('no_pc', 'asc')->get();
        $menus = MenuMakanan::orderBy('id_makanan', 'asc')->get();
        $users = User::orderBy('role', 'asc')->orderBy('id_user', 'asc')->get();

        return view('admin.master', compact('ruangans', 'komputers', 'menus', 'users'));
    }

    public function storeRuangan(Request $request)
    {
        $data = $request->validate([
            'nama_ruangan' => 'required|string|max:30|unique:ruangan,nama_ruangan',
            'harga_per_jam' => 'required|integer|min:1000',
        ]);

        Ruangan::create($data);
        return back()->with('success', "Kategori ruangan '{$data['nama_ruangan']}' berhasil ditambahkan.");
    }

    public function updateRuangan(Request $request, string $nama_ruangan)
    {
        $data = $request->validate([
            'harga_per_jam' => 'required|integer|min:1000',
        ]);

        $ruangan = Ruangan::findOrFail($nama_ruangan);
        $ruangan->update($data);

        return back()->with('success', "Tarif ruangan '{$nama_ruangan}' diperbarui menjadi Rp " . number_format($data['harga_per_jam'], 0, ',', '.') . "/jam.");
    }

    public function storeKomputer(Request $request)
    {
        $data = $request->validate([
            'no_pc' => 'required|integer|min:1|unique:komputer,no_pc',
            'nama_ruangan' => 'required|string|exists:ruangan,nama_ruangan',
        ]);

        Komputer::create([
            'no_pc' => $data['no_pc'],
            'nama_ruangan' => $data['nama_ruangan'],
            'status' => 'kosong',
            'kondisi' => 'baik',
        ]);

        return back()->with('success', "Unit PC #{$data['no_pc']} ({$data['nama_ruangan']}) berhasil ditambahkan.");
    }

    public function storeMenu(Request $request)
    {
        $data = $request->validate([
            'id_makanan' => 'required|string|max:10|unique:menu_makanan,id_makanan',
            'nama_makanan' => 'required|string|max:50',
            'harga' => 'required|integer|min:500',
        ]);

        MenuMakanan::create([
            'id_makanan' => strtoupper(trim($data['id_makanan'])),
            'nama_makanan' => trim($data['nama_makanan']),
            'harga' => $data['harga'],
        ]);

        return back()->with('success', "Menu '{$data['nama_makanan']}' berhasil ditambahkan.");
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'id_user' => 'required|string|max:20|alpha_dash|unique:user,id_user',
            'nama' => 'required|string|max:100',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,member',
        ]);

        User::create([
            'id_user' => strtoupper(trim($data['id_user'])),
            'nama' => trim($data['nama']),
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
        ]);

        return back()->with('success', "Akun {$data['role']} '{$data['nama']}' ({$data['id_user']}) berhasil dibuat.");
    }

    public function destroyUser(string $id_user)
    {
        $user = User::findOrFail($id_user);

        if ($user->id_user === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.');
        }

        if ($user->role === 'admin') {
            return back()->with('error', 'Akun dengan role Admin tidak dapat dihapus.');
        }

        $masihAktif = TransaksiSesi::where('id_user', $id_user)
            ->where('status_sesi', 'aktif')
            ->exists();

        if ($masihAktif) {
            return back()->with('error', "Akun member '{$user->nama}' ({$id_user}) sedang bermain (sesi aktif). Selesaikan sesi terlebih dahulu.");
        }

        $nama = $user->nama;
        $user->delete();

        return back()->with('success', "Akun member '{$nama}' ({$id_user}) berhasil dihapus.");
    }
}