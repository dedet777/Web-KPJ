@extends('layouts.app')

@section('content')
<style>
    body {
        background: linear-gradient(135deg, #eef3f9, #f9fbff);
        font-family: 'Poppins', sans-serif;
    }

    .card-glass {
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(10px);
        border-radius: 16px;
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.07);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .title-gradient {
        background: linear-gradient(90deg, #007bff, #6f42c1);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        font-weight: 700;
    }

    .table-container {
        max-height: 70vh;
        overflow-y: auto;
        border-radius: 12px;
        border: 1px solid #dee2e6;
        background: white;
    }

    table thead th {
        position: sticky;
        top: 0;
        background: #343a40;
        color: white;
        text-align: center;
        vertical-align: middle;
    }

    table tbody tr:hover {
        background-color: #f6f8ff;
        transition: 0.2s;
    }

    .btn-glow {
        border-radius: 8px;
        transition: 0.25s ease;
        font-weight: 500;
    }

    .btn-glow:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .shadow-pill {
        box-shadow: 0 0 12px rgba(0, 0, 0, 0.08);
    }
</style>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="title-gradient mb-0">
            📊 Detail File Upload
        </h3>
        <a href="{{ route('ternak.index') }}" class="btn btn-outline-secondary btn-glow">
            <i class="bi bi-arrow-left-circle"></i> Kembali
        </a>
    </div>

    {{-- Notifikasi --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-pill">
            ✅ {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-pill">
            ⚠️ {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Info File --}}
    <div class="card-glass p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold mb-1">🗂️ {{ $upload->nama_file }}</h5>
                <p class="text-muted mb-0">
                    <i class="bi bi-calendar3"></i> Diupload: {{ $upload->created_at->format('d M Y, H:i') }}
                </p>
            </div>
            <a href="{{ asset('storage/' . $upload->path) }}" target="_blank" class="btn btn-outline-primary btn-glow">
                <i class="bi bi-file-earmark-excel"></i> Lihat / Unduh File
            </a>
        </div>
    </div>

    {{-- Tabel Isi Excel --}}
    @if($upload->ternaks->count() > 0)
        <div class="table-container shadow-sm">
            <table class="table table-bordered table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>KPJ</th>
                        <th>NIK</th>
                        <th>Nama</th>
                        <th>Tgl Lahir</th>
                        <th>Email</th>
                        <th>No HP</th>
                        <th>Status</th>
                        <th>TPS</th>
                        <th>Alamat TPS</th>
                        <th>Kelurahan</th>
                        <th>Kecamatan</th>
                        <th>Kabupaten</th>
                        <th>Status JMO</th>

                        {{-- Kolom tambahan hasil edit --}}
                        <th>Nama PT</th>
                        <th>Saldo</th>
                        <th>Keterangan</th>

                        {{-- Aksi --}}
                        <th style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($upload->ternaks as $index => $t)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $t->kpj }}</td>
                            <td>{{ $t->nik }}</td>
                            <td>{{ $t->nama }}</td>
                            <td>{{ $t->tgl_lahir }}</td>
                            <td>{{ $t->email }}</td>
                            <td>{{ $t->no_hp }}</td>
                            <td>{{ $t->status }}</td>
                            <td>{{ $t->tps }}</td>
                            <td>{{ $t->alamat_tps }}</td>
                            <td>{{ $t->kelurahan }}</td>
                            <td>{{ $t->kecamatan }}</td>
                            <td>{{ $t->kabupaten }}</td>
                            <td>{{ $t->status_jmo ?? '-' }}</td>

                            {{-- Tambahan --}}
                            <td>{{ $t->nama_pt ?? '-' }}</td>
                            <td>{{ $t->saldo ?? '-' }}</td>
                            <td>{{ $t->keterangan ?? '-' }}</td>

                            {{-- Tombol Aksi --}}
                            <td class="text-center">
                                <a href="{{ route('ternak.edit', $t->id) }}" class="btn btn-warning btn-sm btn-glow">
                                    ✏️ Edit
                                </a>
                                <form action="{{ route('ternak.destroy', $t->id) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Yakin ingin menghapus data ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm btn-glow">
                                        🗑️ Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="alert alert-warning shadow-sm">
            ⚠️ File ini belum memiliki data atau gagal terbaca.
        </div>
    @endif
</div>
@endsection
