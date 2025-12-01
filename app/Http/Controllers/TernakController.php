<?php

namespace App\Http\Controllers;

use App\Models\Ternak;
use App\Models\Upload;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;

class TernakController extends Controller
{
    /**
     * INDEX — Tampilkan daftar file upload (bukan isi baris Excel)
     */
    public function index()
    {
        $ternaks = Upload::latest()->get();
        return view('ternak.index', compact('ternaks'));
    }

    /**
     * CREATE — Form upload Excel baru
     */
    public function create()
    {
        return view('ternak.create');
    }

    /**
     * IMPORT — Upload & simpan setiap baris Excel ke database
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        $file = $request->file('file');
        $timestamp = now()->format('Ymd_His');
        $folderName = 'uploads/' . $timestamp . '_' . pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $fileName = $file->getClientOriginalName();

        // Simpan file ke folder storage/app/public/uploads/
        $filePath = $file->storeAs($folderName, $fileName, 'public');

        // Simpan ke tabel uploads
        $upload = Upload::create([
            'nama_file' => $fileName,
            'path' => $filePath,
        ]);

        // Baca isi Excel
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        foreach (array_slice($rows, 1) as $row) {
            $tglLahir = null;
            if (!empty($row[3])) {
                $tgl = str_replace('/', '-', $row[3]);
                $tglObj = \DateTime::createFromFormat('d-m-Y', $tgl);
                if ($tglObj) {
                    $tglLahir = $tglObj->format('Y-m-d');
                }
            }

            Ternak::create([
                'upload_id'   => $upload->id,
                'kpj'         => $row[0] ?? null,
                'nik'         => $row[1] ?? null,
                'nama'        => $row[2] ?? null,
                'tgl_lahir'   => $tglLahir,
                'email'       => $row[4] ?? null,
                'no_hp'       => $row[5] ?? null,
                'status'      => $row[6] ?? null,
                'tps'         => $row[7] ?? null,
                'alamat_tps'  => $row[8] ?? null,
                'kelurahan'   => $row[9] ?? null,
                'kecamatan'   => $row[10] ?? null,
                'kabupaten'   => $row[11] ?? null,
                'status_jmo'  => $row[12] ?? null,
                'nama_pt'     => $row[13] ?? null,
                'saldo'       => $row[14] ?? null,
                'keterangan'  => $row[15] ?? null,
            ]);
        }

        return redirect()->route('ternak.index')->with('success', '✅ File berhasil diupload dan data disimpan per folder!');
    }

    /**
     * SHOW — Tampilkan isi file Excel (by upload ID)
     */
    public function show($id)
    {
        $upload = Upload::with('ternaks')->findOrFail($id);
        return view('ternak.show', compact('upload'));
    }

    /**
     * EDIT — Form edit data
     */
    public function edit($id)
    {
        $ternak = Ternak::findOrFail($id);
        return view('ternak.edit', compact('ternak'));
    }

    /**
     * UPDATE — Simpan hasil edit data
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_pt'    => 'nullable|string|max:255',
            'saldo'      => 'nullable|numeric',
            'status_jmo' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $ternak = Ternak::findOrFail($id);
        $ternak->update($request->only(['nama_pt', 'saldo', 'status_jmo', 'keterangan']));

        return redirect()->route('ternak.index')->with('success', '✅ Data berhasil diperbarui.');
    }

    /**
     * DESTROY — Hapus file Excel + data terkait
     */
    public function destroy($id)
    {
        $upload = Upload::findOrFail($id);

        // Hapus file dari storage
        $filePath = storage_path('app/public/' . $upload->path);
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        // Hapus semua data ternak yang terkait dengan upload ini
        Ternak::where('upload_id', $upload->id)->delete();

        // Hapus record upload
        $upload->delete();

        return redirect()->route('ternak.index')->with('success', '✅ File dan datanya berhasil dihapus.');
    }

    /**
     * LIHAT FILE — Tampilkan isi file Excel di modal
     */
    public function lihatFile($id)
    {
        $upload = Upload::findOrFail($id);

        // File disimpan di storage/app/public/uploads/
        $filePath = storage_path('app/public/' . $upload->path);

        if (!file_exists($filePath)) {
            return "<p class='text-danger text-center py-5'>❌ File tidak ditemukan di server.<br><small>$filePath</small></p>";
        }

        try {
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            if (empty($rows)) {
                return "<p class='text-center text-muted py-4'>📄 File kosong.</p>";
            }

            // Buat tabel HTML
            $table = '<div class="table-responsive" style="max-height:500px;overflow:auto;">
                        <table class="table table-bordered align-middle table-hover">
                        <thead class="table-primary sticky-top">
                            <tr>';

            // Header Excel
            foreach ($rows[0] as $header) {
                $table .= "<th>" . htmlspecialchars($header ?? '') . "</th>";
            }

            // Kolom tambahan
            $table .= "<th>Status</th><th>Keterangan</th></tr></thead><tbody>";

            // Data rows
            for ($i = 1; $i < count($rows); $i++) {
                $table .= "<tr>";
                foreach ($rows[$i] as $cell) {
                    $table .= "<td>" . htmlspecialchars($cell ?? '') . "</td>";
                }
                $table .= "<td><span class='badge bg-success bg-opacity-75'>Aktif</span></td>";
                $table .= "<td>Data valid</td>";
                $table .= "</tr>";
            }

            $table .= "</tbody></table></div>";

            return $table;

        } catch (\Exception $e) {
            return "<p class='text-danger text-center py-5'>❌ Gagal membaca file Excel.<br><small>{$e->getMessage()}</small></p>";
        }
    }
}
