@extends('layouts.app')

@section('title', 'Masuk — WARNET')
@section('description', 'Autentikasi meja kasir operator dan portal member Sistem Manajemen Warnet.')

@section('content')
<div class="login-diag">
    <div class="pvc-wrap">
        <div class="login-diag__grid">
            <section class="login-cutout-stack" aria-label="Identitas dan tarif warnet">
                <h1 class="cutout-word" aria-label="Warnet 01 sampai 05">
                    @foreach(['W','A','R','N','E','T'] as $ch)
                        <span class="cut-ch cut-ch--xl" aria-hidden="true">{{ $ch }}</span>
                    @endforeach
                </h1>

                <div class="cutout-word" aria-hidden="true">
                    @foreach(['0','1','—','0','5'] as $ch)
                        <span class="cut-ch cut-ch--lg">{{ $ch }}</span>
                    @endforeach
                </div>

                <div class="login-tariffs">
                    <span class="tariff-pillow">VIP · PC 01–02 · Rp 10.000/jam</span>
                    <span class="tariff-pillow tariff-pillow--lime">NON-VIP · PC 03–05 · Rp 5.000/jam</span>
                    <span class="tariff-pillow tariff-pillow--dark">MEMBER POTONGAN 10%</span>
                </div>
            </section>

            <section class="pvc-pouch" aria-label="Formulir masuk akun">
                <div class="pvc-pouch__head pvc-pouch__head--lime">
                    <h2>Masuk Akun</h2>
                    <span class="pvc-badge pvc-badge--violet">Kasir / Member</span>
                </div>

                <div class="pvc-pouch__pad">
                    <form action="{{ route('login.post') }}" method="POST">
                        @csrf
                        <div class="field">
                            <label for="id_user" class="field__label">ID User</label>
                            <input type="text" name="id_user" id="id_user"
                                   class="field__control mono"
                                   value="{{ old('id_user') }}" placeholder="ADM01"
                                   autocomplete="username" aria-required="true" required autofocus>
                        </div>

                        <div class="field" style="margin-bottom: 1rem;">
                            <label for="password" class="field__label">Password</label>
                            <input type="password" name="password" id="password"
                                   class="field__control"
                                   placeholder="Kata sandi"
                                   autocomplete="current-password" aria-required="true" required>
                        </div>

                        <button type="submit" class="btn btn--violet btn--block">Masuk</button>
                    </form>

                    <div style="margin-top: 1rem; padding-top: 0.85rem; border-top: 2px dashed var(--pvc-seam-soft);">
                        <span class="field__label">Isi cepat akun demo</span>
                        <div class="demo-pills">
                            <button type="button" class="demo-pill" onclick="fillLogin('ADM01', 'admin123')">
                                <span class="mono" style="font-weight: 700; font-size: 0.78rem;">ADM01</span>
                                <span class="mono" style="font-size: 0.65rem; color: var(--pvc-muted);">Operator</span>
                            </button>
                            <button type="button" class="demo-pill" onclick="fillLogin('MBR01', 'member123')">
                                <span class="mono" style="font-weight: 700; font-size: 0.78rem;">MBR01</span>
                                <span class="mono" style="font-size: 0.65rem; color: var(--pvc-muted);">Member</span>
                            </button>
                            <button type="button" class="demo-pill" onclick="fillLogin('MBR02', 'member456')">
                                <span class="mono" style="font-weight: 700; font-size: 0.78rem;">MBR02</span>
                                <span class="mono" style="font-size: 0.65rem; color: var(--pvc-muted);">Member</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function fillLogin(id, pass) {
        document.getElementById('id_user').value = id;
        document.getElementById('password').value = pass;
    }
</script>
@endpush
