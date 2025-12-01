@extends('layouts.app')

@section('content')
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

<div class="container">
        <h2 class="mb-3">Cek KPJ via SIPP</h2>

    {{-- ================= NOTIFIKASI ================= --}}
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    {{-- ================= UPLOAD FILE ================= --}}
    <form action="{{ route('kpj.upload') }}" method="post" enctype="multipart/form-data" class="card card-body shadow-sm mb-4">
        @csrf
        <div class="form-group">
            <label class="fw-bold">Upload File KPJ (Excel/CSV)</label>
            <input type="file" name="kpj_file" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary mt-2">Upload</button>
    </form>
    

    {{-- ================= STATUS & HASIL ================= --}}
    @if($fileUploaded)
        <div class="d-flex gap-2 mb-4">
            <form action="{{ route('kpj.open') }}" method="post">@csrf
                <button type="submit" class="btn btn-success">Buka SIPP</button>
            </form>

            @if($seleniumStarted)
                <form action="{{ route('kpj.process') }}" method="post" id="form-process">@csrf
                    <button type="submit" class="btn btn-warning" id="btn-start">▶️ Start Proses KPJ</button>
                </form>
            @endif
        </div>

        <div class="progress mt-3" style="height: 25px; display:none;" id="progress-wrapper">
            <div id="progress-bar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%">0%</div>
        </div>
    @endif

    <hr>

    @php
        $filtered = collect($status ?? [])->filter(function($row){
            return isset($row['status']) && preg_match('/(berhasil|disimpan)/i', $row['status']);
        })->values();

        $totalKpj = $filtered->count();
    @endphp

    @if($totalKpj > 0)
        <div class="alert alert-info shadow-sm">
            <strong>📊 Hasil Pemeriksaan KPJ Berhasil/Disimpan:</strong> <br>
            Total: <b>{{ $totalKpj }}</b> data berhasil disimpan.
        </div>

        <h4>Daftar KPJ Berhasil / Disimpan</h4>
        <div class="table-responsive" style="font-size: 10px;">
            <table class="table table-bordered table-sm" id="kpj-table" style="width:100%">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>KPJ</th>
                        <th>Status</th>
                        <th>Nama</th>
                        <th>NIK</th>
                        <th>Tanggal Lahir</th>
                        <th>Email</th>
                        <th>Handphone</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($filtered as $row)
                    <tr>
                        <td>{{ $row['no'] ?? '-' }}</td>
                        <td>{{ $row['kpj'] ?? '-' }}</td>
                        <td>{{ $row['status'] ?? '-' }}</td>
                        <td>{{ $row['nama'] ?? '-' }}</td>
                        <td>{{ $row['nik'] ?? '-' }}</td>
                        <td>{{ $row['tgl_lahir'] ?? '-' }}</td>
                        <td>{{ $row['email'] ?? '-' }}</td>
                        <td>{{ $row['handphone'] ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4 d-flex gap-3 justify-content-center">
            <a href="{{ route('dpt.index') }}" class="btn btn-primary btn-lg">➡️ Lanjutkan Cek DPT</a>
            <form action="{{ route('kpj.download') }}" method="get">
                <button type="submit" class="btn btn-success btn-lg">⬇️ Download KPJ Berhasil</button>
            </form>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">

<script>
document.addEventListener("DOMContentLoaded", function () {
    $('#kpj-table').DataTable({
        scrollY: "300px",
        scrollCollapse: true,
        paging: false,
        ordering: true,
        searching: true,
        autoWidth: false,
        scrollX: true,
        order: [[0, 'asc']],
        dom: 'Bfrtip',
        buttons: [
            { extend: 'excel', className: 'btn btn-success btn-sm', text: '⬇️ Export Excel' },
            { extend: 'csv', className: 'btn btn-info btn-sm', text: '⬇️ Export CSV' },
            { extend: 'pdf', className: 'btn btn-danger btn-sm', text: '⬇️ Export PDF' },
            { extend: 'print', className: 'btn btn-secondary btn-sm', text: '🖨️ Print' }
        ]
    });
});
</script>
@endpush
