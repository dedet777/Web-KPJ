@extends('layouts.app')
<style>
    /* SCROLL FIXED TANPA UBAH STRUKTUR */
    .dataTables_wrapper {
        width: 100%;
        overflow-x: auto !important;
        overflow-y: auto !important;
    }

    table.dataTable {
        width: 100% !important;
        white-space: nowrap;
    }
    /* Tambahan penting agar scroll benar-benar muncul */
    .table-responsive {
        overflow-x: auto !important;
        overflow-y: auto !important;
        max-height: 350px !important;
        display: block !important;
    }

    /* DataTables wrapper fix */
    div.dataTables_wrapper {
        overflow-x: auto !important;
        overflow-y: auto !important;
    }

</style>

@section('content')
<div class="container mt-4">
    <div class="card shadow-lg border-0 rounded-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold text-success">
                    ✅ Hasil Pengecekan DPT
                </h4>
                
            <a href="{{ route('lasik.index') }}" class="btn btn-primary rounded-pill shadow-sm">➡️ Lanjutkan Cek Lasik</a>
                <a href="{{ route('dpt.download') }}" class="btn btn-primary rounded-pill shadow-sm">
    <i class="bi bi-download"></i> Download Hasil Excel
</a>

            </div>

            @if(session('success'))
                <div class="alert alert-success rounded-3">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger rounded-3">{{ session('error') }}</div>
            @endif

            <div class="table-responsive mt-3">
                <table class="table table-striped table-bordered align-middle">
                    <thead class="table-success text-center">
                        <tr>
                            <th>No</th>
                            <th>kpj</th>
                            <th>NIK</th>
                            <th>Nama</th>
                            <th>Tgl Lahir</th>
                            <th>Email</th>
                            <th>No HP</th>
                          
                            <th>Status</th>
                           
                            <th>Kelurahan</th>
                            <th>Kecamatan</th>
                            <th>Kabupaten</th>
                        </tr>
                    </thead>
                    <tbody class="text-center">
                        @foreach ($results as $i => $item)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $item['kpj'] }}</td>
                                <td>{{ $item['nik'] }}</td>
                                <td>{{ $item['nama'] }}</td>
                                <td>{{ $item['tgl_lahir'] }}</td>
                                <td>{{ $item['email'] }}</td>
                                <td>{{ $item['no_hp'] }}</td>
                            

                                {{-- Status tampil warna berbeda --}}
                                @php
                                    $statusClass = '';
                                    if (str_contains($item['status'], 'TERDAFTAR')) {
                                        $statusClass = 'badge bg-success';
                                    } elseif (str_contains($item['status'], 'TIDAK')) {
                                        $statusClass = 'badge bg-danger';
                                    } else {
                                        $statusClass = 'badge bg-warning text-dark';
                                    }
                                @endphp
                                <td><span class="{{ $statusClass }}">{{ $item['status'] }}</span></td>

                                
                                <td>{{ $item['kelurahan'] }}</td>
                                <td>{{ $item['kecamatan'] }}</td>
                                <td>{{ $item['kabupaten'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 text-end">
                <a href="{{ url('/dpt') }}" class="btn btn-secondary rounded-pill">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    table th, table td {
        font-size: 0.9rem;
        vertical-align: middle;
    }
    .table thead th {
        background-color: #198754 !important;
        color: white !important;
    }
</style>
@if(session('success'))
    <div style="color: green; font-weight:bold; margin-bottom:10px;">
        {{ session('success') }}
    </div>
@endif

@endpush
