@extends('layouts.app')

@section('title', 'Walk-In — WARNET')
@section('description', 'Kasir transaksi walk-in member dan non-member serta daftar jadwal terkunci.')

@section('content')
<section class="diag-stage" aria-label="Ringkasan kasir walk-in">
    <div class="diag-stage__top">
        <h1 class="cutout-word" aria-label="Walk-In Kasir">
            @foreach(['W','A','L','K','-','I','N'] as $ch)
                <span class="cut-ch cut-ch--lg" aria-hidden="true">{{ $ch }}</span>
            @endforeach
        </h1>
        <a href="{{ route('admin.dashboard') }}" class="btn btn--lime">Kembali ke Bilik</a>
    </div>

    <div class="diag-stage__pills">
        <div class="cushion-stat">
            <span class="cushion-stat__lbl">PC siap pakai</span>
            <strong class="cushion-stat__val">{{ $komputersBaik->where('status', 'kosong')->count() }} / {{ $komputersBaik->count() }}</strong>
            <span class="cushion-stat__sub">Kondisi baik</span>
        </div>
        <div class="cushion-stat cushion-stat--lime">
            <span class="cushion-stat__lbl">Member terdaftar</span>
            <strong class="cushion-stat__val">{{ $members->count() }}</strong>
            <span class="cushion-stat__sub">Potongan 10% otomatis</span>
        </div>
        <div class="cushion-stat cushion-stat--violet">
            <span class="cushion-stat__lbl">Jadwal terkunci</span>
            <strong class="cushion-stat__val">{{ $jadwalTerkunci->count() }}</strong>
            <span class="cushion-stat__sub">Aktif &amp; booking</span>
        </div>
    </div>
</section>

<div class="pvc-grid-2">
    <section class="pvc-pouch" aria-label="Formulir transaksi walk-in">
        <div class="pvc-pouch__head pvc-pouch__head--violet">
            <h2>Input Sesi &amp; Pembayaran</h2>
            <span class="pvc-badge pvc-badge--lime">Walk-In</span>
        </div>

        <div class="pvc-pouch__pad">
            <form action="{{ route('admin.walkin.store') }}" method="POST">
                @csrf

                <div class="field">
                    <span class="field__label">Kategori Pelanggan</span>
                    <div class="choice-pouch">
                        <div class="choice-pouch__item">
                            <input type="radio" name="tipe_pelanggan" id="tipeMember" value="member"
                                   {{ old('tipe_pelanggan', 'member') === 'member' ? 'checked' : '' }} onchange="toggleTipe()">
                            <label for="tipeMember">Member (-10%)</label>
                        </div>
                        <div class="choice-pouch__item">
                            <input type="radio" name="tipe_pelanggan" id="tipeNonMember" value="non-member"
                                   {{ old('tipe_pelanggan') === 'non-member' ? 'checked' : '' }} onchange="toggleTipe()">
                            <label for="tipeNonMember">Non-Member</label>
                        </div>
                    </div>
                </div>

                <div id="boxMember">
                    <div class="field">
                        <label for="pilihMember" class="field__label">Validasi Akun Member</label>
                        <select id="pilihMember" class="field__control" style="margin-bottom: 0.5rem;" onchange="isiIdentitasMember()">
                            <option value="">Pilih member terdaftar</option>
                            @foreach($members as $m)
                                <option value="{{ $m->id_user }}" data-nama="{{ $m->nama }}"
                                        {{ old('id_user') === $m->id_user ? 'selected' : '' }}>
                                    {{ $m->id_user }} — {{ $m->nama }}
                                </option>
                            @endforeach
                        </select>
                        <div class="row-2">
                            <input type="text" name="id_user" id="id_user" class="field__control mono"
                                   value="{{ old('id_user') }}" placeholder="MBR01" aria-label="ID member">
                            <input type="text" name="nama_member" id="nama_member" class="field__control"
                                   value="{{ old('nama_member') }}" placeholder="Nama member" aria-label="Nama member">
                        </div>
                    </div>
                </div>

                <div class="field is-hidden" id="boxNonMember">
                    <label for="nama_tamu" class="field__label">Nama Pelanggan Non-Member</label>
                    <input type="text" name="nama_tamu" id="nama_tamu" class="field__control"
                           value="{{ old('nama_tamu') }}" placeholder="Nama lengkap pelanggan">
                </div>

                <div class="row-2">
                    <div class="field">
                        <label for="nama_ruangan" class="field__label">Ruangan</label>
                        <select name="nama_ruangan" id="nama_ruangan" class="field__control" aria-required="true" required onchange="filterPcByRuangan(false)">
                            <option value="" data-tarif="0">Pilih ruangan</option>
                            @foreach($ruangans as $r)
                                <option value="{{ $r->nama_ruangan }}"
                                        data-tarif="{{ $r->harga_per_jam }}"
                                        {{ old('nama_ruangan') === $r->nama_ruangan ? 'selected' : '' }}>
                                    {{ $r->nama_ruangan }} (Rp {{ number_format($r->harga_per_jam, 0, ',', '.') }}/jam)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="no_pc" class="field__label">Unit PC (Baik)</label>
                        <select name="no_pc" id="no_pc" class="field__control" aria-required="true" required onchange="hitungBiaya()">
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
                        <label for="jam_mulai_main" class="field__label">Jam Mulai Main</label>
                        <input type="datetime-local" name="jam_mulai_main" id="jam_mulai_main"
                               class="field__control mono"
                               value="{{ old('jam_mulai_main', now()->format('Y-m-d\TH:i')) }}" aria-required="true" required>
                    </div>
                    <div class="field">
                        <label for="total_jam" class="field__label">Durasi (Jam)</label>
                        <input type="number" step="0.5" min="0.5" max="24" name="total_jam" id="total_jam"
                               class="field__control mono" value="{{ old('total_jam', 1) }}" aria-required="true" required oninput="hitungBiaya()">
                    </div>
                </div>

                <div class="pvc-total">
                    <div class="pvc-total__row">
                        <span>Subtotal tarif</span>
                        <strong id="txtSubtotal">Rp 0</strong>
                    </div>
                    <div class="pvc-total__row">
                        <span>Diskon member (10%)</span>
                        <strong id="txtDiskon">- Rp 0</strong>
                    </div>
                    <div class="pvc-total__final">
                        <span style="font-size: 0.72rem; color: #cfc7fa;">TOTAL BAYAR</span>
                        <span class="pvc-total__fig" id="txtTotal">Rp 0</span>
                    </div>
                </div>

                <button type="submit" class="btn btn--violet btn--block" {{ $komputersBaik->isEmpty() ? 'disabled' : '' }}>
                    Proses Pembayaran
                </button>
            </form>
        </div>
    </section>

    <section class="pvc-pouch" aria-label="Jadwal terkunci">
        <div class="pvc-pouch__head pvc-pouch__head--lime">
            <h2>Jadwal Terkunci</h2>
            <span class="pvc-badge pvc-badge--violet">{{ $jadwalTerkunci->count() }} unit</span>
        </div>

        <div class="pvc-table-wrap">
            <table class="pvc-table">
                <thead>
                    <tr>
                        <th>PC</th>
                        <th>Status</th>
                        <th>Pelanggan</th>
                        <th class="num">Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jadwalTerkunci as $j)
                    <tr>
                        <td class="mono nowrap" data-label="PC" style="font-weight: 700;">PC-{{ str_pad((string) $j->no_pc, 2, '0', STR_PAD_LEFT) }}</td>
                        <td class="nowrap" data-label="Status">
                            @if($j->status_sesi === 'aktif')
                                <span class="pvc-badge pvc-badge--lime">Aktif</span>
                            @else
                                <span class="pvc-badge pvc-badge--violet">Booking</span>
                            @endif
                        </td>
                        <td data-label="Pelanggan">{{ $j->nama_pemain }}</td>
                        <td class="num nowrap" data-label="Waktu" style="font-size: 0.78rem;">{{ $j->jam_mulai_main->format('d/m H:i') }}–{{ $j->jam_selesai->format('H:i') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="pvc-empty">Semua unit PC bebas jadwal saat ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    function formatRupiah(val) {
        return 'Rp ' + Math.round(val).toLocaleString('id-ID');
    }

    function isiIdentitasMember() {
        const select = document.getElementById('pilihMember');
        const opt = select.options[select.selectedIndex];
        if (opt && opt.value) {
            document.getElementById('id_user').value = opt.value;
            document.getElementById('nama_member').value = opt.getAttribute('data-nama') || '';
        }
    }

    function toggleTipe() {
        const isMember = document.getElementById('tipeMember').checked;
        document.getElementById('boxMember').classList.toggle('is-hidden', !isMember);
        document.getElementById('boxNonMember').classList.toggle('is-hidden', isMember);
        hitungBiaya();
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
        hitungBiaya();
    }

    function hitungBiaya() {
        const pcSelect = document.getElementById('no_pc');
        const pcOpt = pcSelect.options[pcSelect.selectedIndex];
        const ruangSelect = document.getElementById('nama_ruangan');
        const ruangOpt = ruangSelect.options[ruangSelect.selectedIndex];

        const tarif = parseFloat(
            (pcOpt && pcOpt.value ? pcOpt.getAttribute('data-tarif') : null)
            || (ruangOpt ? ruangOpt.getAttribute('data-tarif') : 0)
        ) || 0;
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
        filterPcByRuangan(true);
        hitungBiaya();
    });
</script>
@endpush
