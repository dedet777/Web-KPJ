<!-- resources/views/lasik/index.blade.php -->
@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h3>Portal LASIK - Upload & Run</h3>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <form action="{{ route('lasik.upload') }}" method="post" enctype="multipart/form-data">
                @csrf
                <div class="mb-2">
                    <label class="form-label">Upload Excel (hasil KPJ / manual)</label>
                    <input type="file" name="file_upload" class="form-control" accept=".xlsx,.xls" required>
                </div>
                <button class="btn btn-primary" type="submit">Upload</button>
                <a href="{{ route('lasik.open') }}" class="btn btn-secondary">Buka hasil_dpt_berhasil.xlsx (preview)</a>
            </form>
        </div>
    </div>

    <div class="mb-3">
        <form action="{{ route('lasik.run') }}" method="post">
            @csrf
            <button class="btn btn-success" type="submit">Jalankan Pengecekan LASIK (Selenium)</button>
            <a href="{{ route('lasik.download') }}" class="btn btn-info">Download Hasil Terakhir</a>
        </form>
    </div>

    @if(!empty($preview))
        <h5>Preview (5 baris pertama)</h5>
        <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead>
                    <tr>
                        @foreach(array_keys($preview[1] ?? []) as $col) <th>{{ $col }}</th> @endforeach
                    </tr>
                </thead>
                <tbody>
                @foreach($preview as $r)
                    <tr>
                        @foreach($r as $c) <td>{{ $c }}</td> @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if(!empty($lastFile))
        <div class="mt-3">
            <strong>Hasil terakhir:</strong> {{ basename($lastFile) }}
            <a href="{{ route('lasik.download') }}" class="btn btn-sm btn-primary">Download</a>
        </div>
    @endif
</div>
@endsection
