@extends('layouts.app')
@section('content')
<div class="container">
    <h4>Data Siap Diperiksa</h4>
    <form action="{{ route('dpt.process') }}" method="POST">
        @csrf
        <button type="submit" class="btn btn-success mb-3">Mulai Cek ke DPT KPU</button>
    </form>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>NIK</th>
                <th>Nama</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data as $d)
            <tr>
                <td>{{ $d['nik'] }}</td>
                <td>{{ $d['nama'] }}</td>
                <td>{{ $d['status'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
