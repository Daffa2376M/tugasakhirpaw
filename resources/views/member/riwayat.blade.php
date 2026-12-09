@extends('layouts.app')

@section('title', 'Riwayat Sesi Saya - Internet Cafe')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Riwayat Sesi Bermain</h3>
        <p class="text-muted mb-0">Daftar seluruh transaksi reservasi dan sesi bermain akun <strong>{{ $user->id_user }}</strong>.</p>
    </div>
    <a href="{{ route('member.dashboard') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i> Booking PC Baru
    </a>
</div>

<div class="card card-modern">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID Sesi</th>
                        <th>Unit PC</th>
                        <th>Ruangan</th>
                        <th>Jam Mulai</th>
                        <th>Durasi</th>
                        <th>Total Biaya</th>
                        <th>Status Sesi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayatSesi as $sesi)
                    <tr>
                        <td class="fw-semibold">#{{ $sesi->id_sesi }}</td>
                        <td class="fw-bold">PC #{{ $sesi->no_pc }}</td>
                        <td><span class="badge bg-dark">{{ $sesi->komputer->nama_ruangan ?? '-' }}</span></td>
                        <td>{{ $sesi->jam_mulai_main->format('d M Y, H:i') }}</td>
                        <td>{{ $sesi->total_jam }} Jam</td>
                        <td class="fw-bold text-success">Rp {{ number_format($sesi->total_harga, 0, ',', '.') }}</td>
                        <td>
                            @if($sesi->status_sesi === 'aktif')
                                <span class="badge bg-warning text-dark">AKTIF BERMAIN</span>
                            @else
                                <span class="badge bg-secondary">SELESAI</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            Belum ada riwayat sesi bermain. Silakan booking PC terlebih dahulu.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
