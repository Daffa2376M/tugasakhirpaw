@extends('layouts.app')

@section('title', 'Rekap Keuangan — WARNET')
@section('description', 'Rekapitulasi pemasukan billing PC, pesanan kantin, dan log riwayat sesi bermain.')

@section('content')
@php
    $pctBilling = $totalPendapatan > 0 ? round(($totalBilling / $totalPendapatan) * 100, 1) : 0;
    $pctMakanan = $totalPendapatan > 0 ? round(100 - $pctBilling, 1) : 0;
@endphp

<section class="diag-stage" aria-label="Ringkasan rekap keuangan">
    <div class="diag-stage__top">
        <h1 class="cutout-word" aria-label="Rekap Kas">
            @foreach(['R','E','K','A','P'] as $ch)
                <span class="cut-ch cut-ch--lg" aria-hidden="true">{{ $ch }}</span>
            @endforeach
        </h1>

        <button type="button" class="btn btn--lime no-print" onclick="window.print()">Cetak Laporan</button>
    </div>

    <div class="diag-stage__pills">
        <div class="cushion-stat cushion-stat--violet">
            <span class="cushion-stat__lbl">Pendapatan billing</span>
            <strong class="cushion-stat__val">Rp {{ number_format($totalBilling, 0, ',', '.') }}</strong>
            <span class="cushion-stat__sub">{{ $pctBilling }}% dari periode</span>
        </div>
        <div class="cushion-stat cushion-stat--lime">
            <span class="cushion-stat__lbl">Pendapatan kantin</span>
            <strong class="cushion-stat__val">Rp {{ number_format($totalMakanan, 0, ',', '.') }}</strong>
            <span class="cushion-stat__sub">{{ $pctMakanan }}% dari periode</span>
        </div>
        <div class="cushion-stat">
            <span class="cushion-stat__lbl">Total periode ({{ $startDate }} – {{ $endDate }})</span>
            <strong class="cushion-stat__val">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</strong>
            <span class="cushion-stat__sub">{{ $pembayarans->count() }} transaksi tercatat</span>
        </div>
    </div>
</section>

<section class="pvc-pouch no-print" aria-label="Filter laporan">
    <div class="pvc-pouch__pad">
        <form action="{{ route('admin.laporan') }}" method="GET" class="filter-row">
            <div>
                <label for="start_date" class="field__label">Dari Tanggal</label>
                <input type="date" name="start_date" id="start_date" class="field__control mono" value="{{ $startDate }}">
            </div>
            <div>
                <label for="end_date" class="field__label">Sampai Tanggal</label>
                <input type="date" name="end_date" id="end_date" class="field__control mono" value="{{ $endDate }}">
            </div>
            <div>
                <label for="jenis" class="field__label">Jenis Transaksi</label>
                <select name="jenis" id="jenis" class="field__control">
                    <option value="semua" {{ $jenis === 'semua' ? 'selected' : '' }}>Semua transaksi</option>
                    <option value="Billing PC" {{ $jenis === 'Billing PC' ? 'selected' : '' }}>Billing PC</option>
                    <option value="Makanan" {{ $jenis === 'Makanan' ? 'selected' : '' }}>Makanan</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn--violet btn--block">Tampilkan</button>
            </div>
        </form>
    </div>
</section>

@if($totalPendapatan > 0)
<section class="pvc-pouch" aria-label="Proporsi pemasukan">
    <div class="pvc-pouch__pad" style="display: flex; flex-direction: column; gap: 0.7rem;">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem; font-family: var(--font-mono); font-size: 0.74rem; font-weight: 700;">
            <span>BILLING PC: {{ $pctBilling }}% (Rp {{ number_format($totalBilling, 0, ',', '.') }})</span>
            <span>KANTIN: {{ $pctMakanan }}% (Rp {{ number_format($totalMakanan, 0, ',', '.') }})</span>
        </div>
        <div class="pvc-mix-tube" role="img" aria-label="Proporsi Billing PC {{ $pctBilling }}% dan Kantin {{ $pctMakanan }}%">
            @if($pctBilling > 0)
                <div class="pvc-mix-seg--billing" style="width: {{ $pctBilling }}%;"></div>
            @endif
            @if($pctMakanan > 0)
                <div class="pvc-mix-seg--food" style="width: {{ $pctMakanan }}%;"></div>
            @endif
        </div>
    </div>
</section>
@endif

<section class="pvc-pouch" aria-label="Rekapitulasi transaksi pembayaran">
    <div class="pvc-pouch__head pvc-pouch__head--violet">
        <h2>01 · Transaksi Pembayaran</h2>
        <span class="pvc-badge pvc-badge--lime">{{ $pembayarans->count() }} baris</span>
    </div>
    <div class="pvc-table-wrap">
        <table class="pvc-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Waktu</th>
                    <th>Jenis</th>
                    <th>PC</th>
                    <th>Keterangan</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pembayarans as $p)
                <tr>
                    <td class="mono nowrap" data-label="ID" style="color: var(--pvc-muted);">#{{ $p->id_pembayaran }}</td>
                    <td class="mono nowrap" data-label="Waktu" style="font-size: 0.78rem;">{{ $p->waktu_bayar->translatedFormat('d M Y, H:i') }}</td>
                    <td class="nowrap" data-label="Jenis">
                        @if($p->jenis === 'Billing PC')
                            <span class="pvc-badge pvc-badge--violet">Billing PC</span>
                        @else
                            <span class="pvc-badge pvc-badge--lime">Makanan</span>
                        @endif
                    </td>
                    <td class="mono nowrap" data-label="PC" style="font-weight: 700;">
                        {{ $p->nomor_pc_terkait ? 'PC-' . str_pad((string) $p->nomor_pc_terkait, 2, '0', STR_PAD_LEFT) : 'Umum' }}
                    </td>
                    <td data-label="Keterangan">
                        @if($p->jenis === 'Billing PC' && $p->transaksiSesi)
                            Sesi #{{ $p->id_sesi }} ({{ ucfirst($p->transaksiSesi->jenis_pemesanan) }}),
                            {{ $p->transaksiSesi->nama_pemain }} ({{ rtrim(rtrim(number_format($p->transaksiSesi->total_jam, 2, ',', '.'), '0'), ',') }} jam{{ $p->transaksiSesi->diskon_persen > 0 ? ', diskon ' . $p->transaksiSesi->diskon_persen . '%' : '' }})
                        @else
                            {{ $p->ringkasan_makanan }}
                        @endif
                    </td>
                    <td class="num nowrap" data-label="Total" style="font-weight: 700;">Rp {{ number_format($p->total_bayar, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="pvc-empty">Tidak ada transaksi pembayaran pada periode ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="pvc-pouch" aria-label="Log riwayat sesi bermain">
    <div class="pvc-pouch__head pvc-pouch__head--lime">
        <h2>02 · Log Riwayat Sesi</h2>
        <span class="pvc-badge pvc-badge--violet">{{ $riwayatSesi->count() }} sesi</span>
    </div>
    <div class="pvc-table-wrap">
        <table class="pvc-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Sumber</th>
                    <th>Tipe</th>
                    <th>Pelanggan</th>
                    <th>PC</th>
                    <th>Waktu Mulai</th>
                    <th>Durasi</th>
                    <th>Status</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($riwayatSesi as $s)
                <tr>
                    <td class="mono nowrap" data-label="ID" style="color: var(--pvc-muted);">#{{ $s->id_sesi }}</td>
                    <td class="nowrap" data-label="Sumber">{{ ucfirst($s->jenis_pemesanan) }}</td>
                    <td class="nowrap" data-label="Tipe">{{ $s->tipe_pelanggan === 'member' ? 'Member' : 'Non-member' }}</td>
                    <td data-label="Pelanggan">{{ $s->nama_pemain }}</td>
                    <td class="mono nowrap" data-label="PC" style="font-weight: 700;">PC-{{ str_pad((string) $s->no_pc, 2, '0', STR_PAD_LEFT) }}</td>
                    <td class="mono nowrap" data-label="Waktu Mulai" style="font-size: 0.78rem;">{{ $s->jam_mulai_main->translatedFormat('d M Y, H:i') }}</td>
                    <td class="mono nowrap" data-label="Durasi">{{ rtrim(rtrim(number_format($s->total_jam, 2, ',', '.'), '0'), ',') }} jam</td>
                    <td class="nowrap" data-label="Status">
                        @if($s->status_sesi === 'aktif')
                            <span class="pvc-badge pvc-badge--lime">Aktif</span>
                        @elseif($s->status_sesi === 'booking')
                            <span class="pvc-badge pvc-badge--violet">Booking</span>
                        @else
                            <span class="pvc-badge pvc-badge--white">{{ ucfirst($s->status_sesi) }}</span>
                        @endif
                    </td>
                    <td class="num nowrap" data-label="Total" style="font-weight: 700;">Rp {{ number_format($s->total_harga, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="pvc-empty">Tidak ada log sesi bermain pada periode ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
