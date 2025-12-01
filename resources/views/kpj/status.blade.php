@extends('layouts.app')

@section('content')
<div class="container">
    <h2>Status & Proses KPJ</h2>

    {{-- Pesan sukses/error --}}
    @if(session('success'))
        <div style="color: green">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div style="color: red">{{ session('error') }}</div>
    @endif

    {{-- Form Upload File KPJ --}}
    <h3>📁 Upload File KPJ</h3>
    <form action="{{ route('kpj.upload') }}" method="post" enctype="multipart/form-data">
        @csrf
        <input type="file" name="kpj_file" required>
        <button type="submit">⬆️ Upload & Proses</button>
    </form>

    <hr>

    {{-- Tombol Login SIPP --}}
    <h3>🔑 Login SIPP</h3>
    <a href="{{ route('sipp.login') }}">Login SIPP</a>
    <a href="{{ route('sipp.stop') }}">Tutup SIPP</a>


    <hr>

    {{-- Status Proses --}}
    <h3>📊 Progress Proses KPJ</h3>
    @if(!empty($status))
        <pre>{{ json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
    @else
        Belum ada status proses.
    @endif
</div>
@endsection
