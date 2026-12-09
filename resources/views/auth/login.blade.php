@extends('layouts.app')

@section('title', 'Login - Sistem Manajemen Warnet')

@section('content')
<div class="row justify-content-center align-items-center" style="min-height: 75vh;">
    <div class="col-md-5 col-lg-4">
        <div class="card card-modern p-4">
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle mb-2"
                     style="width: 64px; height: 64px;">
                    <i class="bi bi-pc-display-horizontal fs-2"></i>
                </div>
                <h4 class="fw-bold mb-1">INTERNET CAFE</h4>
                <p class="text-muted small mb-0">Masuk menggunakan ID User Anda</p>
            </div>

            <form action="{{ route('login.post') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="id_user" class="form-label fw-semibold">ID User</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                        <input type="text" name="id_user" id="id_user"
                               class="form-control @error('id_user') is-invalid @enderror"
                               value="{{ old('id_user') }}" placeholder="Contoh: ADM01 atau MBR01" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" id="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Masukkan password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Sistem
                </button>
            </form>

            <div class="text-center mt-3 small">
                Belum punya akun member?
                <a href="{{ route('register') }}" class="text-decoration-none fw-semibold">Daftar Member Baru</a>
            </div>

            <hr class="my-3">
            <div class="small text-muted">
                <div class="fw-semibold mb-2 text-center">Quick Fill Akun Demo:</div>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-outline-danger btn-sm"
                            onclick="fillLogin('ADM01', 'admin123')">
                        Admin (ADM01)
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm"
                            onclick="fillLogin('MBR01', 'member123')">
                        Member (MBR01)
                    </button>
                </div>
            </div>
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
