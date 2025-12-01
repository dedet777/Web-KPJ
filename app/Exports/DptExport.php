<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DptController extends Controller
{
    // Halaman upload file DPT
    public function index()
    {
        return view('dpt.index');
    }

    // Proses upload Excel atau ambil data dari KPJ session
    public function upload(Request $request)
    {
        $data = [];

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $spreadsheet = IOFactory::load($file->getPathname());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            foreach ($rows as $i => $row) {
                if ($i == 0) continue; // skip header
                $nik = $row[0] ?? null;
                $nama = $row[1] ?? null;
                if (!$nik) continue;

                $data[] = [
                    'nik' => $nik,
                    'nama' => $nama,
                    'status' => 'Belum dicek',
                    'tps' => '-',
                    'alamat' => '-',
                    'kelurahan' => '-',
                    'kecamatan' => '-',
                    'kabupaten' => '-',
                    'provinsi' => '-',
                ];
            }
        } elseif (Session::has('kpj_data')) {
            $data = Session::get('kpj_data');
        }

        Session::put('dpt_data', $data);
        return redirect()->route('dpt.show');
    }

    // Menampilkan data sebelum cek
    public function show()
    {
        $data = Session::get('dpt_data', []);
        return view('dpt.show', compact('data'));
    }

    // Cek ke API DPT Online
    public function process(Request $request)
    {
        $data = Session::get('dpt_data', []);
        $hasil = [];

        foreach ($data as $item) {
            $nik = trim($item['nik']);
            if (!$nik) continue;

            try {
                $response = Http::timeout(15)->get('https://cekdptonline.kpu.go.id/api/dpt', [
                    'nik' => $nik
                ]);

                if ($response->ok()) {
                    $json = $response->json();

                    if (isset($json['data']) && $json['data']) {
                        $d = $json['data'];
                        $hasil[] = [
                            'nik' => $nik,
                            'nama' => $d['nama'] ?? $item['nama'],
                            'status' => 'Terdaftar',
                            'tps' => $d['tps'] ?? '-',
                            'alamat' => $d['alamat'] ?? '-',
                            'kelurahan' => $d['kelurahan'] ?? '-',
                            'kecamatan' => $d['kecamatan'] ?? '-',
                            'kabupaten' => $d['kabupaten'] ?? '-',
                            'provinsi' => $d['provinsi'] ?? '-',
                        ];
                    } else {
                        $hasil[] = [
                            'nik' => $nik,
                            'nama' => $item['nama'],
                            'status' => 'Tidak Terdaftar',
                            'tps' => '-',
                            'alamat' => '-',
                            'kelurahan' => '-',
                            'kecamatan' => '-',
                            'kabupaten' => '-',
                            'provinsi' => '-',
                        ];
                    }
                } else {
                    $hasil[] = [
                        'nik' => $nik,
                        'nama' => $item['nama'],
                        'status' => 'Gagal Koneksi',
                        'tps' => '-',
                        'alamat' => '-',
                        'kelurahan' => '-',
                        'kecamatan' => '-',
                        'kabupaten' => '-',
                        'provinsi' => '-',
                    ];
                }
            } catch (\Throwable $e) {
                $hasil[] = [
                    'nik' => $nik,
                    'nama' => $item['nama'],
                    'status' => 'Error: ' . $e->getMessage(),
                    'tps' => '-',
                    'alamat' => '-',
                    'kelurahan' => '-',
                    'kecamatan' => '-',
                    'kabupaten' => '-',
                    'provinsi' => '-',
                ];
            }
        }

        Session::put('dpt_result', $hasil);
        return redirect()->route('dpt.result');
    }

    // Tampilkan hasil DPT
    public function result()
    {
        $hasil = Session::get('dpt_result', []);
        return view('dpt.result', compact('hasil'));
    }

    // Download hasil ke Excel
    public function download()
    {
        $hasil = Session::get('dpt_result', []);

        $filename = 'hasil_dpt_' . date('Ymd_His') . '.csv';
        $handle = fopen(storage_path('app/' . $filename), 'w');

        fputcsv($handle, ['NIK', 'Nama', 'Status', 'TPS', 'Alamat', 'Kelurahan', 'Kecamatan', 'Kabupaten', 'Provinsi']);
        foreach ($hasil as $row) {
            fputcsv($handle, [
                $row['nik'],
                $row['nama'],
                $row['status'],
                $row['tps'],
                $row['alamat'],
                $row['kelurahan'],
                $row['kecamatan'],
                $row['kabupaten'],
                $row['provinsi']
            ]);
        }

        fclose($handle);
        return response()->download(storage_path('app/' . $filename))->deleteFileAfterSend(true);
    }
}
