@extends('layouts.app')

@section('title', 'Dashboard Admin & Monitoring PC - Internet Cafe')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1">Monitoring Unit PC Real-Time</h3>
        <p class="text-muted mb-0">Pantau status okupansi PC, timer sesi aktif, dan kondisi perangkat secara langsung.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.walkin') }}" class="btn btn-primary fw-semibold">
            <i class="bi bi-person-plus-fill me-1"></i> Transaksi Walk-In
        </a>
        <a href="{{ route('admin.makanan') }}" class="btn btn-outline-primary fw-semibold">
            <i class="bi bi-cup-hot-fill me-1"></i> Pesan Makanan
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card card-modern p-3 border-start border-4 border-success">
            <div class="text-muted small fw-semibold">PC KOSONG (SIAP PAKAI)</div>
            <div class="fs-2 fw-bold text-success">{{ $totalKosong }} <span class="fs-6 fw-normal text-muted">Unit</span></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-modern p-3 border-start border-4 border-warning">
            <div class="text-muted small fw-semibold">PC SEDANG DIGUNAKAN</div>
            <div class="fs-2 fw-bold text-warning-emphasis">{{ $totalDigunakan }} <span class="fs-6 fw-normal text-muted">Unit</span></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-modern p-3 border-start border-4 border-danger">
            <div class="text-muted small fw-semibold">PC KONDISI RUSAK</div>
            <div class="fs-2 fw-bold text-danger">{{ $totalRusak }} <span class="fs-6 fw-normal text-muted">Unit</span></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-modern p-3 border-start border-4 border-primary">
            <div class="text-muted small fw-semibold">PEMASUKAN HARI INI</div>
            <div class="fs-3 fw-bold text-primary">Rp {{ number_format($pendapatanHariIni, 0, ',', '.') }}</div>
            <div class="small text-muted">Total Keseluruhan: Rp {{ number_format($totalPendapatanSemua, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="row g-3">
    @foreach($komputers as $pc)
        @php
            $cardClass = 'pc-kosong';
            if ($pc->kondisi === 'rusak') $cardClass = 'pc-rusak';
            elseif ($pc->status === 'digunakan') $cardClass = 'pc-digunakan';
            $sesi = $pc->sesiAktif;
        @endphp
        <div class="col-md-6 col-lg-4">
            <div class="pc-card {{ $cardClass }} p-3 h-100 d-flex flex-column justify-content-between shadow-sm">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h5 class="fw-bold mb-0">PC #{{ $pc->no_pc }}</h5>
                            <span class="badge bg-dark">{{ $pc->nama_ruangan }} &bull; Rp {{ number_format($pc->ruangan->harga_per_jam, 0, ',', '.') }}/jam</span>
                        </div>
                        <div class="text-end">
                            @if($pc->kondisi === 'rusak')
                                <span class="badge bg-danger">RUSAK</span>
                            @elseif($pc->status === 'digunakan')
                                <span class="badge bg-warning text-dark">DIGUNAKAN</span>
                            @else
                                <span class="badge bg-success">KOSONG</span>
                            @endif
                        </div>
                    </div>

                    @if($pc->status === 'digunakan' && $sesi)
                        <div class="bg-white rounded-3 p-2 border my-2 small">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Pemain:</span>
                                <span class="fw-bold">{{ $sesi->nama_pemain }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Tipe:</span>
                                <span class="badge {{ $sesi->tipe_pelanggan === 'member' ? 'bg-info text-dark' : 'bg-secondary' }}">
                                    {{ strtoupper($sesi->tipe_pelanggan) }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Mulai &rarr; Selesai:</span>
                                <span>{{ $sesi->jam_mulai_main->format('H:i') }} &rarr; {{ $sesi->jam_selesai->format('H:i') }} ({{ $sesi->total_jam }}j)</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top">
                                <span class="text-muted">Sisa Waktu:</span>
                                <span class="fw-bold text-danger countdown-timer"
                                      data-end="{{ $sesi->jam_selesai->toIso8601String() }}">
                                    Menghitung...
                                </span>
                            </div>
                        </div>
                    @else
                        <div class="text-muted small my-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Kondisi perangkat: <strong>{{ strtoupper($pc->kondisi) }}</strong>.
                            {{ $pc->kondisi === 'baik' ? 'Siap menerima pelanggan.' : 'Perlu perbaikan teknisi.' }}
                        </div>
                    @endif
                </div>

                <div class="d-flex gap-2 mt-2 pt-2 border-top">
                    @if($pc->status === 'digunakan')
                        <form action="{{ route('admin.pc.selesai', $pc->no_pc) }}" method="POST" class="flex-grow-1"
                              onsubmit="return confirm('Selesaikan sesi bermain pada PC #{{ $pc->no_pc }}?')">
                            @csrf
                            <button type="submit" class="btn btn-warning btn-sm w-100 fw-semibold">
                                <i class="bi bi-stop-circle-fill me-1"></i> Selesai Bermain
                            </button>
                        </form>
                    @else
                        <form action="{{ route('admin.pc.kondisi', $pc->no_pc) }}" method="POST" class="flex-grow-1">
                            @csrf
                            @if($pc->kondisi === 'baik')
                                <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                    <i class="bi bi-wrench"></i> Tandai Rusak
                                </button>
                            @else
                                <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                                    <i class="bi bi-check-circle"></i> Tandai Baik
                                </button>
                            @endif
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection

@push('scripts')
<script>
    function updateCountdowns() {
        const now = new Date().getTime();
        document.querySelectorAll('.countdown-timer').forEach(el => {
            const endTime = new Date(el.getAttribute('data-end')).getTime();
            const diff = endTime - now;

            if (diff <= 0) {
                el.innerText = 'WAKTU HABIS!';
                el.classList.add('text-decoration-underline');
                return;
            }

            const hours = Math.floor(diff / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((diff % (1000 * 60)) / 1000);

            el.innerText = `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
        });
    }

    setInterval(updateCountdowns, 1000);
    document.addEventListener('DOMContentLoaded', updateCountdowns);
</script>
@endpush
