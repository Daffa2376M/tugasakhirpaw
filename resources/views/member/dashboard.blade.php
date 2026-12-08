@extends('layouts.app')

@section('title', 'Booking Member — WARNET')
@section('description', 'Portal member untuk menyortir dan memilih bilik PC, booking dengan diskon 10%, dan melapor kendala.')

@section('content')
@php
    $sortedRuangans = $ruangans->sortByDesc(fn ($r) => stripos($r->nama_ruangan, 'vip') === 0)->values();
    $allPcs = $sortedRuangans->flatMap(function ($r) {
        return $r->komputers->map(function ($pc) use ($r) {
            $pc->setRelation('ruangan', $r);
            return $pc;
        });
    })->sortBy('no_pc')->values();
@endphp

<section class="diag-stage" aria-label="Ringkasan portal member">
    <div class="diag-stage__top">
        <h1 class="cutout-word" aria-label="Booking Member">
            @foreach(['B','O','O','K','I','N','G'] as $ch)
                <span class="cut-ch cut-ch--lg" aria-hidden="true">{{ $ch }}</span>
            @endforeach
        </h1>
        <span class="tariff-pillow tariff-pillow--dark">DISKON MEMBER -10% AKTIF</span>
    </div>

    <div class="diag-stage__pills">
        <div class="cushion-stat">
            <span class="cushion-stat__lbl">Akun member</span>
            <strong class="cushion-stat__val">{{ $user->id_user }}</strong>
            <span class="cushion-stat__sub">{{ $user->nama }}</span>
        </div>
        <div class="cushion-stat cushion-stat--lime">
            <span class="cushion-stat__lbl">PC kosong siap</span>
            <strong class="cushion-stat__val">{{ $komputersBaik->where('status', 'kosong')->count() }} / {{ $komputersBaik->count() }}</strong>
            <span class="cushion-stat__sub">Kondisi baik</span>
        </div>
        <div class="cushion-stat cushion-stat--violet">
            <span class="cushion-stat__lbl">Jadwal saya</span>
            <strong class="cushion-stat__val">{{ $sesiDanBookingSaya->count() }}</strong>
            <span class="cushion-stat__sub">Aktif &amp; booking</span>
        </div>
    </div>
</section>

@if($sesiDanBookingSaya->isNotEmpty())
<section class="pvc-pouch" aria-label="Sesi aktif dan booking anda">
    <div class="pvc-pouch__head pvc-pouch__head--lime">
        <h2>Sesi Aktif &amp; Booking Anda</h2>
        <span class="pvc-badge pvc-badge--violet">{{ $sesiDanBookingSaya->count() }} jadwal</span>
    </div>
    <div class="pvc-pouch__pad" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem;">
        @foreach($sesiDanBookingSaya as $sesi)
            @php $isAktif = $sesi->status_sesi === 'aktif'; @endphp
            <div class="cushion-stat {{ $isAktif ? 'cushion-stat--lime' : 'cushion-stat--violet' }}" style="flex-direction: row; justify-content: space-between; align-items: center;">
                <div>
                    <span class="pvc-badge {{ $isAktif ? 'pvc-badge--violet' : 'pvc-badge--lime' }}" style="margin-bottom: 0.35rem;">
                        {{ $isAktif ? 'Aktif' : 'Booking' }} · {{ $sesi->komputer->nama_ruangan ?? '-' }}
                    </span>
                    <div class="cushion-stat__val">PC-{{ str_pad((string) $sesi->no_pc, 2, '0', STR_PAD_LEFT) }}</div>
                    <div class="cushion-stat__sub">{{ $sesi->jam_mulai_main->format('d/m H:i') }} · {{ rtrim(rtrim(number_format($sesi->total_jam, 2, ',', '.'), '0'), ',') }} jam</div>
                </div>
                <div style="text-align: right;">
                    <div class="cushion-stat__lbl">Selesai</div>
                    <div class="cushion-stat__val">{{ $sesi->jam_selesai->format('H:i') }}</div>
                    <div class="cushion-stat__sub nowrap" style="font-weight: 700;">Rp {{ number_format($sesi->total_harga, 0, ',', '.') }}</div>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- INTERACTIVE MEMBER BOOTH SORTER (VERB: SORT) --}}
<div class="sort-bar" aria-label="Urutkan dan saring bilik PC">
    <div class="sort-group">
        <span class="sort-label">Urutkan</span>
        <button type="button" class="sort-pill is-active" data-msort="number" onclick="sortMemberBooths('number', this)">PC 01–05</button>
        <button type="button" class="sort-pill" data-msort="ready" onclick="sortMemberBooths('ready', this)">Siap dulu</button>
        <button type="button" class="sort-pill" data-msort="cheap" onclick="sortMemberBooths('cheap', this)">Termurah dulu</button>
    </div>

    <div class="sort-group">
        <span class="sort-label">Saring</span>
        <button type="button" class="sort-pill is-active" data-mfilter="all" onclick="filterMemberBooths('all', this)">Semua</button>
        <button type="button" class="sort-pill" data-mfilter="ready" onclick="filterMemberBooths('ready', this)">Kosong</button>
        <button type="button" class="sort-pill" data-mfilter="vip" onclick="filterMemberBooths('vip', this)">VIP</button>
        <button type="button" class="sort-pill" data-mfilter="reg" onclick="filterMemberBooths('reg', this)">Non-VIP</button>
    </div>
</div>

{{-- 5 INFLATABLE MEMBER BOOTH POUCHES --}}
<section class="pouch-grid" id="memberBoothGrid" aria-label="Pilih unit PC">
    @foreach($allPcs as $pc)
        @php
            $pcCode = str_pad((string) $pc->no_pc, 2, '0', STR_PAD_LEFT);
            $d0 = substr($pcCode, 0, 1);
            $d1 = substr($pcCode, 1, 1);
            $isBroken = $pc->kondisi === 'rusak';
            $isUsed = !$isBroken && $pc->status === 'digunakan';
            $isVip = stripos($pc->nama_ruangan, 'vip') === 0;
            $readyRank = (!$isBroken && !$isUsed) ? 1 : ($isUsed ? 2 : 3);
            $nextBk = $pc->bookingMendatang->first();
        @endphp
        <article class="booth-pouch {{ $isUsed ? 'booth-pouch--inflated' : ($isBroken ? 'booth-pouch--broken' : 'booth-pouch--idle') }}"
                 id="pouch-tile-{{ $pc->no_pc }}"
                 data-pc="{{ $pc->no_pc }}"
                 data-ready="{{ $readyRank }}"
                 data-price="{{ $pc->ruangan->harga_per_jam }}"
                 data-zone="{{ $isVip ? 'vip' : 'reg' }}"
                 data-state="{{ (!$isBroken && !$isUsed) ? 'ready' : ($isUsed ? 'used' : 'broken') }}">
            <div class="pouch-top">
                <div class="cut-num {{ $isBroken ? 'cut-num--broken' : '' }}" aria-label="PC-{{ $pcCode }}">
                    <span aria-hidden="true">{{ $d0 }}</span>
                    <span aria-hidden="true">{{ $d1 }}</span>
                </div>
                <span class="zone-pill {{ $isVip ? 'zone-pill--vip' : 'zone-pill--reg' }}">
                    {{ $isVip ? 'VIP 9K' : 'REG 4,5K' }}
                </span>
            </div>

            <div class="pouch-body">
                @if($isBroken)
                    <div class="pouch-clock--broken">MENUNGGU PERBAIKAN</div>
                    <div class="pouch-meta">Kondisi rusak. Belum dapat dipesan.</div>
                @elseif($isUsed && $pc->sesiAktif)
                    <div class="pouch-clock">s.d. {{ $pc->sesiAktif->jam_selesai->format('H:i') }}</div>
                    <div class="pouch-meta">Sedang digunakan. Bisa booking jam setelahnya.</div>
                @else
                    <div class="pouch-clock--idle">TERSEDIA SEKARANG</div>
                    <div class="pouch-meta">Kondisi perangkat baik · diskon 10%.</div>
                @endif

                @if(!$isBroken && $nextBk)
                    <div class="pouch-booking-tag">
                        BOOK {{ $nextBk->jam_mulai_main->format('d/m H:i') }}–{{ $nextBk->jam_selesai->format('H:i') }}
                    </div>
                @endif
            </div>

            <div>
                @if(!$isBroken)
                    <button type="button"
                            class="btn {{ $isUsed ? 'btn--violet' : 'btn--violet' }} btn--sm btn--block"
                            onclick="pilihPc('{{ $pc->nama_ruangan }}', {{ $pc->no_pc }})">
                        {{ $isUsed ? 'Booking jadwal' : 'Pilih PC-' . $pcCode }}
                    </button>
                @else
                    <button type="button" class="btn btn--sm btn--block" disabled>Tidak tersedia</button>
                @endif
            </div>
        </article>
    @endforeach
</section>

<div class="pvc-grid-2">
    {{-- FORM BOOKING MEMBER --}}
    <section class="pvc-pouch" aria-label="Formulir booking member">
        <div class="pvc-pouch__head pvc-pouch__head--violet">
            <h2>Booking PC Member</h2>
            <span class="pvc-badge pvc-badge--lime">Diskon 10%</span>
        </div>

        <div class="pvc-pouch__pad">
            <form action="{{ route('member.booking.store') }}" method="POST">
                @csrf
                <div class="row-2">
                    <div class="field">
                        <label for="id_member" class="field__label">ID Member</label>
                        <input type="text" name="id_member" id="id_member" class="field__control mono"
                               value="{{ old('id_member', $user->id_user) }}" readonly aria-required="true" required>
                    </div>
                    <div class="field">
                        <label for="nama_member" class="field__label">Nama Member</label>
                        <input type="text" name="nama_member" id="nama_member" class="field__control"
                               value="{{ old('nama_member', $user->nama) }}" readonly aria-required="true" required>
                    </div>
                </div>

                <div class="row-2">
                    <div class="field">
                        <label for="nama_ruangan" class="field__label">Kategori Ruangan</label>
                        <select name="nama_ruangan" id="nama_ruangan" class="field__control" aria-required="true" required onchange="filterPcByRuangan()">
                            <option value="" data-tarif="0">Pilih ruangan</option>
                            @foreach($sortedRuangans as $ruangan)
                                <option value="{{ $ruangan->nama_ruangan }}"
                                        data-tarif="{{ $ruangan->harga_per_jam }}"
                                        {{ old('nama_ruangan') === $ruangan->nama_ruangan ? 'selected' : '' }}>
                                    {{ $ruangan->nama_ruangan }} (Rp {{ number_format($ruangan->harga_per_jam, 0, ',', '.') }}/jam)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="no_pc" class="field__label">Unit PC (Baik)</label>
                        <select name="no_pc" id="no_pc" class="field__control" aria-required="true" required onchange="hitungEstimasi(); highlightPouch();">
                            <option value="" data-ruangan="" data-tarif="0">Pilih unit PC</option>
                            @foreach($komputersBaik as $pc)
                                <option value="{{ $pc->no_pc }}"
                                        data-ruangan="{{ $pc->nama_ruangan }}"
                                        data-tarif="{{ $pc->ruangan->harga_per_jam }}"
                                        {{ old('no_pc') == $pc->no_pc ? 'selected' : '' }}>
                                    PC-{{ str_pad((string) $pc->no_pc, 2, '0', STR_PAD_LEFT) }}, {{ $pc->nama_ruangan }} ({{ $pc->status === 'kosong' ? 'Kosong' : 'Dipakai' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row-dt">
                    <div class="field">
                        <label for="jam_mulai_main" class="field__label">Waktu Mulai</label>
                        <input type="datetime-local" name="jam_mulai_main" id="jam_mulai_main"
                               class="field__control mono"
                               value="{{ old('jam_mulai_main', now()->format('Y-m-d\TH:i')) }}" aria-required="true" required>
                    </div>
                    <div class="field">
                        <label for="total_jam" class="field__label">Durasi (Jam)</label>
                        <input type="number" step="0.5" min="0.5" max="24" name="total_jam" id="total_jam"
                               class="field__control mono" value="{{ old('total_jam', 1) }}" aria-required="true" required oninput="hitungEstimasi()">
                    </div>
                </div>

                <div class="pvc-total">
                    <div class="pvc-total__row">
                        <span>Harga normal</span>
                        <strong id="txtHargaNormal">Rp 0</strong>
                    </div>
                    <div class="pvc-total__row">
                        <span>Diskon member (10%)</span>
                        <strong id="txtDiskon">- Rp 0</strong>
                    </div>
                    <div class="pvc-total__final">
                        <span style="font-size: 0.72rem; color: #cfc7fa;">TOTAL BAYAR</span>
                        <span class="pvc-total__fig" id="txtTotalBayar">Rp 0</span>
                    </div>
                </div>

                <button type="submit" class="btn btn--violet btn--block" {{ $komputersBaik->isEmpty() ? 'disabled' : '' }}>
                    Konfirmasi Booking
                </button>
            </form>
        </div>
    </section>

    {{-- LAPORKAN KENDALA + STATUS --}}
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <section class="pvc-pouch" aria-label="Laporkan kendala PC">
            <div class="pvc-pouch__head pvc-pouch__head--lime">
                <h2>Laporkan Kendala PC</h2>
                <span class="pvc-badge pvc-badge--dark">Langsung ke Kasir</span>
            </div>

            <div class="pvc-pouch__pad">
                <form action="{{ route('member.kendala.store') }}" method="POST">
                    @csrf
                    <div class="row-2">
                        <div class="field">
                            <label for="kendala_no_pc" class="field__label">Unit PC Bermasalah</label>
                            <select name="no_pc" id="kendala_no_pc" class="field__control" aria-required="true" required>
                                <option value="">Pilih PC</option>
                                @foreach($allPcs as $pc)
                                    <option value="{{ $pc->no_pc }}" {{ old('no_pc') == $pc->no_pc ? 'selected' : '' }}>
                                        PC-{{ str_pad((string) $pc->no_pc, 2, '0', STR_PAD_LEFT) }} ({{ $pc->nama_ruangan }}, {{ ucfirst($pc->kondisi) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="kategori" class="field__label">Kategori Kendala</label>
                            <select name="kategori" id="kategori" class="field__control" aria-required="true" required>
                                <option value="hardware" {{ old('kategori') === 'hardware' ? 'selected' : '' }}>Hardware (mouse, keyboard, monitor)</option>
                                <option value="software" {{ old('kategori') === 'software' ? 'selected' : '' }}>Software (game, aplikasi, jaringan)</option>
                            </select>
                        </div>
                    </div>

                    <div class="field">
                        <label for="deskripsi" class="field__label">Deskripsi Kendala</label>
                        <textarea name="deskripsi" id="deskripsi" rows="2" class="field__control"
                                  placeholder="Jelaskan kendala pada unit PC terkait" aria-required="true" required>{{ old('deskripsi') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn--dark btn--block">Kirim Laporan Kendala</button>
                </form>
            </div>
        </section>

        @if($kendalaSaya->isNotEmpty())
        <section class="pvc-pouch" aria-label="Status laporan kendala anda">
            <div class="pvc-pouch__head">
                <h3>Status Laporan Anda</h3>
                <span class="pvc-badge pvc-badge--violet">{{ $kendalaSaya->count() }}</span>
            </div>
            <div class="pvc-table-wrap">
                <table class="pvc-table">
                    <thead>
                        <tr>
                            <th>PC</th>
                            <th>Keluhan</th>
                            <th>Status</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($kendalaSaya as $kl)
                        <tr>
                            <td class="mono nowrap" data-label="PC" style="font-weight: 700;">PC-{{ str_pad((string) $kl->no_pc, 2, '0', STR_PAD_LEFT) }}</td>
                            <td data-label="Keluhan">{{ $kl->deskripsi }}</td>
                            <td class="nowrap" data-label="Status">
                                @if($kl->status === 'selesai')
                                    <span class="pvc-badge pvc-badge--white">Selesai</span>
                                @elseif($kl->status === 'diproses')
                                    <span class="pvc-badge pvc-badge--violet">Diproses</span>
                                @else
                                    <span class="pvc-badge pvc-badge--dark">Menunggu</span>
                                @endif
                            </td>
                            <td data-label="Catatan" style="color: var(--pvc-muted);">{{ $kl->catatan_admin ?: 'Belum ada catatan' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    function sortMemberBooths(mode, btn) {
        document.querySelectorAll('[data-msort]').forEach(b => b.classList.remove('is-active'));
        if (btn) btn.classList.add('is-active');
        const grid = document.getElementById('memberBoothGrid');
        const cards = Array.from(grid.children);
        cards.sort((a, b) => {
            if (mode === 'ready') {
                const d = Number(a.dataset.ready) - Number(b.dataset.ready);
                return d !== 0 ? d : Number(a.dataset.pc) - Number(b.dataset.pc);
            }
            if (mode === 'cheap') {
                const d = Number(a.dataset.price) - Number(b.dataset.price);
                return d !== 0 ? d : Number(a.dataset.pc) - Number(b.dataset.pc);
            }
            return Number(a.dataset.pc) - Number(b.dataset.pc);
        });
        cards.forEach(c => grid.appendChild(c));
    }

    function filterMemberBooths(filter, btn) {
        document.querySelectorAll('[data-mfilter]').forEach(b => b.classList.remove('is-active'));
        if (btn) btn.classList.add('is-active');
        document.querySelectorAll('#memberBoothGrid .booth-pouch').forEach(card => {
            const show = filter === 'all' || card.dataset.state === filter || card.dataset.zone === filter;
            card.classList.toggle('is-hidden', !show);
        });
    }

    function formatRupiah(angka) {
        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
    }

    function highlightPouch() {
        const selectedPc = document.getElementById('no_pc').value;
        document.querySelectorAll('#memberBoothGrid .booth-pouch').forEach(el => el.classList.remove('is-selected'));
        if (selectedPc) {
            const tile = document.getElementById('pouch-tile-' + selectedPc);
            if (tile) tile.classList.add('is-selected');
        }
    }

    function filterPcByRuangan(preservePc = false) {
        const ruangan = document.getElementById('nama_ruangan').value;
        const pcSelect = document.getElementById('no_pc');
        const currentVal = pcSelect.value;

        Array.from(pcSelect.options).forEach(opt => {
            if (!opt.value) return;
            const match = !ruangan || opt.getAttribute('data-ruangan') === ruangan;
            opt.hidden = !match;
            opt.disabled = !match;
        });

        if (!preservePc) {
            const selectedOpt = pcSelect.options[pcSelect.selectedIndex];
            if (!selectedOpt || selectedOpt.disabled) {
                pcSelect.value = '';
            }
        } else {
            pcSelect.value = currentVal;
        }
        hitungEstimasi();
        highlightPouch();
    }

    function hitungEstimasi() {
        const pcSelect = document.getElementById('no_pc');
        const pcOpt = pcSelect.options[pcSelect.selectedIndex];
        const ruangSelect = document.getElementById('nama_ruangan');
        const ruangOpt = ruangSelect.options[ruangSelect.selectedIndex];

        const tarif = parseFloat(
            (pcOpt && pcOpt.value ? pcOpt.getAttribute('data-tarif') : null)
            || (ruangOpt ? ruangOpt.getAttribute('data-tarif') : 0)
        ) || 0;
        const jam = parseFloat(document.getElementById('total_jam').value) || 0;

        const normal = Math.round(tarif * jam);
        const diskon = Math.round(normal * 0.10);
        const total = normal - diskon;

        document.getElementById('txtHargaNormal').innerText = formatRupiah(normal);
        document.getElementById('txtDiskon').innerText = '- ' + formatRupiah(diskon);
        document.getElementById('txtTotalBayar').innerText = formatRupiah(total);
    }

    function pilihPc(namaRuangan, noPc) {
        document.getElementById('nama_ruangan').value = namaRuangan;
        filterPcByRuangan(false);
        const pcSelect = document.getElementById('no_pc');
        pcSelect.value = noPc;
        hitungEstimasi();
        highlightPouch();
        pcSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    document.addEventListener('DOMContentLoaded', () => {
        filterPcByRuangan(true);
        hitungEstimasi();
        highlightPouch();
    });
</script>
@endpush
