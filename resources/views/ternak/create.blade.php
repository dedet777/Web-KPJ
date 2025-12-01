@extends('layouts.app')

@section('content')
<style>
    body {
        background: linear-gradient(135deg, #eef3f9, #f9fbff);
        font-family: 'Poppins', sans-serif;
    }

    .upload-card {
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(12px);
        border-radius: 18px;
        box-shadow: 0 8px 28px rgba(0, 0, 0, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.3);
        transition: 0.3s ease;
    }

    .upload-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.1);
    }

    .title-gradient {
        background: linear-gradient(90deg, #007bff, #6f42c1);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        font-weight: 700;
    }

    .btn-glow {
        border-radius: 10px;
        transition: 0.25s ease;
        font-weight: 500;
        padding: 0.5rem 1.3rem;
    }

    .btn-glow:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .form-label {
        font-weight: 600;
        color: #495057;
    }

    .input-file {
        border: 2px dashed #cfd6e2;
        background: #f8faff;
        transition: 0.3s;
    }

    .input-file:hover {
        border-color: #007bff;
        background: #eef5ff;
    }
</style>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="title-gradient mb-0">⬆️ Upload File Ternak (Import Excel)</h3>
        <a href="{{ route('ternak.index') }}" class="btn btn-outline-secondary btn-glow">
            <i class="bi bi-arrow-left-circle"></i> Kembali
        </a>
    </div>

    {{-- Notifikasi --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm rounded-pill px-4">
            ✅ {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-pill px-4">
            ⚠️ {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="upload-card p-4">
        <form action="{{ route('ternak.import') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="mb-4">
                <label for="file" class="form-label">
                    <i class="bi bi-file-earmark-excel text-success"></i>
                    Pilih File Excel (.xlsx / .xls)
                </label>
                <input type="file" name="file" id="file" class="form-control input-file p-3" required accept=".xlsx,.xls">
                <small class="text-muted d-block mt-1">
                    Pastikan file memiliki format kolom yang sesuai dengan template sistem.
                </small>
            </div>

            <div class="text-end">
                <button type="submit" class="btn btn-success btn-glow me-2">
                    <i class="bi bi-upload"></i> Upload & Import
                </button>
                <a href="{{ route('ternak.index') }}" class="btn btn-outline-secondary btn-glow">
                    <i class="bi bi-x-circle"></i> Batal
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
