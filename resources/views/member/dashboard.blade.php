@extends('layouts.app')

@section('title', 'Dashboard Member - Internet Cafe')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1">Halo, {{ $user->nama }}!</h3>
        <p class="text-muted mb-0">Pilih komputer yang tersedia untuk melakukan reservasi dengan <strong>Diskon Member 10%</strong>.</p>
    </div>
    <span class="badge bg-success-subtle text-success border border-success px-3 py-2 fs-6">
        <i class="bi bi-patch-check-fill me-1"></i> Benefit Member Aktif: Diskon 10%
    </span>
</div>

@if($sesiAktifSaya->isNotEmpty())
<div class="card card-modern border-start border-4 border-primary mb-4">
    <div class="card-body">
        <h6 class="fw-bold text-primary mb-2"><i class="bi bi-controller me-1"></i> Sesi Bermain Aktif Anda</h6>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>PC</th>
                        <th>Ruangan</th>
                        <th>Mulai</th>
                        <th>Durasi</th>
                        <th>Estimasi Selesai</th>
                        <th>Total Dibayar</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sesiAktifSaya as $sesi)
                    <tr>
                        <td class="fw-bold">PC #{{ $sesi->no_pc }}</td>
                        <td><span class="badge bg-dark">{{ $sesi->komputer->nama_ruangan ?? '-' }}</span></td>
                        <td>{{ $sesi->jam_mulai_main->format('d M Y H:i') }}</td>
                        <td>{{ $sesi->total_jam }} Jam</td>
                        <td class="text-primary fw-semibold">{{ $sesi->jam_selesai->format('H:i') }} WIB</td>
                        <td class="fw-bold text-success">Rp {{ number_format($sesi->total_harga, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        @foreach($ruangans as $ruangan)
        <div class="card card-modern mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-door-open text-primary me-1"></i> Ruangan {{ $ruangan->nama_ruangan }}
                    </h5>
                </div>
                <span class="badge bg-primary fs-6">
                    Rp {{ number_format($ruangan->harga_per_jam, 0, ',', '.') }} / jam
                </span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @forelse($ruangan->komputers as $pc)
                        @php
                            $cardClass = 'pc-kosong';
                            if ($pc->kondisi === 'rusak') $cardClass = 'pc-rusak';
                            elseif ($pc->status === 'digunakan') $cardClass = 'pc-digunakan';
                        @endphp
                        <div class="col-sm-6 col-md-4">
                            <div class="pc-card {{ $cardClass }} p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold fs-5">PC #{{ $pc->no_pc }}</span>
                                        @if($pc->kondisi === 'rusak')
                                            <span class="badge bg-danger">RUSAK</span>
                                        @elseif($pc->status === 'digunakan')
                                            <span class="badge bg-warning text-dark">DIGUNAKAN</span>
                                        @else
                                            <span class="badge bg-success">KOSONG</span>
                                        @endif
                                    </div>
                                    <div class="small text-muted mb-2">
                                        Kondisi: <strong class="{{ $pc->kondisi === 'baik' ? 'text-success' : 'text-danger' }}">{{ ucfirst($pc->kondisi) }}</strong>
                                    </div>
                                    @if($pc->status === 'digunakan' && $pc->sesiAktif)
                                        <div class="small text-warning-emphasis mb-2">
                                            <i class="bi bi-hourglass-split"></i> Selesai ~{{ $pc->sesiAktif->jam_selesai->format('H:i') }}
                                        </div>
                                    @endif
                                </div>

                                @if($pc->isTersedia())
                                    <button type="button" class="btn btn-sm btn-outline-primary w-100 mt-2 fw-semibold"
                                            onclick="pilihPc({{ $pc->no_pc }})">
                                        <i class="bi bi-check2-circle"></i> Pilih PC #{{ $pc->no_pc }}
                                    </button>
                                @else
                                    <button type="button" class="btn btn-sm btn-secondary w-100 mt-2" disabled>
                                        Tidak Tersedia
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="col-12 text-muted small">Belum ada unit PC pada ruangan ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="col-lg-5">
        <div class="card card-modern sticky-top" style="top: 1.5rem;">
            <div class="card-header bg-primary text-white py-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-calendar-plus me-1"></i> Form Booking PC Member</h5>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('member.booking.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="no_pc" class="form-label fw-semibold">Pilih Unit PC Tersedia</label>
                        <select name="no_pc" id="no_pc" class="form-select" required onchange="hitungEstimasi()">
                            <option value="" data-tarif="0">-- Pilih Komputer Kosong --</option>
                            @foreach($komputersTersedia as $pc)
                                <option value="{{ $pc->no_pc }}"
                                        data-tarif="{{ $pc->ruangan->harga_per_jam }}"
                                        {{ old('no_pc') == $pc->no_pc ? 'selected' : '' }}>
                                    PC #{{ $pc->no_pc }} &mdash; {{ $pc->nama_ruangan }} (Rp {{ number_format($pc->ruangan->harga_per_jam, 0, ',', '.') }}/jam)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="jam_mulai_main" class="form-label fw-semibold">Waktu Mulai Main</label>
                        <input type="datetime-local" name="jam_mulai_main" id="jam_mulai_main"
                               class="form-control"
                               value="{{ old('jam_mulai_main', now()->format('Y-m-d\TH:i')) }}" required>
                    </div>

                    <div class="mb-3">
                        <label for="total_jam" class="form-label fw-semibold">Durasi Bermain (Jam)</label>
                        <input type="number" step="0.5" min="0.5" max="24" name="total_jam" id="total_jam"
                               class="form-control" value="{{ old('total_jam', 1) }}" required oninput="hitungEstimasi()">
                        <div class="form-text">Gunakan kelipatan 0.5 jam (contoh: 1, 1.5, 2, 3).</div>
                    </div>

                    <div class="bg-light rounded-3 p-3 mb-4 border">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Harga Normal:</span>
                            <span id="txtHargaNormal">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between small text-success mb-2">
                            <span>Diskon Member (10%):</span>
                            <span id="txtDiskon">- Rp 0</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>Total Bayar:</span>
                            <span class="text-primary" id="txtTotalBayar">Rp 0</span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold py-2"
                            {{ $komputersTersedia->isEmpty() ? 'disabled' : '' }}>
                        <i class="bi bi-credit-card me-1"></i> Konfirmasi & Booking Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function formatRupiah(angka) {
        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
    }

    function hitungEstimasi() {
        const select = document.getElementById('no_pc');
        const option = select.options[select.selectedIndex];
        const tarif = parseFloat(option ? option.getAttribute('data-tarif') : 0) || 0;
        const jam = parseFloat(document.getElementById('total_jam').value) || 0;

        const normal = Math.round(tarif * jam);
        const diskon = Math.round(normal * 0.10);
        const total = normal - diskon;

        document.getElementById('txtHargaNormal').innerText = formatRupiah(normal);
        document.getElementById('txtDiskon').innerText = '- ' + formatRupiah(diskon);
        document.getElementById('txtTotalBayar').innerText = formatRupiah(total);
    }

    function pilihPc(noPc) {
        const select = document.getElementById('no_pc');
        select.value = noPc;
        hitungEstimasi();
        select.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    document.addEventListener('DOMContentLoaded', hitungEstimasi);
</script>
@endpush
