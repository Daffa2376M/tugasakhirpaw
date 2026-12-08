@extends('layouts.app')

@section('title', 'Pelayanan Kantin — WARNET')
@section('description', 'Meja pelayanan dan antrean penyajian makanan/minuman ke bilik PC serta kasir catat pesanan cepat.')

@section('content')
<section class="diag-stage diag-stage--flip" aria-label="Ringkasan pelayanan kantin">
    <div class="diag-stage__top">
        <h1 class="cutout-word" aria-label="Pelayanan Kantin">
            @foreach(['K','A','N','T','I','N'] as $ch)
                <span class="cut-ch cut-ch--lg" aria-hidden="true">{{ $ch }}</span>
            @endforeach
        </h1>
        <a href="{{ route('admin.dashboard') }}" class="btn btn--dark">Kembali ke Bilik</a>
    </div>

    <div class="diag-stage__pills">
        <div class="cushion-stat cushion-stat--lime">
            <span class="cushion-stat__lbl">Perlu disiapkan</span>
            <strong class="cushion-stat__val">{{ $jumlahDisiapkan }}</strong>
            <span class="cushion-stat__sub">Antrean dapur</span>
        </div>
        <div class="cushion-stat cushion-stat--violet">
            <span class="cushion-stat__lbl">Sedang diantar</span>
            <strong class="cushion-stat__val">{{ $jumlahDiantar }}</strong>
            <span class="cushion-stat__sub">Menuju bilik PC</span>
        </div>
        <div class="cushion-stat">
            <span class="cushion-stat__lbl">Selesai hari ini</span>
            <strong class="cushion-stat__val">{{ $jumlahSelesaiHariIni }}</strong>
            <span class="cushion-stat__sub">Sudah disajikan</span>
        </div>
        <div class="cushion-stat cushion-stat--dark">
            <span class="cushion-stat__lbl">Omzet kantin hari ini</span>
            <strong class="cushion-stat__val">Rp {{ number_format($omzetKantinHariIni, 0, ',', '.') }}</strong>
            <span class="cushion-stat__sub">Total penjualan kantin</span>
        </div>
    </div>
</section>

<div class="serve-layout">
    {{-- KIRI (FOKUS UTAMA): ANTREAN PENYAJIAN & PENGANTARAN KE BILIK --}}
    <section class="pvc-pouch" aria-label="Antrean penyajian kantin ke bilik PC">
        <div class="pvc-pouch__head pvc-pouch__head--violet">
            <h2>Antrean Penyajian ke Bilik</h2>
            <span class="pvc-badge pvc-badge--lime">{{ $antreanSaji->count() }} aktif</span>
        </div>

        <div class="pvc-pouch__pad">
            @if($antreanSaji->isNotEmpty())
                <div class="serve-ticket-list">
                    @foreach($antreanSaji as $order)
                        @php
                            $isDelivering = $order->status_penyajian === 'diantar';
                            $pcNo = $order->nomor_pc_terkait;
                            $destLabel = $pcNo
                                ? 'PC-' . str_pad((string) $pcNo, 2, '0', STR_PAD_LEFT)
                                : 'MEJA KASIR';
                            $ruangLabel = $order->nama_ruangan_terkait ?? 'Umum';
                            $pemainLabel = $order->transaksiSesi?->nama_pemain;
                        @endphp
                        <article class="serve-ticket {{ $isDelivering ? 'serve-ticket--deliver' : 'serve-ticket--prep' }}">
                            <div class="serve-ticket__top">
                                <div>
                                    <div class="serve-ticket__dest">
                                        {{ $destLabel }}
                                        <span style="font-size: 0.9rem; font-family: var(--font-mono); font-weight: 700;">· {{ $ruangLabel }}</span>
                                    </div>
                                    <div class="serve-ticket__meta">
                                        Order #{{ $order->id_pembayaran }} · {{ $order->waktu_bayar->format('H:i') }} WIB{{ $pemainLabel ? ' · ' . $pemainLabel : '' }}
                                    </div>
                                </div>
                                <span class="pvc-badge {{ $isDelivering ? 'pvc-badge--lime' : 'pvc-badge--violet' }}">
                                    {{ $isDelivering ? 'Sedang diantar' : 'Disiapkan' }}
                                </span>
                            </div>

                            <ul class="serve-ticket__items" aria-label="Rincian item pesanan #{{ $order->id_pembayaran }}">
                                @foreach($order->detailMakanans as $det)
                                    <li class="serve-ticket__item-row">
                                        <span>
                                            <span class="serve-ticket__qty">{{ $det->qty }}×</span>
                                            <strong>{{ $det->menuMakanan->nama_makanan ?? $det->id_makanan }}</strong>
                                        </span>
                                        <span class="mono" style="font-size: 0.78rem; color: var(--pvc-muted);">
                                            Rp {{ number_format($det->subtotal, 0, ',', '.') }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="serve-ticket__foot">
                                <span class="mono" style="font-weight: 700; font-size: 0.9rem;">
                                    LUNAS · Rp {{ number_format($order->total_bayar, 0, ',', '.') }}
                                </span>

                                <div class="serve-ticket__actions">
                                    @if(!$isDelivering)
                                        <form action="{{ route('admin.makanan.status', $order->id_pembayaran) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status_penyajian" value="diantar">
                                            <button type="submit" class="btn btn--violet btn--sm">
                                                Antar ke {{ $destLabel }}
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.makanan.status', $order->id_pembayaran) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status_penyajian" value="selesai">
                                            <button type="submit" class="btn btn--sm">Langsung selesai</button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.makanan.status', $order->id_pembayaran) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status_penyajian" value="selesai">
                                            <button type="submit" class="btn btn--lime btn--sm">Selesai disajikan</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div style="padding: 1.5rem 0.5rem; text-align: center;">
                    <div class="mono" style="font-weight: 700; font-size: 0.95rem; margin-bottom: 0.3rem;">Antrean penyajian kosong</div>
                    <div style="font-size: 0.84rem; color: var(--pvc-muted);">
                        Semua pesanan makanan dan minuman sudah disajikan. Catat pesanan masuk dari pelanggan melalui panel Kasir Cepat di samping.
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- KANAN: MEJA KASIR POS CEPAT (CATAT PESANAN PELANGGAN MASUK) --}}
    <section class="pvc-pouch" aria-label="Kasir catat pesanan kantin">
        <div class="pvc-pouch__head pvc-pouch__head--lime">
            <h2>Kasir Cepat · Catat Order</h2>
            <span class="pvc-badge pvc-badge--violet">Meja Operator</span>
        </div>

        <div class="pvc-pouch__pad">
            <form action="{{ route('admin.makanan.store') }}" method="POST" id="posKantinForm">
                @csrf
                <input type="hidden" name="no_pc" id="no_pc" value="{{ old('no_pc', '') }}">

                <div class="field">
                    <span class="field__label">1. Tujuan Pengantaran (Klik Bilik)</span>
                    <div class="pos-pc-grid" role="group" aria-label="Pilih bilik tujuan">
                        <button type="button"
                                class="pos-pc-btn {{ old('no_pc') === null || old('no_pc') === '' ? 'is-selected' : '' }}"
                                data-pc-pick=""
                                onclick="pilihTargetPc('', this)">
                            <span class="pos-pc-btn__id">UMUM</span>
                            <span class="pos-pc-btn__sub">Ambil di kasir</span>
                        </button>

                        @foreach($komputers as $pc)
                            @php
                                $pcCode = 'PC-' . str_pad((string) $pc->no_pc, 2, '0', STR_PAD_LEFT);
                                $isAktif = $pc->status === 'digunakan' && $pc->sesiAktif;
                                $isSelected = (string) old('no_pc') === (string) $pc->no_pc;
                            @endphp
                            <button type="button"
                                    class="pos-pc-btn {{ $isAktif ? 'is-occupied' : '' }} {{ $isSelected ? 'is-selected' : '' }}"
                                    data-pc-pick="{{ $pc->no_pc }}"
                                    onclick="pilihTargetPc('{{ $pc->no_pc }}', this)">
                                <span class="pos-pc-btn__id">{{ $pcCode }} · {{ $isAktif ? 'NYALA' : ucfirst($pc->status) }}</span>
                                <span class="pos-pc-btn__sub">
                                    {{ $isAktif ? $pc->sesiAktif->nama_pemain : $pc->nama_ruangan }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="field">
                    <span class="field__label">2. Pilih Item &amp; Porsi</span>
                    <div class="pos-menu-grid">
                        @foreach($menus as $menu)
                            @php $oldQty = (int) old('qty.' . $menu->id_makanan, 0); @endphp
                            <div class="pos-menu-pad {{ $oldQty > 0 ? 'is-picked' : '' }}" id="pad-{{ $menu->id_makanan }}">
                                <div>
                                    <div class="pos-menu-pad__name">{{ $menu->nama_makanan }}</div>
                                    <div class="pos-menu-pad__price">{{ $menu->id_makanan }} · Rp {{ number_format($menu->harga, 0, ',', '.') }}</div>
                                </div>

                                <div class="pos-stepper">
                                    <button type="button" class="pos-step-btn"
                                            aria-label="Kurangi {{ $menu->nama_makanan }}"
                                            onclick="ubahQty('{{ $menu->id_makanan }}', -1)">−</button>
                                    <input type="number" min="0" max="50"
                                           id="qty-{{ $menu->id_makanan }}"
                                           name="qty[{{ $menu->id_makanan }}]"
                                           value="{{ $oldQty }}"
                                           class="pos-step-input menu-qty"
                                           aria-label="Jumlah {{ $menu->nama_makanan }}"
                                           data-harga="{{ $menu->harga }}"
                                           data-pad-id="pad-{{ $menu->id_makanan }}"
                                           oninput="hitungTotalMakanan()">
                                    <button type="button" class="pos-step-btn"
                                            aria-label="Tambah {{ $menu->nama_makanan }}"
                                            onclick="ubahQty('{{ $menu->id_makanan }}', 1)">+</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="pvc-total">
                    <div class="pvc-total__row">
                        <span>Tujuan antar</span>
                        <strong id="txtTargetTujuan">Meja Kasir (Umum)</strong>
                    </div>
                    <div class="pvc-total__row">
                        <span>Total porsi</span>
                        <strong id="txtTotalPorsi">0 item</strong>
                    </div>
                    <div class="pvc-total__final">
                        <span style="font-size: 0.74rem; color: #cfc7fa;">TAGIHAN KANTIN</span>
                        <span class="pvc-total__fig" id="txtTotalMakanan">Rp 0</span>
                    </div>
                </div>

                <div class="pos-actions-2">
                    <button type="submit" name="status_penyajian" value="disiapkan" class="btn btn--violet btn--block">
                        Catat &amp; Masuk Antrean Saji
                    </button>
                    <button type="submit" name="status_penyajian" value="selesai" class="btn btn--sm btn--block">
                        Catat &amp; Langsung Serahkan di Kasir
                    </button>
                </div>
            </form>
        </div>
    </section>
</div>

{{-- BAWAH: RIWAYAT PESANAN SUDAH DISAJIKAN --}}
<section class="pvc-pouch" aria-label="Riwayat pesanan makanan tersaji">
    <div class="pvc-pouch__head">
        <h2>Riwayat Tersaji</h2>
        <span class="pvc-badge pvc-badge--violet">{{ $riwayatSelesai->count() }} terakhir</span>
    </div>

    <div class="pvc-table-wrap">
        <table class="pvc-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Waktu</th>
                    <th>Tujuan</th>
                    <th>Item Disajikan</th>
                    <th>Status</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($riwayatSelesai as $item)
                <tr>
                    <td class="mono nowrap" data-label="ID" style="color: var(--pvc-muted);">#{{ $item->id_pembayaran }}</td>
                    <td class="mono nowrap" data-label="Waktu" style="font-size: 0.78rem;">{{ $item->waktu_bayar->format('d/m H:i') }}</td>
                    <td class="mono nowrap" data-label="Tujuan" style="font-weight: 700;">
                        {{ $item->nomor_pc_terkait ? 'PC-' . str_pad((string) $item->nomor_pc_terkait, 2, '0', STR_PAD_LEFT) : 'Meja Kasir' }}
                    </td>
                    <td data-label="Item Disajikan">{{ $item->ringkasan_makanan }}</td>
                    <td class="nowrap" data-label="Status">
                        <span class="pvc-badge pvc-badge--white">Tersaji</span>
                    </td>
                    <td class="num nowrap" data-label="Total" style="font-weight: 700;">Rp {{ number_format($item->total_bayar, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="pvc-empty">Belum ada pesanan kantin yang selesai disajikan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script>
    function pilihTargetPc(noPc, btn) {
        document.getElementById('no_pc').value = noPc;
        document.querySelectorAll('[data-pc-pick]').forEach(el => el.classList.remove('is-selected'));
        if (btn) btn.classList.add('is-selected');
        const labelEl = document.getElementById('txtTargetTujuan');
        if (labelEl) {
            labelEl.innerText = noPc
                ? 'PC-' + String(noPc).padStart(2, '0')
                : 'Meja Kasir (Umum)';
        }
    }

    function ubahQty(idMakanan, delta) {
        const input = document.getElementById('qty-' + idMakanan);
        if (!input) return;
        const next = Math.max(0, Math.min(50, (parseInt(input.value) || 0) + delta));
        input.value = next;
        hitungTotalMakanan();
    }

    function hitungTotalMakanan() {
        let total = 0;
        let totalQty = 0;
        document.querySelectorAll('.menu-qty').forEach(input => {
            const harga = parseInt(input.getAttribute('data-harga')) || 0;
            const qty = Math.max(0, parseInt(input.value) || 0);
            if (qty > 0) {
                total += harga * qty;
                totalQty += qty;
            }
            const pad = document.getElementById(input.getAttribute('data-pad-id'));
            if (pad) pad.classList.toggle('is-picked', qty > 0);
        });
        document.getElementById('txtTotalPorsi').innerText = totalQty + ' item';
        document.getElementById('txtTotalMakanan').innerText = 'Rp ' + total.toLocaleString('id-ID');
    }

    document.addEventListener('DOMContentLoaded', () => {
        const currentPc = document.getElementById('no_pc').value;
        const activeBtn = document.querySelector(`[data-pc-pick="${currentPc}"]`);
        pilihTargetPc(currentPc, activeBtn);
        hitungTotalMakanan();
    });
</script>
@endpush
