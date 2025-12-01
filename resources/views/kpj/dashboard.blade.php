<h1>KPJ Checker</h1>

@if(session('success')) <p style="color:green">{{ session('success') }}</p> @endif
@if(session('error')) <p style="color:red">{{ session('error') }}</p> @endif

{{-- Upload File --}}
<form action="{{ route('kpj.upload') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <input type="file" name="kpj_file" required>
    <button type="submit">Upload File KPJ</button>
</form>

{{-- Login ke SIPP --}}
<a href="{{ route('sipp.login') }}">Login ke SIPP</a><br>

{{-- Jika sudah login SIPP, tampilkan proses --}}
@if($fileUploaded && $sippOpened)
    <a href="{{ route('kpj.process') }}">Proses KPJ</a><br>
    <a href="{{ route('kpj.download') }}">Download Hasil</a>
@endif
