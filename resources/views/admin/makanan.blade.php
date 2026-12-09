@extends('layouts.app')

@section('title', 'Pesan Makanan & Minuman - Internet Cafe')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold mb-1">Pemesanan Makanan & Minuman</h3>
    <p class="text-muted mb-0">Catat pesanan kafe berdasarkan nomor PC pelanggan ke tabel pembayaran.</p>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card card-modern p-4">
            <form action="{{ route('admin.makanan.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="no_pc" class="form-label fw-semibold">Nomor PC Pemesan</label>
                    <select name="no_pc" id="no_pc" class="form-select">
                        <option value="">-- Umum / Tanpa Nomor PC --</option>
                        @foreach($komputers as $pc)
                            <option value="{{ $pc->no_pc }}" {{ old('no_pc') == $pc->no_pc ? 'selected' : '' }}>
                                PC #{{ $pc->no_pc }} ({{ $pc->nama_ruangan }} &mdash; {{ strtoupper($pc->status) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Pilih Menu & Jumlah Porsi</label>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Menu</th>
                                    <th>Harga Satuan</th>
                                    <th style="width: 110px;">Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($menus as $menu)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $menu->nama_makanan }}</div>
                                        <span class="text-muted small">{{ $menu->id_makanan }}</span>
                                    </td>
                                    <td>Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                                    <td>
                                        <input type="number" min="0" max="50"
                                               name="qty[{{ $menu->id_makanan }}]"
                                               value="{{ old('qty.' . $menu->id_makanan, 0) }}"
                                               class="form-control form-control-sm text-center menu-qty"
                                               data-harga="{{ $menu->harga }}"
                                               oninput="hitungTotalMakanan()">
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-light rounded-3 p-3 mb-4 border d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Total Pembayaran Makanan:</span>
                    <span class="fs-4 fw-bold text-primary" id="txtTotalMakanan">Rp 0</span>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                    <i class="bi bi-cart-check-fill me-1"></i> Simpan Pembayaran Makanan
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-modern p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-receipt me-1"></i> Riwayat Transaksi Makanan Terbaru</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Waktu</th>
                            <th>PC</th>
                            <th>Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riwayatMakanan as $item)
                        <tr>
                            <td>#{{ $item->id_pembayaran }}</td>
                            <td>{{ $item->waktu_bayar->format('d/m/Y H:i') }}</td>
                            <td>{{ $item->no_pc ? 'PC #' . $item->no_pc : 'Umum' }}</td>
                            <td class="fw-bold text-success">Rp {{ number_format($item->nominal_makanan, 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-3">Belum ada transaksi makanan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function hitungTotalMakanan() {
        let total = 0;
        document.querySelectorAll('.menu-qty').forEach(input => {
            const harga = parseInt(input.getAttribute('data-harga')) || 0;
            const qty = parseInt(input.value) || 0;
            if (qty > 0) total += harga * qty;
        });
        document.getElementById('txtTotalMakanan').innerText = 'Rp ' + total.toLocaleString('id-ID');
    }

    document.addEventListener('DOMContentLoaded', hitungTotalMakanan);
</script>
@endpush
