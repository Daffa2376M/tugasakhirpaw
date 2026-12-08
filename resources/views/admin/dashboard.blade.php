@extends('layouts.app')

@section('title', 'Monitor Bilik — WARNET')
@section('description', 'Pemantauan 5 bilik PC real-time dengan pengurutan status, timer otomatis, booking, dan kendala member.')

@section('content')
@php
    $bookingsByPc = $dataBooking->groupBy('no_pc');
    $openKendala = $laporanKendalas->where('status', '!=', 'selesai')->count();
@endphp

<section class="diag-stage" aria-label="Ringkasan monitoring ruangan">
    <div class="diag-stage__top">
        <h1 class="cutout-word" aria-label="Monitor Bilik PC">
            @foreach(['M','O','N','I','T','O','R'] as $ch)
                <span class="cut-ch cut-ch--lg" aria-hidden="true">{{ $ch }}</span>
            @endforeach
        </h1>

        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
            <a href="{{ route('admin.makanan') }}" class="btn btn--lime">
                Kantin{{ ($antreanKantinCount ?? 0) > 0 ? ' (' . $antreanKantinCount . ' saji)' : '' }}
            </a>
            <a href="{{ route('admin.walkin') }}" class="btn btn--dark">+ Walk-In</a>
        </div>
    </div>

    <div class="diag-stage__pills">
        <div class="cushion-stat">
            <span class="cushion-stat__lbl">Bilik siap</span>
            <strong class="cushion-stat__val">{{ $totalKosong }} / {{ $komputers->count() }}</strong>
            <span class="cushion-stat__sub">Kosong, kondisi baik</span>
        </div>
        <div class="cushion-stat cushion-stat--lime">
            <span class="cushion-stat__lbl">Sedang nyala</span>
            <strong class="cushion-stat__val">{{ $totalDigunakan }}</strong>
            <span class="cushion-stat__sub">Timer aktif berjalan</span>
        </div>
        <div class="cushion-stat {{ $totalRusak > 0 ? 'cushion-stat--dark' : '' }}">
            <span class="cushion-stat__lbl">Perlu perbaikan</span>
            <strong class="cushion-stat__val">{{ $totalRusak }}</strong>
            <span class="cushion-stat__sub">{{ $totalRusak > 0 ? 'Unit rusak' : 'Semua baik' }}</span>
        </div>
        <div class="cushion-stat cushion-stat--violet">
            <span class="cushion-stat__lbl">Kas hari ini</span>
            <strong class="cushion-stat__val">Rp {{ number_format($pendapatanHariIni, 0, ',', '.') }}</strong>
            <span class="cushion-stat__sub">Total Rp {{ number_format($totalPendapatanSemua, 0, ',', '.') }}</span>
        </div>
    </div>
</section>

{{-- INTERACTIVE SORT & FILTER STRIP (VERB: SORT) --}}
<div class="sort-bar no-print" aria-label="Urutkan dan saring bilik PC">
    <div class="sort-group">
        <span class="sort-label">Urutkan</span>
        <button type="button" class="sort-pill is-active" data-sort="number" onclick="sortBooths('number', this)">PC 01–05</button>
        <button type="button" class="sort-pill" data-sort="state" onclick="sortBooths('state', this)">Nyala dulu</button>
    </div>

    <div class="sort-group">
        <span class="sort-label">Saring</span>
        <button type="button" class="sort-pill is-active" data-filter="all" onclick="filterBooths('all', this)">Semua ({{ $komputers->count() }})</button>
        <button type="button" class="sort-pill" data-filter="active" onclick="filterBooths('active', this)">Nyala ({{ $totalDigunakan }})</button>
        <button type="button" class="sort-pill" data-filter="idle" onclick="filterBooths('idle', this)">Siap ({{ $totalKosong }})</button>
        <button type="button" class="sort-pill" data-filter="broken" onclick="filterBooths('broken', this)">Rusak ({{ $totalRusak }})</button>
        <button type="button" class="sort-pill" data-filter="vip" onclick="filterBooths('vip', this)">VIP</button>
        <button type="button" class="sort-pill" data-filter="reg" onclick="filterBooths('reg', this)">Non-VIP</button>
    </div>
</div>

{{-- 5 INFLATABLE VINYL BOOTH POUCHES --}}
<section class="pouch-grid" id="boothPouchGrid" aria-label="Status 5 bilik PC">
    @foreach($komputers as $pc)
        @php
            $sesi = $pc->sesiAktif;
            $isUsed = $pc->status === 'digunakan' && $sesi;
            $isBroken = $pc->kondisi === 'rusak';
            $isVip = stripos($pc->nama_ruangan, 'vip') === 0;
            $pcCode = str_pad((string) $pc->no_pc, 2, '0', STR_PAD_LEFT);
            $d0 = substr($pcCode, 0, 1);
            $d1 = substr($pcCode, 1, 1);
            $stateKey = $isUsed ? 'active' : ($isBroken ? 'broken' : 'idle');
            $stateRank = $isUsed ? 1 : ($isBroken ? 2 : 3);
            $nextBk = $bookingsByPc->get($pc->no_pc, collect())->first();
        @endphp
        <article class="booth-pouch {{ $isUsed ? 'booth-pouch--inflated' : ($isBroken ? 'booth-pouch--broken' : 'booth-pouch--idle') }}"
                 data-pc="{{ $pc->no_pc }}"
                 data-state="{{ $stateKey }}"
                 data-rank="{{ $stateRank }}"
                 data-zone="{{ $isVip ? 'vip' : 'reg' }}">
            <div class="pouch-top">
                <div class="cut-num {{ $isBroken ? 'cut-num--broken' : '' }}" aria-label="PC-{{ $pcCode }}">
                    <span aria-hidden="true">{{ $d0 }}</span>
                    <span aria-hidden="true">{{ $d1 }}</span>
                </div>
                <span class="zone-pill {{ $isVip ? 'zone-pill--vip' : 'zone-pill--reg' }}">
                    {{ $isVip ? 'VIP 10K' : 'REG 5K' }}
                </span>
            </div>

            <div class="pouch-body">
                @if($isUsed)
                    <div class="pouch-clock countdown-timer"
                         data-start="{{ $sesi->jam_mulai_main->toIso8601String() }}"
                         data-end="{{ $sesi->jam_selesai->toIso8601String() }}"
                         data-tube-target="tube-{{ $pc->no_pc }}">
                        --:--:--
                    </div>
                    <div class="air-tube" aria-hidden="true">
                        <div class="air-tube__fill" id="tube-{{ $pc->no_pc }}" style="width: 80%;"></div>
                    </div>
                    <div>
                        <div class="pouch-player">{{ $sesi->nama_pemain }}</div>
                        <div class="pouch-meta">
                            {{ $sesi->jam_mulai_main->format('H:i') }}–{{ $sesi->jam_selesai->format('H:i') }} · {{ $sesi->tipe_pelanggan === 'member' ? 'Member -10%' : 'Umum' }}
                        </div>
                    </div>
                @elseif($isBroken)
                    <div class="pouch-clock--broken">RUSAK / NONAKTIF</div>
                    <div class="pouch-meta">Menunggu perbaikan teknisi sebelum dibuka kembali.</div>
                @else
                    <div class="pouch-clock--idle">KOSONG · SIAP</div>
                    <div class="pouch-meta">Siap dipakai walk-in atau booking member.</div>
                @endif

                @if($nextBk)
                    <div class="pouch-booking-tag">
                        BOOK {{ $nextBk->jam_mulai_main->format('H:i') }}–{{ $nextBk->jam_selesai->format('H:i') }} · {{ $nextBk->id_user ?: 'TAMU' }}
                    </div>
                @endif
            </div>

            <div>
                @if($pc->status === 'digunakan')
                    <form action="{{ route('admin.pc.selesai', $pc->no_pc) }}" method="POST"
                          onsubmit="return confirm('Selesaikan sesi pada PC-{{ $pcCode }}?')">
                        @csrf
                        <button type="submit" class="btn btn--violet btn--sm btn--block">Selesai bermain</button>
                    </form>
                @else
                    <form action="{{ route('admin.pc.kondisi', $pc->no_pc) }}" method="POST">
                        @csrf
                        @if($pc->kondisi === 'baik')
                            <button type="submit" class="btn btn--sm btn--block">Tandai rusak</button>
                        @else
                            <button type="submit" class="btn btn--lime btn--sm btn--block">Tandai baik</button>
                        @endif
                    </form>
                @endif
            </div>
        </article>
    @endforeach
</section>

<div class="pvc-grid-2">
    {{-- DATA BOOKING --}}
    <section class="pvc-pouch" aria-label="Data booking mendatang">
        <div class="pvc-pouch__head pvc-pouch__head--violet">
            <h2>Data Booking</h2>
            <span class="pvc-badge pvc-badge--lime">{{ $dataBooking->count() }} terjadwal</span>
        </div>
        <div class="pvc-table-wrap">
            <table class="pvc-table">
                <thead>
                    <tr>
                        <th>PC</th>
                        <th>Pemesan</th>
                        <th>Jadwal</th>
                        <th class="num">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dataBooking as $bk)
                    <tr>
                        <td class="nowrap" data-label="PC">
                            <div>
                                <div class="mono" style="font-weight: 700;">PC-{{ str_pad((string) $bk->no_pc, 2, '0', STR_PAD_LEFT) }}</div>
                                <div style="font-size: 0.72rem; color: var(--pvc-muted);">{{ $bk->komputer->nama_ruangan ?? '-' }}</div>
                            </div>
                        </td>
                        <td data-label="Pemesan">
                            <div>
                                <div style="font-weight: 700;">{{ $bk->nama_pemain }}</div>
                                <div style="font-size: 0.72rem; color: var(--pvc-muted);">{{ $bk->tipe_pelanggan === 'member' ? 'Member' : 'Non-member' }}</div>
                            </div>
                        </td>
                        <td class="nowrap" data-label="Jadwal">
                            <div>
                                <div class="mono" style="font-size: 0.78rem;">{{ $bk->jam_mulai_main->format('d/m H:i') }}–{{ $bk->jam_selesai->format('H:i') }}</div>
                                <div class="mono" style="font-size: 0.7rem; color: var(--pvc-muted);">{{ rtrim(rtrim(number_format($bk->total_jam, 2, ',', '.'), '0'), ',') }} jam</div>
                            </div>
                        </td>
                        <td class="num nowrap" data-label="Aksi">
                            <div style="display: inline-flex; gap: 0.35rem;">
                                <form action="{{ route('admin.booking.mulai', $bk->id_sesi) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn--violet btn--sm">Mulai</button>
                                </form>
                                <form action="{{ route('admin.booking.batal', $bk->id_sesi) }}" method="POST"
                                      onsubmit="return confirm('Batalkan jadwal booking #{{ $bk->id_sesi }}?')">
                                    @csrf
                                    <button type="submit" class="btn btn--sm">Batal</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="pvc-empty">Belum ada jadwal booking mendatang.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- PELANGGAN SELESAI BERMAIN --}}
    <section class="pvc-pouch" aria-label="Pelanggan selesai bermain">
        <div class="pvc-pouch__head pvc-pouch__head--lime">
            <h2>Sesi Selesai</h2>
            <span class="pvc-badge pvc-badge--violet">10 terakhir</span>
        </div>
        <div class="pvc-table-wrap">
            <table class="pvc-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pelanggan</th>
                        <th>PC</th>
                        <th>Selesai</th>
                        <th class="num">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sesiSelesaiTerbaru as $selesai)
                    <tr>
                        <td class="mono nowrap" data-label="ID" style="color: var(--pvc-muted);">#{{ $selesai->id_sesi }}</td>
                        <td data-label="Pelanggan">{{ $selesai->nama_pemain }}</td>
                        <td class="mono nowrap" data-label="PC" style="font-weight: 700;">PC-{{ str_pad((string) $selesai->no_pc, 2, '0', STR_PAD_LEFT) }}</td>
                        <td class="mono nowrap" data-label="Selesai" style="font-size: 0.78rem;">{{ ($selesai->waktu_selesai_aktual ?? $selesai->jam_selesai)->format('d/m H:i') }}</td>
                        <td class="num nowrap" data-label="Total" style="font-weight: 700;">Rp {{ number_format($selesai->total_harga, 0, ',', '.') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="pvc-empty">Belum ada sesi selesai.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- LAPORAN KENDALA MEMBER --}}
<section class="pvc-pouch" aria-label="Laporan kendala dari member">
    <div class="pvc-pouch__head">
        <h2>Laporan Kendala Member</h2>
        <span class="pvc-badge {{ $openKendala > 0 ? 'pvc-badge--dark' : 'pvc-badge--white' }}">{{ $openKendala }} terbuka</span>
    </div>
    <div class="pvc-table-wrap">
        <table class="pvc-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Waktu</th>
                    <th>Pelapor</th>
                    <th>PC</th>
                    <th>Kategori</th>
                    <th>Deskripsi</th>
                    <th>Status</th>
                    <th style="min-width: 19rem;">Tindak Lanjut</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporanKendalas as $kl)
                <tr>
                    <td class="mono nowrap" data-label="ID" style="color: var(--pvc-muted);">#{{ $kl->id_laporan }}</td>
                    <td class="mono nowrap" data-label="Waktu" style="font-size: 0.78rem;">{{ $kl->created_at ? $kl->created_at->format('d/m H:i') : '-' }}</td>
                    <td data-label="Pelapor">{{ $kl->user ? "{$kl->user->nama} ({$kl->id_user})" : $kl->id_user }}</td>
                    <td class="mono nowrap" data-label="PC" style="font-weight: 700;">PC-{{ str_pad((string) $kl->no_pc, 2, '0', STR_PAD_LEFT) }}</td>
                    <td class="nowrap" data-label="Kategori">{{ ucfirst($kl->kategori) }}</td>
                    <td data-label="Deskripsi">{{ $kl->deskripsi }}</td>
                    <td class="nowrap" data-label="Status">
                        @if($kl->status === 'selesai')
                            <span class="pvc-badge pvc-badge--white">Selesai</span>
                        @elseif($kl->status === 'diproses')
                            <span class="pvc-badge pvc-badge--violet">Diproses</span>
                        @else
                            <span class="pvc-badge pvc-badge--dark">Menunggu</span>
                        @endif
                    </td>
                    <td class="cell-stack" data-label="Tindak Lanjut">
                        <form action="{{ route('admin.kendala.update', $kl->id_laporan) }}" method="POST" style="display: flex; flex-direction: column; gap: 0.35rem;">
                            @csrf
                            <div class="row-2" style="gap: 0.35rem;">
                                <select name="status" class="field__control field__control--sm" aria-label="Status laporan #{{ $kl->id_laporan }}">
                                    <option value="menunggu" {{ $kl->status === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                                    <option value="diproses" {{ $kl->status === 'diproses' ? 'selected' : '' }}>Diproses</option>
                                    <option value="selesai" {{ $kl->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                </select>
                                <select name="set_kondisi_pc" class="field__control field__control--sm" aria-label="Kondisi PC #{{ $kl->no_pc }}">
                                    <option value="tetap">Kondisi tetap</option>
                                    <option value="rusak">Set PC rusak</option>
                                    <option value="baik">Set PC baik</option>
                                </select>
                            </div>
                            <div style="display: flex; gap: 0.35rem;">
                                <input type="text" name="catatan_admin" class="field__control field__control--sm"
                                       value="{{ $kl->catatan_admin }}" placeholder="Catatan perbaikan"
                                       aria-label="Catatan admin #{{ $kl->id_laporan }}">
                                <button type="submit" class="btn btn--violet btn--sm">Simpan</button>
                            </div>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="pvc-empty">Belum ada laporan kendala dari member.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script>
    function sortBooths(mode, btn) {
        document.querySelectorAll('[data-sort]').forEach(b => b.classList.remove('is-active'));
        if (btn) btn.classList.add('is-active');
        const grid = document.getElementById('boothPouchGrid');
        const cards = Array.from(grid.children);
        cards.sort((a, b) => {
            if (mode === 'state') {
                const rDiff = Number(a.dataset.rank) - Number(b.dataset.rank);
                return rDiff !== 0 ? rDiff : Number(a.dataset.pc) - Number(b.dataset.pc);
            }
            return Number(a.dataset.pc) - Number(b.dataset.pc);
        });
        cards.forEach(c => grid.appendChild(c));
    }

    function filterBooths(filter, btn) {
        document.querySelectorAll('[data-filter]').forEach(b => b.classList.remove('is-active'));
        if (btn) btn.classList.add('is-active');
        document.querySelectorAll('#boothPouchGrid .booth-pouch').forEach(card => {
            const show = filter === 'all' || card.dataset.state === filter || card.dataset.zone === filter;
            card.classList.toggle('is-hidden', !show);
        });
    }

    let syncTriggered = false;

    async function syncServerStatus() {
        if (syncTriggered) return;
        syncTriggered = true;
        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch("{{ route('admin.sync') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token || '',
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            if (data.changed > 0) {
                window.location.reload();
                return;
            }
        } catch (e) {}
        syncTriggered = false;
    }

    function updateCountdowns() {
        const now = new Date().getTime();
        let hasExpired = false;

        document.querySelectorAll('.countdown-timer').forEach(el => {
            const startTime = new Date(el.getAttribute('data-start')).getTime();
            const endTime = new Date(el.getAttribute('data-end')).getTime();
            const total = Math.max(1, endTime - startTime);
            const diff = endTime - now;
            const tubeEl = document.getElementById(el.getAttribute('data-tube-target'));

            if (diff <= 0) {
                el.innerText = 'SELESAI';
                if (tubeEl) tubeEl.style.width = '0%';
                hasExpired = true;
                return;
            }

            const remain = Math.min(1, Math.max(0.05, diff / total));
            if (tubeEl) tubeEl.style.width = `${(remain * 100).toFixed(1)}%`;

            const hours = Math.floor(diff / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((diff % (1000 * 60)) / 1000);

            el.innerText = `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
        });

        if (hasExpired) {
            syncServerStatus();
        }
    }

    setInterval(updateCountdowns, 1000);
    setInterval(syncServerStatus, 30000);
    document.addEventListener('DOMContentLoaded', updateCountdowns);
</script>
@endpush
