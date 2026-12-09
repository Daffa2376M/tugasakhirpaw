@extends('layouts.app')

@section('title', 'Kelola Data Master - Internet Cafe')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold mb-1">Kelola Data Master Warnet</h3>
    <p class="text-muted mb-0">Atur tarif ruangan, tambah unit PC, kelola menu makanan, serta kelola akun Admin/Member.</p>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card card-modern p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-door-open text-primary me-1"></i> Kategori Ruangan & Tarif</h5>
            <form action="{{ route('admin.master.ruangan.store') }}" method="POST" class="row g-2 mb-3">
                @csrf
                <div class="col-5">
                    <input type="text" name="nama_ruangan" class="form-control form-control-sm" placeholder="Nama Ruangan" required>
                </div>
                <div class="col-4">
                    <input type="number" name="harga_per_jam" class="form-control form-control-sm" placeholder="Harga/Jam" min="1000" required>
                </div>
                <div class="col-3">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Tambah</button>
                </div>
            </form>

            <table class="table table-sm table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ruangan</th>
                        <th>Jumlah PC</th>
                        <th>Tarif per Jam</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ruangans as $r)
                    <tr>
                        <td class="fw-bold">{{ $r->nama_ruangan }}</td>
                        <td>{{ $r->komputers_count }} Unit</td>
                        <td>
                            <form action="{{ route('admin.master.ruangan.update', $r->nama_ruangan) }}" method="POST" class="d-flex gap-1">
                                @csrf
                                @method('PUT')
                                <input type="number" name="harga_per_jam" value="{{ $r->harga_per_jam }}" class="form-control form-control-sm" min="1000" required>
                                <button type="submit" class="btn btn-outline-success btn-sm">Simpan</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-modern p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-pc-display text-primary me-1"></i> Tambah Unit Komputer</h5>
            <form action="{{ route('admin.master.komputer.store') }}" method="POST" class="row g-2 mb-3">
                @csrf
                <div class="col-4">
                    <input type="number" name="no_pc" class="form-control form-control-sm" placeholder="No PC (mis: 6)" min="1" required>
                </div>
                <div class="col-5">
                    <select name="nama_ruangan" class="form-select form-select-sm" required>
                        @foreach($ruangans as $r)
                            <option value="{{ $r->nama_ruangan }}">{{ $r->nama_ruangan }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-3">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Tambah PC</button>
                </div>
            </form>

            <div class="d-flex flex-wrap gap-2">
                @foreach($komputers as $pc)
                    <span class="badge {{ $pc->kondisi === 'baik' ? 'bg-light text-dark border' : 'bg-danger' }} p-2">
                        PC #{{ $pc->no_pc }} ({{ $pc->nama_ruangan }})
                    </span>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-modern p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-cup-hot text-primary me-1"></i> Master Menu Makanan & Minuman</h5>
            <form action="{{ route('admin.master.menu.store') }}" method="POST" class="row g-2 mb-3">
                @csrf
                <div class="col-3">
                    <input type="text" name="id_makanan" class="form-control form-control-sm" placeholder="Kode (MK05)" required>
                </div>
                <div class="col-4">
                    <input type="text" name="nama_makanan" class="form-control form-control-sm" placeholder="Nama Menu" required>
                </div>
                <div class="col-3">
                    <input type="number" name="harga" class="form-control form-control-sm" placeholder="Harga" min="500" required>
                </div>
                <div class="col-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Simpan</button>
                </div>
            </form>

            <table class="table table-sm table-bordered mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Nama Menu</th>
                        <th>Harga</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($menus as $m)
                    <tr>
                        <td>{{ $m->id_makanan }}</td>
                        <td>{{ $m->nama_makanan }}</td>
                        <td>Rp {{ number_format($m->harga, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-modern p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-people text-primary me-1"></i> Daftar Akun Admin & Member</h5>
            <form action="{{ route('admin.master.user.store') }}" method="POST" class="row g-2 mb-3">
                @csrf
                <div class="col-3">
                    <input type="text" name="id_user" class="form-control form-control-sm" placeholder="ID (MBR03)" required>
                </div>
                <div class="col-3">
                    <input type="text" name="nama" class="form-control form-control-sm" placeholder="Nama" required>
                </div>
                <div class="col-3">
                    <input type="password" name="password" class="form-control form-control-sm" placeholder="Password" required>
                </div>
                <div class="col-3 d-flex gap-1">
                    <select name="role" class="form-select form-select-sm">
                        <option value="member">Member</option>
                        <option value="admin">Admin</option>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">+</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID User</th>
                            <th>Nama</th>
                            <th>Role</th>
                            <th class="text-center" style="width: 95px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $u)
                        <tr>
                            <td class="fw-semibold">{{ $u->id_user }}</td>
                            <td>{{ $u->nama }}</td>
                            <td>
                                <span class="badge {{ $u->role === 'admin' ? 'bg-danger' : 'bg-info text-dark' }}">
                                    {{ strtoupper($u->role) }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if($u->role === 'member')
                                    <form action="{{ route('admin.master.user.destroy', $u->id_user) }}" method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus akun member {{ $u->nama }} ({{ $u->id_user }})?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </form>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border">Terproteksi</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection