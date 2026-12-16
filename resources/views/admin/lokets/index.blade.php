@extends('layouts.app')

@section('title', 'CRUD Loket')

@section('content')
    <h1 class="h3 fw-black mb-3">Data Loket</h1>
    @if ($errors->any())
        <div class="alert alert-danger">
            {{ $errors->first() }}
        </div>
    @endif

    <section class="content-panel mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0">+ Tambah Loket</h2>
        </div>

        <form method="POST" action="{{ route('admin.lokets.store') }}" class="row g-3">
            @csrf
            <div class="col-md-3">
                <label class="form-label" for="nama">Nama Loket</label>
                <input id="nama" name="nama" class="form-control" value="{{ old('nama') }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="nomor">Nomor</label>
                <input id="nomor" name="nomor" type="number" min="1" class="form-control" value="{{ old('nomor') }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="jenis_loket">Jenis Loket</label>
                <select id="jenis_loket" name="jenis_loket" class="form-select" required>
                    @foreach ($jenisLoketOptions as $value => $label)
                        <option value="{{ $value }}" @selected(old('jenis_loket', 'umum') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="username">Username</label>
                <input id="username" name="username" class="form-control" value="{{ old('username') }}" autocomplete="username" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="password">Password</label>
                <input id="password" name="password" type="password" class="form-control" autocomplete="new-password" required>
            </div>
            <div class="col-12">
                <button class="btn btn-dark">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Loket
                </button>
            </div>
        </form>
    </section>

    <section class="content-panel table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Nama Loket</th>
                    <th>Nomor</th>
                    <th>Jenis</th>
                    <th>Username</th>
                    <th>Password</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($lokets as $loket)
                    <tr>
                        <td>
                            <form id="update-loket-{{ $loket->id }}" method="POST" action="{{ route('admin.lokets.update', $loket) }}">
                                @csrf
                                @method('PUT')
                            </form>
                            <label class="visually-hidden" for="nama-{{ $loket->id }}">Nama Loket</label>
                            <input id="nama-{{ $loket->id }}" form="update-loket-{{ $loket->id }}" name="nama" class="form-control" value="{{ old('nama', $loket->nama) }}" required>
                        </td>
                        <td>
                            <label class="visually-hidden" for="nomor-{{ $loket->id }}">Nomor Loket</label>
                            <input id="nomor-{{ $loket->id }}" form="update-loket-{{ $loket->id }}" name="nomor" type="number" min="1" class="form-control" value="{{ old('nomor', $loket->nomor) }}" required>
                        </td>
                        <td>
                            <label class="visually-hidden" for="jenis-{{ $loket->id }}">Jenis Loket</label>
                            <select id="jenis-{{ $loket->id }}" form="update-loket-{{ $loket->id }}" name="jenis_loket" class="form-select" required>
                                @foreach ($jenisLoketOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('jenis_loket', $loket->jenis_loket ?? 'umum') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <label class="visually-hidden" for="username-{{ $loket->id }}">Username Petugas</label>
                            <input id="username-{{ $loket->id }}" form="update-loket-{{ $loket->id }}" name="username" class="form-control" value="{{ old('username', $loket->petugas?->username) }}" autocomplete="username" required>
                        </td>
                        <td>
                            <label class="visually-hidden" for="password-{{ $loket->id }}">Password Baru</label>
                            <input id="password-{{ $loket->id }}" form="update-loket-{{ $loket->id }}" name="password" type="password" class="form-control" placeholder="Kosongkan jika tetap" autocomplete="new-password">
                        </td>
                        <td>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" form="update-loket-{{ $loket->id }}" name="is_active" value="1" id="active-{{ $loket->id }}" @checked(old('is_active', $loket->is_active))>
                                <label class="form-check-label" for="active-{{ $loket->id }}">Status Loket</label>
                            </div>
                            <small class="text-muted">{{ $loket->is_active ? 'Aktif' : 'Nonaktif' }}</small>
                        </td>
                        <td class="text-nowrap">
                            <div class="table-action-buttons">
                                <button form="update-loket-{{ $loket->id }}" class="btn table-action-button table-action-edit" title="Simpan perubahan" aria-label="Simpan perubahan">
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                            <form id="delete-loket-{{ $loket->id }}" method="POST" action="{{ route('admin.lokets.destroy', $loket) }}" class="d-inline" data-delete-loket>
                                @csrf
                                @method('DELETE')
                                <button class="btn table-action-button table-action-delete" title="Hapus loket" aria-label="Hapus loket">
                                    <i class="bi bi-trash3-fill"></i>
                                </button>
                            </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data loket.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        {{ $lokets->links() }}
    </section>
@endsection

@push('scripts')
    <script>
        @if (session('status'))
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: @json(session('status')),
                timer: 2200,
                timerProgressBar: true,
                showConfirmButton: false,
                confirmButtonColor: '#295152',
            });
        @endif

        document.querySelectorAll('[data-delete-loket]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();

                Swal.fire({
                    icon: 'warning',
                    title: 'Apakah Anda yakin ingin menghapus loket ini?',
                    text: 'Data yang sudah dihapus tidak dapat dikembalikan.',
                    showCancelButton: true,
                    cancelButtonText: 'Batal',
                    confirmButtonText: 'Hapus',
                    confirmButtonColor: '#dc3545',
                    reverseButtons: true,
                }).then(function (result) {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
@endpush
