@extends('layouts.app')

@section('content')
<style>
    body {
        background: #f8faff;
        font-family: 'Poppins', sans-serif;
    }
    .card-glass {
        background: rgba(255, 255, 255, 0.75);
        backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.4);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        border-radius: 16px;
    }
    .table-hover tbody tr:hover {
        background-color: rgba(13, 110, 253, 0.06);
        transition: all 0.2s;
    }
    .btn-soft {
        border-radius: 8px;
        font-weight: 500;
        transition: 0.3s;
    }
    .btn-soft:hover {
        transform: translateY(-2px);
        box-shadow: 0 3px 8px rgba(0,0,0,0.1);
    }
    .scroll-table {
        max-height: 600px;
        overflow-y: auto;
        scrollbar-width: thin;
    }
    .scroll-table::-webkit-scrollbar {
        width: 6px;
    }
    .scroll-table::-webkit-scrollbar-thumb {
        background-color: rgba(0,0,0,0.2);
        border-radius: 3px;
    }
    .title-hero {
        font-weight: 700;
        background: linear-gradient(90deg, #007bff, #6610f2);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
</style>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="title-hero mb-0">
            🐮 Daftar File Upload Ternak
        </h3>
        <a href="{{ route('ternak.create') }}" class="btn btn-primary btn-soft shadow-sm px-4">
            <i class="bi bi-upload me-1"></i> Upload Baru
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

    <div class="card-glass p-3">
        <div class="scroll-table">
            @if($ternaks->count() > 0)
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light sticky-top">
                        <tr>
                            <th class="text-center" style="width:60px;">#</th>
                            <th>Nama File</th>
                            <th class="text-center" style="width:200px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ternaks as $index => $file)
                            <tr>
                                <td class="text-center text-muted fw-semibold">{{ $index + 1 }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center me-3" style="width:36px; height:36px;">
                                            <i class="bi bi-file-earmark-excel-fill fs-5"></i>
                                        </div>
                                        <div>
                                            <div class="fw-semibold">{{ $file->nama_file }}</div>
                                            <small class="text-muted">
                                                <i class="bi bi-clock"></i>
                                                {{ $file->created_at->format('d M Y, H:i') }}
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                   <button type="button" class="btn btn-outline-primary btn-soft btn-sm px-3 lihat-file" data-id="{{ $file->id }}">
    <i class="bi bi-eye"></i> Lihat
</button>

                                    <form action="{{ route('ternak.delete', $file->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus file ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-soft btn-sm px-3">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-folder2-open display-5 d-block mb-3 text-secondary"></i>
                    <p class="fs-5">Belum ada file yang diupload</p>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal untuk lihat isi Excel -->
<div class="modal fade" id="modalExcel" tabindex="-1" aria-labelledby="modalExcelLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-gradient text-white" style="background: linear-gradient(90deg, #007bff, #6610f2);">
                <h5 class="modal-title" id="modalExcelLabel">
                    📋 Isi File Excel
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="excelContent" style="min-height: 300px;">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary mb-3"></div>
                    <p>Memuat data...</p>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    $('.lihat-file').click(function() {
        const id = $(this).data('id');
        $('#modalExcel').modal('show');
        $('#excelContent').html(`
            <div class="text-center py-5">
                <div class="spinner-border text-primary mb-3"></div>
                <p>Memuat data...</p>
            </div>
        `);
        $.ajax({
            url: '/ternak/' + id + '/lihat-file',
            type: 'GET',
            success: function(response) {
                $('#excelContent').html(response);
            },
            error: function() {
                $('#excelContent').html('<p class="text-danger text-center py-5">❌ Gagal memuat isi file.</p>');
            }
        });
    });
});
</script>
@endpush
