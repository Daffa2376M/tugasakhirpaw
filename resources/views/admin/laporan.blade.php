@extends('layouts.app')

@section('title', 'Laporan Keuangan & Log Sesi - Internet Cafe')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1">Laporan Keuangan & Riwayat Sesi</h3>
        <p class="text-muted mb-0">Rekapitulasi pemasukan Billing PC, Makanan & Minuman, serta log penggunaan PC.</p>
    </div>
    <button type="button" class="btn btn-dark no-print" onclick="window.print()">
        <i class="bi bi-printer-fill me-1"></i> Cetak Laporan
    </button>
</div>

<div class="card card-modern p-3 mb-4 no-print">
    <form action="{{ route('admin.laporan') }}" method="GET" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label for="start_date" class="form-label small fw-semibold">Dari Tanggal</label>
            <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $startDate }}">
        </div>
        <div class="col-md-3">
            <label for="end_date" class="form-label small fw-semibold">Sampai Tanggal</label>
            <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $endDate }}">
        </div>
        <div class="col-md-3">
            <label for="jenis" class="form-label small fw-semibold">Jenis Transaksi</label>
            <select name="jenis" id="jenis" class="form-select">
                <option value="semua" {{ $jenis === 'semua' ? 'selected' : '' }}>Semua Transaksi</option>
                <option value="Billing PC" {{ $jenis === 'Billing PC' ? 'selected' : '' }}>Billing PC</option>
                <option value="Makanan" {{ $jenis === 'Makanan' ? 'selected' : '' }}>Makanan</option>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100 fw-semibold">
                <i class="bi bi-funnel-fill me-1"></i> Tampilkan Laporan
            </button>
        </div>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-modern p-3 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">PENDAPATAN BILLING PC</div>
            <div class="fs-4 fw-bold text-primary">Rp {{ number_format($totalBilling, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-modern p-3 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">PENDAPATAN MAKANAN & MINUMAN</div>
            <div class="fs-4 fw-bold text-warning-emphasis">Rp {{ number_format($totalMakanan, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-modern p-3 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">TOTAL PEMASUKAN PERIODE INI</div>
            <div class="fs-4 fw-bold text-success">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="card card-modern p-4 mb-4">
    <h5 class="fw-bold mb-3">1. Rekapitulasi Transaksi Pembayaran</h5>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>ID Bayar</th>
                    <th>Waktu Bayar</th>
                    <th>Jenis</th>
                    <th>Unit PC</th>
                    <th>Keterangan</th>
                    <th class="text-end">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pembayarans as $p)
                <tr>
                    <td>#{{ $p->id_pembayaran }}</td>
                    <td>{{ $p->waktu_bayar->format('d M Y, H:i') }}</td>
                    <td>
                        <span class="badge {{ $p->jenis === 'Billing PC' ? 'bg-primary' : 'bg-warning text-dark' }}">
                            {{ $p->jenis }}
                        </span>
                    </td>
                    <td>{{ $p->no_pc ? 'PC #' . $p->no_pc : '-' }}</td>
                    <td>
                        @if($p->jenis === 'Billing PC' && $p->transaksiSesi)
                            Sesi #{{ $p->id_sesi }} &mdash; {{ $p->transaksiSesi->nama_pemain }} ({{ $p->transaksiSesi->total_jam }} jam)
                        @else
                            Pesanan Kafe / Makanan
                        @endif
                    </td>
                    <td class="text-end fw-bold">Rp {{ number_format($p->nominal_total, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-3">Tidak ada transaksi pembayaran pada rentang tanggal ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card card-modern p-4">
    <h5 class="fw-bold mb-3">2. Log Riwayat Sesi Bermain</h5>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>ID Sesi</th>
                    <th>Tipe</th>
                    <th>Pelanggan</th>
                    <th>Unit PC</th>
                    <th>Waktu Mulai</th>
                    <th>Durasi</th>
                    <th>Status</th>
                    <th class="text-end">Total Harga</th>
                </tr>
            </thead>
            <tbody>
                @forelse($riwayatSesi as $s)
                <tr>
                    <td>#{{ $s->id_sesi }}</td>
                    <td>{{ ucfirst($s->tipe_pelanggan) }}</td>
                    <td>{{ $s->nama_pemain }}</td>
                    <td>PC #{{ $s->no_pc }} ({{ $s->komputer->nama_ruangan ?? '-' }})</td>
                    <td>{{ $s->jam_mulai_main->format('d M Y, H:i') }}</td>
                    <td>{{ $s->total_jam }} Jam</td>
                    <td>
                        <span class="badge {{ $s->status_sesi === 'aktif' ? 'bg-warning text-dark' : 'bg-secondary' }}">
                            {{ strtoupper($s->status_sesi) }}
                        </span>
                    </td>
                    <td class="text-end fw-bold">Rp {{ number_format($s->total_harga, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-3">Tidak ada log sesi bermain pada rentang tanggal ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
