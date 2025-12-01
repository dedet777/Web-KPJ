<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\Chrome\ChromeOptions;

class DptController extends Controller
{
    public function index()
    {
        return view('dpt.index');
    }

    public function open()
    {
        $file = public_path('uploads/hasil_kpj_berhasil.xlsx');
        if (!file_exists($file)) {
            return back()->with('error', 'File hasil KPJ tidak ditemukan. Jalankan cek KPJ dulu.');
        }

        $spreadsheet = IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);
        $preview = array_slice($rows, 0, 10);

        return view('dpt.index', compact('preview'));
    }

    public function uploadManual(Request $request)
    {
        $request->validate([
            'file_upload' => 'required|mimes:xlsx,xls',
        ]);

        $file = $request->file('file_upload');
        $path = public_path('uploads/manual_upload.xlsx');

        if (file_exists($path)) unlink($path);
        $file->move(public_path('uploads'), 'manual_upload.xlsx');

        return back()->with('success', '✅ File berhasil diupload! Siap dijalankan pengecekan DPT.');
    }

    public function run(Request $request)
    {
        ini_set('max_execution_time', 0);
        set_time_limit(0);

        $folder = public_path('uploads');
        $manualFile = $folder . '/manual_upload.xlsx';

        // Tentukan file sumber
        if (file_exists($manualFile)) {
            $file = $manualFile;
            $isManual = true;
        } else {
            $files = glob($folder . '/hasil_kpj_berhasil*.xlsx');
            if (empty($files)) {
                return back()->with('error', '❌ Tidak ada file untuk diproses. Jalankan "Cek KPJ" dulu atau upload manual.');
            }
            $file = $files[0];
            $isManual = false;
        }

        // Jalankan ChromeDriver
        $port = 9515;
        $check = @fsockopen('localhost', $port);
        if (!$check) {
            $chromedriverPath = base_path('chromedriver.exe');
            if (!file_exists($chromedriverPath)) {
                throw new \Exception("chromedriver.exe tidak ditemukan di path: $chromedriverPath");
            }

            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                pclose(popen("start /B {$chromedriverPath} --port=$port", "r"));
            } else {
                exec("{$chromedriverPath} --port=$port > /dev/null 2>&1 &");
            }

            $wait = 0;
            while (!@fsockopen('localhost', $port)) {
                sleep(1);
                if (++$wait > 10) throw new \Exception("ChromeDriver gagal dijalankan otomatis.");
            }
        }

        $host = 'http://localhost:' . $port;
        $options = new ChromeOptions();
        $options->addArguments([
            '--no-sandbox',
            '--disable-dev-shm-usage',
            '--disable-blink-features=AutomationControlled',
            '--disable-infobars',
            '--start-maximized',
        ]);

        $capabilities = DesiredCapabilities::chrome();
        $capabilities->setCapability(ChromeOptions::CAPABILITY, $options);

        try {
            $driver = RemoteWebDriver::create($host, $capabilities, 120000);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal konek ke ChromeDriver: ' . $e->getMessage());
        }

        $spreadsheet = IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);
        $results = [];

        foreach ($rows as $index => $row) {
            if ($index == 1) continue;

            $kpj = trim($row['B']);
            $nik = trim($row['D']);
            $nama = trim($row['E']);
            $tgl_lahir = trim($row['F']);
            $email = trim($row['G']);
            $no_hp = trim($row['H']);

            if (empty($nik) || strlen($nik) < 10) continue;

            try {
                $driver->get('https://cekdptonline.kpu.go.id/');
                sleep(2);

                // Input NIK
                $input = null;
                foreach (['input#nik', 'input[name="nik"]', 'input[placeholder*="NIK"]', 'input[type="text"]'] as $sel) {
                    try {
                        $input = $driver->findElement(WebDriverBy::cssSelector($sel));
                        if ($input) break;
                    } catch (\Exception $e) {}
                }

                if (!$input) throw new \Exception("Kolom NIK tidak ditemukan.");
                $input->clear();
                $input->sendKeys($nik);
                sleep(1);

                // Tombol cari
                $button = null;
                try {
                    $button = $driver->findElement(WebDriverBy::xpath("//button[contains(.,'Pencarian')]"));
                } catch (\Exception $e) {
                    foreach (['#btnSubmit', '.btn.btn-primary', 'button[type=submit]'] as $sel) {
                        try {
                            $button = $driver->findElement(WebDriverBy::cssSelector($sel));
                            if ($button) break;
                        } catch (\Exception $e) {}
                    }
                }

                if (!$button) throw new \Exception("Tombol pencarian tidak ditemukan.");
                $driver->executeScript("arguments[0].click();", [$button]);
                sleep(4);

                $html = $driver->getPageSource();

                if (stripos($html, 'tidak ditemukan') !== false) {
                    $status = 'TIDAK TERDAFTAR';
                    $tps = $alamat_tps = $kelurahan = $kecamatan = $kabupaten = '-';
                } elseif (stripos($html, 'Nama Pemilih') !== false) {
                    $status = 'TERDAFTAR';
                    $nama_dpt = $this->extractSpanValue($html, 'Nama Pemilih');
                    if ($nama_dpt) $nama = strtoupper($nama_dpt);
                    
                    $kabupaten = $this->extractSpanValue($html, 'Kabupaten');
                    $kecamatan = $this->extractSpanValue($html, 'Kecamatan');
                    $kelurahan = $this->extractSpanValue($html, 'Kelurahan');
                    
                } else {
                    $status = 'TIDAK TERDAFTAR';
                    $tps  = $kelurahan = $kecamatan = $kabupaten = '-';
                }

                $results[] = compact(
                    'kpj', 'nik', 'nama', 'tgl_lahir', 'email', 'no_hp',
                    'status', 'kelurahan', 'kecamatan', 'kabupaten'
                );
            } catch (\Exception $e) {
                $results[] = [
                    'kpj' => $kpj,
                    'nik' => $nik,
                    'nama' => $nama,
                    'tgl_lahir' => $tgl_lahir,
                    'email' => $email,
                    'no_hp' => $no_hp,
                    'status' => 'ERROR: ' . $e->getMessage(),
                    'kelurahan' => '-', 'kecamatan' => '-', 'kabupaten' => '-'
                ];
            }
        }

        $driver->quit();

        // Simpan hasil
        $fileName = 'hasil_dpt_' . date('Ymd_His') . '.xlsx';
        $outputPath = $folder . '/' . $fileName;

        if (!empty($results)) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            // Header
            $sheet->fromArray([
                ['KPJ', 'NIK', 'Nama', 'Tgl Lahir', 'Email', 'No HP', 'Status', 'Kelurahan', 'Kecamatan', 'Kabupaten']
            ], null, 'A1');

            // Format kolom NIK sebagai teks agar tidak ilmiah
            $sheet->getStyle('B')->getNumberFormat()->setFormatCode('@');

            // Isi data
            $row = 2;
            foreach ($results as $data) {
                $col = 'A';
                foreach ($data as $key => $value) {
                    if ($key === 'nik') {
                        // Pastikan NIK ditulis sebagai teks murni
                        $sheet->setCellValueExplicit("{$col}{$row}", $value, DataType::TYPE_STRING);
                    } else {
                        $sheet->setCellValue("{$col}{$row}", $value);
                    }
                    $col++;
                }
                $row++;
            }

            foreach (range('A', 'L') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save($outputPath);
        }

        session(['last_dpt_file' => $outputPath]);
        if ($isManual && file_exists($manualFile)) unlink($manualFile);

        session()->flash('success', '✅ Proses pengecekan DPT selesai! File tersimpan: ' . $fileName);
        return view('dpt.result', compact('results'));
   session(['last_dpt_file' => $outputPath]);

    }

    private function extractSpanValue($html, $label)
    {
        $pattern1 = '/<p[^>]*>\s*<span[^>]*>\s*' . preg_quote($label, '/') . '\s*<\/span>\s*([^<]*)<\/p>/i';
        $pattern2 = '/<span[^>]*>\s*' . preg_quote($label, '/') . '\s*<\/span>\s*<span[^>]*>(.*?)<\/span>/i';

        if (preg_match($pattern1, $html, $m)) return trim(strip_tags($m[1]));
        if (preg_match($pattern2, $html, $m)) return trim(strip_tags($m[1]));
        return '-';
    }

    public function download()
    {
        $folder = public_path('uploads');

        // Cari file hasil_dpt_ paling baru
        $latestFile = collect(glob($folder . '/hasil_dpt_*.xlsx'))
            ->sortByDesc(fn($file) => filemtime($file))
            ->first();

        if (!$latestFile || !file_exists($latestFile)) {
            return back()->with('error', '❌ Belum ada hasil DPT terbaru untuk diunduh.');
        }

        return response()->download($latestFile, basename($latestFile), [
            'Cache-Control' => 'no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }
}
