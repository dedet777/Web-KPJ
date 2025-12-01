<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Illuminate\Support\Facades\Log;

class LasikController extends Controller
{
    private $uploadedJsPath = '/mnt/data/ruxitagentjs_ICA7NVfqrux_10325251017120750.js';

    public function index()
    {
        $preview = session('preview', null);
        $lastFile = session('last_lasik_file', null);
        return view('lasik.index', compact('preview', 'lastFile'));
    }

    public function open()
    {
        $file = public_path('uploads/hasil_dpt_berhasil.xlsx');
        if (!file_exists($file)) {
            return back()->with('error', 'File hasil KPJ tidak ditemukan. Jalankan cek KPJ dulu atau upload manual.');
        }

        $spreadsheet = IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);
        $preview = array_slice($rows, 0, 10);
        session(['preview' => $preview]);

        return redirect()->route('lasik.index');
    }

    public function uploadManual(Request $request)
    {
        $request->validate([
            'file_upload' => 'required|mimes:xlsx,xls',
        ]);

        $file = $request->file('file_upload');
        $folder = public_path('uploads');
        if (!is_dir($folder)) mkdir($folder, 0755, true);
        $path = $folder . '/manual_upload.xlsx';

        if (file_exists($path)) unlink($path);
        $file->move($folder, 'manual_upload.xlsx');

        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);
        $preview = array_slice($rows, 0, 10);
        session(['preview' => $preview]);

        return back()->with('success', '✅ File berhasil diupload! Siap dijalankan pengecekan LASIK.');
    }

    // ==================== FIX KETERANGAN REAL TANPA UPPERCASE ====================
 private function getLasikMessage($driver)
{
    try {
        $html = $driver->getPageSource();
        $plain = trim(preg_replace('/\s+/', ' ', strip_tags($html)));

        // 1) cek elemen swal / modal yang sering berisi pesan
        if (preg_match('/<div[^>]*class=["\'][^"\']*swal2-html-container[^"\']*["\'][^>]*>(.*?)<\/div>/is', $html, $m)) {
            $msg = trim(strip_tags($m[1]));
        } elseif (preg_match('/<div[^>]*class=["\'][^"\']*swal2-content[^"\']*["\'][^>]*>(.*?)<\/div>/is', $html, $m)) {
            $msg = trim(strip_tags($m[1]));
        } elseif (preg_match('/<div[^>]*class=["\'][^"\']*modal-body[^"\']*["\'][^>]*>(.*?)<\/div>/is', $html, $m)) {
            $msg = trim(strip_tags($m[1]));
        } elseif (preg_match('/<div[^>]*role=["\']alert["\'][^>]*>(.*?)<\/div>/is', $html, $m)) {
            $msg = trim(strip_tags($m[1]));
        } elseif (preg_match('/<div[^>]*class=["\'][^"\']*alert[^"\']*["\'][^>]*>(.*?)<\/div>/is', $html, $m)) {
            $msg = trim(strip_tags($m[1]));
        } else {
            // 2) fallback: cari kalimat yang mengandung kata kunci tapi ambil frasa yang cukup panjang
            $patterns = [
                '/(lanjut[^.]{2,80})/i',
                '/(cabang[^.]{2,80})/i',
                '/(data[^.]{0,80}salah[^.]{0,80})/i',
                '/(tidak[^.]{0,80}sesuai[^.]{0,80})/i',
                '/(klaim[^.]{0,80})/i',
                '/(langsung[^.]{0,80}ambil[^.]{0,80})/i',
            ];

            $msg = null;
            foreach ($patterns as $p) {
                if (preg_match($p, $plain, $m)) {
                    $candidate = trim($m[1]);
                    // jika candidate terlalu pendek atau hanya kata tunggal seperti "lanjut" => ignore
                    if (mb_strlen($candidate) < 6 || preg_match('/^(lanjut|ok|oke|ya|tidak)$/i', $candidate)) {
                        continue;
                    }
                    $msg = $candidate;
                    break;
                }
            }
        }

        // jika tidak ditemukan pesan yang bermakna, return default
        if (empty($msg)) {
            Log::info('LASIK getLasikMessage: tidak menemukan pesan bermakna. snippet=', [
                'plain_snippet' => mb_substr($plain, 0, 500)
            ]);
            return "TIDAK ADA RESPON";
        }

        // bersihkan & return
        $msg = preg_replace('/\s+/', ' ', trim($msg));
        Log::info('KETERANGAN LASIK (detected): '.$msg);
        return $msg;

    } catch (\Exception $e) {
        Log::error('getLasikMessage error: '.$e->getMessage());
        return "TIDAK ADA RESPON";
    }
}


    // ===============================================================================

    public function run(Request $request)
    {
        ini_set('max_execution_time', 0);
        set_time_limit(0);

        $folder = public_path('uploads');
        if (!is_dir($folder)) mkdir($folder, 0755, true);

        $manualFile = $folder . '/manual_upload.xlsx';

        if (file_exists($manualFile)) {
            $filePath = $manualFile;
        } else {
            $files = glob($folder . '/hasil_LASIK_berhasil*.xlsx');
            if (empty($files)) {
                return back()->with('error', '❌ Tidak ada file untuk diproses. Jalankan "Cek KPJ" dulu atau upload manual.');
            }
            $filePath = $files[0];
        }

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

  // ==================== AUTO-DETECT & CREATE FLEXIBLE "KETERANGAN" COLUMN ====================
$headerRow = $rows[1] ?? [];
$headerKeys = array_values($headerRow);
$keteranganColIndex = null;

// cari apakah sudah ada kolom KETERANGAN dalam file
foreach ($headerKeys as $idx => $val) {
    if (trim(strtoupper($val)) === 'KETERANGAN') {
        $keteranganColIndex = $idx + 1; // +1 karena index array mulai dari 0
        break;
    }
}

// Jika tidak ada → buat kolom baru paling kanan
if ($keteranganColIndex === null) {
    $highestCol = $sheet->getHighestColumn(); // contoh: J
    $highestIndex = Coordinate::columnIndexFromString($highestCol); // contoh: 10
    $keteranganColIndex = $highestIndex + 1; // kolom berikutnya
    $keteranganColLetter = Coordinate::stringFromColumnIndex($keteranganColIndex);

    // set header
    $sheet->setCellValue($keteranganColLetter.'1', 'KETERANGAN');
} else {
    // jika sudah ada → gunakan kolom tersebut
    $keteranganColLetter = Coordinate::stringFromColumnIndex($keteranganColIndex);
}


        $port = 9515;
        $check = @fsockopen('localhost', $port);
        if (!$check) {
            $chromedriverPath = base_path('chromedriver.exe');
            if (!file_exists($chromedriverPath)) {
                return back()->with('error', "chromedriver.exe tidak ditemukan di path: $chromedriverPath.");
            }

            try {
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    pclose(popen("start /B \"\" \"{$chromedriverPath}\" --port=$port", "r"));
                } else {
                    exec("{$chromedriverPath} --port=$port > /dev/null 2>&1 &");
                }
            } catch (\Exception $e) {
                return back()->with('error', 'Gagal menjalankan ChromeDriver: ' . $e->getMessage());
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

        $baseUrl = 'https://lapakasik.bpjsketenagakerjaan.go.id/?source=e419a6aed6c50fefd9182774c25450b333de8d5e29169de6018bd1abb1c8f89b%2F/';
        try {
            $driver->get($baseUrl);
            sleep(2);
            $this->closePopupIfAny($driver);
        } catch (\Exception $e) {}

        $results = [];
        $rowNumber = 2;

        foreach ($rows as $index => $row) {
            if ($index == 1) continue;

            $kpj = trim($this->safeCell($row, 'A', ''));
            $nik = trim($this->safeCell($row, 'B', ''));
            $nama = trim($this->safeCell($row, 'C', ''));
            $tgl_lahir = trim($this->safeCell($row, 'D', ''));
            $email = trim($this->safeCell($row, 'E', ''));
            $no_hp = trim($this->safeCell($row, 'F', ''));
            $status = trim($this->safeCell($row, 'G', ''));

            if (empty($nik) || strlen(preg_replace('/\D/', '', $nik)) < 15) {
                $keterangan = 'SKIPPED: NIK kosong/invalid';
                $sheet->setCellValueExplicit($keteranganColLetter . $rowNumber, $keterangan, DataType::TYPE_STRING);
                $results[] = ['kpj'=>$kpj,'nik'=>$nik,'nama'=>$nama,'keterangan'=>$keterangan];

                $driver->executeScript("
    document.querySelectorAll('input').forEach(i => i.value = '');
    let btnReset = document.querySelector('button[type=reset]');
    if(btnReset) btnReset.click();
");

                $rowNumber++;
                continue;
            }

            try {
                $this->closePopupIfAny($driver);

                $driver->executeScript("document.querySelectorAll('input').forEach(e => e.value='');");
                usleep(50000);

                $input = null;
                foreach (['input#nik', 'input[name="nik"]', 'input[placeholder*="NIK"]', 'input[type="text"]'] as $sel) {
                    try { $input = $driver->findElement(WebDriverBy::cssSelector($sel)); break; } catch (\Exception $e) {}
                }
                if (!$input) throw new \Exception("Kolom NIK tidak ditemukan.");

                $input->clear();
                $input->sendKeys($nik);

                try {
                    $kpjInput = $driver->findElement(WebDriverBy::cssSelector('input[name="kpj"], input[placeholder*="KPJ"]'));
                    if ($kpjInput) { $kpjInput->clear(); $kpjInput->sendKeys($kpj); }
                } catch (\Exception $e) {}
                try {
                    $namaInput = $driver->findElement(WebDriverBy::cssSelector('input[name="nama"], input[placeholder*="Nama"]'));
                    if ($namaInput) { $namaInput->clear(); $namaInput->sendKeys($nama); }
                } catch (\Exception $e) {}

                usleep(250000);

                $button = null;
                try {
                    $button = $driver->findElement(WebDriverBy::xpath("//button[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'),'pencarian')]"));
                } catch (\Exception $e) {
                    foreach (['#btnSubmit', '.btn.btn-primary', 'button[type=submit]'] as $sel) {
                        try { $button = $driver->findElement(WebDriverBy::cssSelector($sel)); break; } catch (\Exception $e) {}
                    }
                }
                if (!$button) throw new \Exception("Tombol pencarian tidak ditemukan.");

                $driver->executeScript("arguments[0].click(1);", [$button]);

                for ($t = 0; $t < 12; $t++) {
                    sleep(1);
                    if ($this->containsInsensitive($driver->getPageSource(), ['klaim', 'kode', 'tidak', 'lasik', 'langsung', 'data'])) break;
                }

                sleep(rand(1,3));
                $keterangan = $this->getLasikMessage($driver);

                Log::info("LASIK ROW RESULT", [
    'row' => $rowNumber,
    'kpj' => $kpj,
    'nik' => $nik,
    'keterangan' => $keterangan,
    'page_snippet' => mb_substr(strip_tags($driver->getPageSource()), 0, 700)
]);


                $selStatus = $status ?: '-';
                $kelurahan = $this->safeCell($row,'H','-') ?: '-';
                $kecamatan = $this->safeCell($row,'I','-') ?: '-';
                $kabupaten = $this->safeCell($row,'J','-') ?: '-';

                $sheet->setCellValueExplicit($keteranganColLetter . $rowNumber, $keterangan, DataType::TYPE_STRING);

                $results[] = [
                    'kpj' => $kpj, 'nik' => $nik, 'nama' => $nama, 'tgl_lahir' => $tgl_lahir,
                    'email' => $email, 'no_hp' => $no_hp, 'status' => $selStatus,
                    'kelurahan' => $kelurahan, 'kecamatan' => $kecamatan, 'kabupaten' => $kabupaten,
                    'keterangan' => $keterangan
                ];

            } catch (\Exception $e) {
                Log::error('LASIK row error: ' . $e->getMessage());

                $sheet->setCellValueExplicit($keteranganColLetter . $rowNumber, "TIDAK ADA RESPON", DataType::TYPE_STRING);

                $results[] = [
                    'kpj' => $kpj, 'nik' => $nik, 'nama' => $nama, 'tgl_lahir' => $tgl_lahir,
                    'email' => $email, 'no_hp' => $no_hp, 'status' => $status,
                    'kelurahan' => $this->safeCell($row,'H','-') ?: '-', 'kecamatan' => $this->safeCell($row,'I','-') ?: '-', 'kabupaten' => $this->safeCell($row,'J','-') ?: '-',
                    'keterangan' => "TIDAK ADA RESPON"
                ];
            }

            $rowNumber++;
        }

        try { $driver->quit(); } catch (\Exception $e) {}

        try {
            $writer = new Xlsx($spreadsheet);
            $writer->save($filePath);
            session(['last_lasik_file' => $filePath]);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menyimpan file Excel: ' . $e->getMessage());
        }

        session()->flash('success', '✅ Proses pengecekan LASIK selesai! Kolom KETERANGAN telah diperbarui.');

        return view('lasik.result')->with('results', $results);

    }

   private function closePopupIfAny($driver)
{
    try {
        // coba klik tombol-tombol yang spesifik untuk popup/notice (tidak termasuk "lanjut" generik)
        $popupXpaths = [
            // SweetAlert confirm buttons (biasanya 'OK' atau 'Confirm')
            "//button[contains(@class,'swal2-confirm')]",
            "//button[contains(@class,'swal2-cancel')]",
            // tombol pop-up pengerti / setuju yang eksplisit
            "//button[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz'),'mengerti')]",
            "//button[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz'),'saya setuju')]",
            "//button[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz'),'tutup')]",
            // tombol close pada modal (biasanya X)
            "//button[contains(@class,'close') or contains(@aria-label,'Close')]",
        ];

        foreach ($popupXpaths as $xp) {
            try {
                $btns = $driver->findElements(WebDriverBy::xpath($xp));
                foreach ($btns as $btn) {
                    try {
                        $driver->executeScript("arguments[].click();", [$btn]);
                        usleep(250000);
                    } catch (\Exception $e) { /* ignore */ }
                }
            } catch (\Exception $e) { /* ignore */ }
        }

        // Hapus elemen overlay/modal dari DOM agar tidak menutupi halaman
        try {
            $driver->executeScript("
                document.querySelectorAll('.modal, .swal2-container, .overlay, .popup, .modal-backdrop').forEach(e=>{
                    try { e.style.display='none'; e.remove(); } catch(_) {}
                });
            ");
            usleep(100000);
        } catch (\Exception $e) { /* ignore */ }

    } catch (\Exception $e) {
        // jangan throw, cukup log
        Log::debug('closePopupIfAny error: '.$e->getMessage());
    }
}


    private function safeCell(array $row, string $col, $default = '')
    {
        return $row[$col] ?? $default;
    }

    private function containsInsensitive(string $haystack, array $needles): bool
    {
        $hay = mb_strtolower($haystack);
        foreach ($needles as $n) {
            if (mb_stripos($hay, mb_strtolower($n)) !== false) return true;
        }
        return false;
    }

    private function extractSpanValue($html, $label)
    {
        $pattern1 = '/<p[^>]*>\s*<span[^>]*>\s*' . preg_quote($label, '/') . '\s*<\/span>\s*([^<]*)<\/p>/i';
        $pattern2 = '/<span[^>]*>\s*' . preg_quote($label, '/') . '\s*<\/span>\s*<span[^>]*>(.*?)<\/span>/i';
        $pattern3 = '/<label[^>]*>\s*' . preg_quote($label, '/') . '\s*<\/label>\s*<[^>]*>(.*?)<\/[^>]*>/i';

        if (preg_match($pattern1, $html, $m)) return trim(strip_tags($m[1]));
        if (preg_match($pattern2, $html, $m)) return trim(strip_tags($m[1]));
        if (preg_match($pattern3, $html, $m)) return trim(strip_tags($m[1]));
        return null;
    }

    public function download()
{
    $folder = public_path('uploads');

    // cari file LASIK terbaru
    $latestFile = collect(glob($folder . '/hasil_LASIK_berhasil*.xlsx'))
        ->sortByDesc(fn($file) => filemtime($file))
        ->first();

    // fallback manual
    if (!$latestFile) {
        $latestFile = $folder . '/manual_upload.xlsx';
    }

    if (!$latestFile || !file_exists($latestFile)) {
        return back()->with('error', '❌ Belum ada file LASIK untuk diunduh.');
    }

    // gunakan waktu sebagai nama file download
    $downloadName = 'LASIK_' . date('Ymd_His') . '.xlsx';

    return response()->download($latestFile, $downloadName, [
        'Cache-Control' => 'no-cache, must-revalidate',
        'Pragma' => 'no-cache',
        'Expires' => '0',
    ]);
}

}
