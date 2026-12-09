@extends('layouts.app')

@section('title', 'Daftar Member - Sistem Manajemen Warnet')

@section('content')
<div class="row justify-content-center align-items-center" style="min-height: 75vh;">
    <div class="col-md-6 col-lg-5">
        <div class="card card-modern p-4">
            <div class="text-center mb-4">
                <h4 class="fw-bold mb-1">Registrasi Member Warnet</h4>
                <p class="text-muted small mb-0">Dapatkan otomatis <strong>Diskon 10%</strong> setiap booking PC</p>
            </div>

            <form action="{{ route('register.post') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="id_user" class="form-label fw-semibold">ID Member</label>
                    <input type="text" name="id_user" id="id_user" class="form-control"
                           value="{{ old('id_user') }}" placeholder="Contoh: MBR03" required>
                    <div class="form-text">Maksimal 20 karakter (huruf/angka tanpa spasi).</div>
                </div>

                <div class="mb-3">
                    <label for="nama" class="form-label fw-semibold">Nama Lengkap</label>
                    <input type="text" name="nama" id="nama" class="form-control"
                           value="{{ old('nama') }}" placeholder="Masukkan nama lengkap Anda" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <input type="password" name="password" id="password" class="form-control"
                           placeholder="Minimal 6 karakter" required>
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" id="password_confirmation"
                           class="form-control" placeholder="Ulangi password" required>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                    <i class="bi bi-person-check me-1"></i> Daftar Sekarang
                </button>
            </form>

            <div class="text-center mt-3 small">
                Sudah terdaftar sebagai member?
                <a href="{{ route('login') }}" class="text-decoration-none fw-semibold">Login di sini</a>
            </div>
        </div>
    </div>
</div>
@endsection
