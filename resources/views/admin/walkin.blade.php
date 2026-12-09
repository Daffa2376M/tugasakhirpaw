@extends('layouts.app')

@section('title', 'Transaksi Pelanggan Walk-In - Internet Cafe')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold mb-1">Transaksi Pelanggan Datang Langsung (Walk-In)</h3>
    <p class="text-muted mb-0">Input sesi bermain untuk pelanggan Member (otomatis diskon 10%) maupun Non-Member.</p>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card card-modern p-4">
            <form action="{{ route('admin.walkin.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-semibold">Kategori Pelanggan</label>
                    <div class="row g-2">
                        <div class="col-6">
                            <input type="radio" class="btn-check" name="tipe_pelanggan" id="tipeMember" value="member"
                                   {{ old('tipe_pelanggan', 'member') === 'member' ? 'checked' : '' }} onchange="toggleTipe()">
                            <label class="btn btn-outline-primary w-100 fw-semibold" for="tipeMember">
                                <i class="bi bi-person-badge me-1"></i> Member (Diskon 10%)
                            </label>
                        </div>
                        <div class="col-6">
                            <input type="radio" class="btn-check" name="tipe_pelanggan" id="tipeNonMember" value="non-member"
                                   {{ old('tipe_pelanggan') === 'non-member' ? 'checked' : '' }} onchange="toggleTipe()">
                            <label class="btn btn-outline-secondary w-100 fw-semibold" for="tipeNonMember">
                                <i class="bi bi-person me-1"></i> Non-Member (Umum)
                            </label>
                        </div>
                    </div>
                </div>

                <div class="mb-3" id="boxMember">
                    <label for="id_user" class="form-label fw-semibold">Pilih Akun Member</label>
                    <select name="id_user" id="id_user" class="form-select">
                        <option value="">-- Pilih Member Terdaftar --</option>
                        @foreach($members as $m)
                            <option value="{{ $m->id_user }}" {{ old('id_user') === $m->id_user ? 'selected' : '' }}>
                                {{ $m->id_user }} &mdash; {{ $m->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3 d-none" id="boxNonMember">
                    <label for="nama_tamu" class="form-label fw-semibold">Nama Pelanggan Non-Member</label>
                    <input type="text" name="nama_tamu" id="nama_tamu" class="form-control"
                           value="{{ old('nama_tamu') }}" placeholder="Masukkan nama tamu">
                </div>

                <div class="mb-3">
                    <label for="no_pc" class="form-label fw-semibold">Pilih Unit PC (Kosong & Kondisi Baik)</label>
                    <select name="no_pc" id="no_pc" class="form-select" required onchange="hitungBiaya()">
                        <option value="" data-tarif="0">-- Pilih Komputer --</option>
                        @foreach($komputersTersedia as $pc)
                            <option value="{{ $pc->no_pc }}"
                                    data-tarif="{{ $pc->ruangan->harga_per_jam }}"
                                    {{ old('no_pc') == $pc->no_pc ? 'selected' : '' }}>
                                PC #{{ $pc->no_pc }} &mdash; {{ $pc->nama_ruangan }} (Rp {{ number_format($pc->ruangan->harga_per_jam, 0, ',', '.') }}/jam)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="jam_mulai_main" class="form-label fw-semibold">Jam Mulai Main</label>
                        <input type="datetime-local" name="jam_mulai_main" id="jam_mulai_main"
                               class="form-control"
                               value="{{ old('jam_mulai_main', now()->format('Y-m-d\TH:i')) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label for="total_jam" class="form-label fw-semibold">Durasi Bermain (Jam)</label>
                        <input type="number" step="0.5" min="0.5" max="24" name="total_jam" id="total_jam"
                               class="form-control" value="{{ old('total_jam', 1) }}" required oninput="hitungBiaya()">
                    </div>
                </div>

                <div class="bg-light rounded-3 p-3 mb-4 border">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">Subtotal Tarif:</span>
                        <span id="txtSubtotal">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between small text-success mb-2">
                        <span>Diskon Member (10%):</span>
                        <span id="txtDiskon">- Rp 0</span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>Total Pembayaran Tunai:</span>
                        <span class="text-primary" id="txtTotal">Rp 0</span>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2"
                        {{ $komputersTersedia->isEmpty() ? 'disabled' : '' }}>
                    <i class="bi bi-check-circle-fill me-1"></i> Proses Pembayaran & Mulai Sesi
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function formatRupiah(val) {
        return 'Rp ' + Math.round(val).toLocaleString('id-ID');
    }

    function toggleTipe() {
        const isMember = document.getElementById('tipeMember').checked;
        document.getElementById('boxMember').classList.toggle('d-none', !isMember);
        document.getElementById('boxNonMember').classList.toggle('d-none', isMember);
        hitungBiaya();
    }

    function hitungBiaya() {
        const select = document.getElementById('no_pc');
        const option = select.options[select.selectedIndex];
        const tarif = parseFloat(option ? option.getAttribute('data-tarif') : 0) || 0;
        const jam = parseFloat(document.getElementById('total_jam').value) || 0;
        const isMember = document.getElementById('tipeMember').checked;

        const subtotal = Math.round(tarif * jam);
        const diskon = isMember ? Math.round(subtotal * 0.10) : 0;
        const total = subtotal - diskon;

        document.getElementById('txtSubtotal').innerText = formatRupiah(subtotal);
        document.getElementById('txtDiskon').innerText = '- ' + formatRupiah(diskon);
        document.getElementById('txtTotal').innerText = formatRupiah(total);
    }

    document.addEventListener('DOMContentLoaded', () => {
        toggleTipe();
        hitungBiaya();
    });
</script>
@endpush
