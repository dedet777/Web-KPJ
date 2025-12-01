@extends('layouts.app')

@section('content')

<style>
    /* Scroll horizontal + vertical tanpa ganggu elemen lain */
    .scroll-wrapper {
        max-height: 90vh;      /* bisa disesuaikan */
        overflow-y: auto;
        overflow-x: auto;
    }
</style>

<div class="container">

<div class="scroll-wrapper">   <!-- 🟢 Tambahan -->

    <form action="{{ route('dpt.uploadManual') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <label>Upload File Manual (.xlsx):</label>
        <input type="file" name="file_upload" required>
        <button type="submit" class="btn btn-success mt-2">Upload</button>
    </form>

    <h2>Cek DPT Otomatis</h2>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div id="progressBox" style="display:none;">
        <div class="progress my-3">
            <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated" style="width:0%">0%</div>
        </div>
        <p id="progressText">Santai dalam peroses CEK DPT Broo..</p>
    </div>

    <a href="{{ route('dpt.run') }}" id="btnRun" class="btn btn-primary">Mulai Cek DPT</a>

</div> <!-- 🟢 Tutup scroll-wrapper -->

</div>

<script>
document.getElementById('btnRun').addEventListener('click', function(e) {
    e.preventDefault();
    document.getElementById('progressBox').style.display = 'block';
    const progressBar = document.getElementById('progressBar');
    const progressText = document.getElementById('progressText');

    const interval = setInterval(() => {
        fetch('{{ route('dpt.progress') }}')
            .then(res => res.json())
            .then(data => {
                if (data.total > 0) {
                    let percent = Math.floor((data.current / data.total) * 100);
                    progressBar.style.width = percent + '%';
                    progressBar.innerText = percent + '%';
                    progressText.innerText = `Memproses NIK ${data.current} dari ${data.total}`;
                    if (percent >= 100) clearInterval(interval);
                }
            });
    }, 2000);

    window.location.href = this.href;
});
</script>

@endsection
