@extends('layouts.app')

@section('content')
<div class="container mt-4">
   

    <h4 class="mb-4">✏️ Edit Data File: <span class="text-primary">{{ $fileName }}</span></h4>

    {{-- Alert sukses --}}
    <div id="alert-success" class="alert alert-success d-none"></div>
    <div id="alert-error" class="alert alert-danger d-none"></div>

    {{-- Data Asli dari File --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white fw-bold">📄 Data Asli</div>
        <div class="card-body table-responsive">
            @if(!empty($data))
                <table class="table table-bordered table-striped align-middle text-center">
                    <thead class="table-secondary">
                        <tr>
                            @foreach($headers as $header)
                                <th>{{ $header }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data as $index => $row)
                        
                            @if($index == $rowIndex)
                                <tr class="table-warning">
                                    @foreach($row as $value)
                                        <td contenteditable="true" class="editable">{{ $value }}</td>
                                    @endforeach
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
                <p class="text-muted fst-italic">💡 Klik sel di atas untuk mengedit data langsung.</p>
            @else
                <p class="text-danger">❌ Tidak ada data dalam file ini.</p>
            @endif
        </div>
    </div>

    {{-- Tambahan Kolom Manual --}}
    <div class="card shadow-sm">
        <div class="card-header bg-success text-white fw-bold">🧾 Tambahan Informasi</div>
        <div class="card-body">
            <form id="editForm">
                @csrf
                <input type="hidden" name="id" value="{{ $ternak->id }}">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama PT</label>
                        <input type="text" name="nama_pt" class="form-control" placeholder="Masukkan nama PT" value="{{ old('nama_pt', $ternak->nama_pt) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Saldo</label>
                        <input type="number" name="saldo" class="form-control" placeholder="Masukkan saldo" value="{{ old('saldo', $ternak->saldo) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Status JMO</label>
                        <select name="status_jmo" class="form-select">
                            <option value="">-- Pilih --</option>
                            <option value="Sensor" {{ old('status_jmo', $ternak->status_jmo) == 'Sensor' ? 'selected' : '' }}>Sensor</option>
                            <option value="Tunggal" {{ old('status_jmo', $ternak->status_jmo) == 'Tunggal' ? 'selected' : '' }}>Tunggal</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Keterangan</label>
                        <select name="keterangan" class="form-select">
                            <option value="">-- Pilih --</option>
                            <option value="Lasik" {{ old('keterangan', $ternak->keterangan) == 'Lasik' ? 'selected' : '' }}>Lasik</option>
                            <option value="Lasik$JMO" {{ old('keterangan', $ternak->keterangan) == 'Lasik$JMO' ? 'selected' : '' }}>Lasik$JMO</option>
                        </select>
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <a href="{{ route('ternak.index') }}" class="btn btn-secondary">⬅️ Kembali</a>
                    <button type="button" id="btnSimpan" class="btn btn-success">💾 Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- jQuery + AJAX --}}
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {

    // Klik tombol simpan
    $('#btnSimpan').click(function() {
        const formData = $('#editForm').serialize();
        const editedCells = [];

        // Ambil data yang diedit langsung di tabel
        $('.editable').each(function() {
            editedCells.push($(this).text().trim());
        });

        formDataObj = formData + '&editedData=' + JSON.stringify(editedCells);

        $.ajax({
            url: "{{ route('ternak.update', $ternak->id) }}",
            type: "POST",
            data: formDataObj + "&_method=PUT",
            success: function(response) {
                $('#alert-success').removeClass('d-none').text('✅ Data berhasil diperbarui!');
                $('#alert-error').addClass('d-none');

                setTimeout(() => {
                    window.location.href = "{{ route('ternak.index') }}";
                }, 1200);
            },
            error: function(xhr) {
                $('#alert-error').removeClass('d-none').text('❌ Gagal menyimpan perubahan!');
            }
        });
    });

});
</script>
@endsection
