@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h4>Hasil Pengecekan LASIK</h4>

    @if(empty($results))
        <p>Tidak ada hasil.</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover align-middle">
                <thead class="table-success text-center">
                    <tr>
                        <th>KPJ</th>
                        <th>NIK</th>
                        <th>Nama</th>
                        <th>Tgl Lahir</th>
                        <th>Email</th>
                        <th>No HP</th>
                        <th>Status</th>
                        <th>Kelurahan</th>
                        <th>Kecamatan</th>
                        <th>Kabupaten</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($results as $row)

                    @php
                        // AMBIL ASLI TANPA UPPERCASE
                        $ketAsli = $row['keterangan'] ?? '-';

                        // Uppercase hanya untuk cek warna
                        $ketCheck = strtoupper($ketAsli);

                        // Pewarnaan otomatis
                        if(strpos($ketCheck,'LOLOS') !== false){
                            $color = 'bg-success text-white';
                        } elseif(strpos($ketCheck,'CABANG') !== false){
                            $color = 'bg-info text-white';
                        } elseif(strpos($ketCheck,'TIDAK') !== false || strpos($ketCheck,'GAGAL') !== false){
                            $color = 'bg-danger text-white';
                        } elseif(strpos($ketCheck,'SKIPPED') !== false){
                            $color = 'bg-secondary text-white';
                        } elseif(strpos($ketCheck,'RESPON') !== false){
                            $color = 'bg-dark text-white';
                        } else {
                            $color = 'bg-warning text-dark';
                        }
                    @endphp

                    <tr>
                        <td>{{ $row['kpj'] ?? '' }}</td>
                        <td>{{ $row['nik'] ?? '' }}</td>
                        <td>{{ $row['nama'] ?? '' }}</td>
                        <td>{{ $row['tgl_lahir'] ?? '' }}</td>
                        <td>{{ $row['email'] ?? '' }}</td>
                        <td>{{ $row['no_hp'] ?? '' }}</td>
                        <td>{{ $row['status'] ?? '' }}</td>
                        <td>{{ $row['kelurahan'] ?? '' }}</td>
                        <td>{{ $row['kecamatan'] ?? '' }}</td>
                        <td>{{ $row['kabupaten'] ?? '' }}</td>

                        <td class="fw-bold text-center {{ $color }}">
                            {{ $ketAsli }}   <!-- TAMPIL ASLI -->
                        </td>
                    </tr>

                @endforeach
                </tbody>
            </table>
        </div>

        <a href="{{ route('lasik.download') }}" class="btn btn-primary mt-3">Download Excel Hasil</a>
        <a href="{{ route('lasik.index') }}" class="btn btn-secondary mt-3">Kembali</a>
    @endif
</div>
@endsection
