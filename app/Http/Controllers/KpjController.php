<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverWait;
use Facebook\WebDriver\WebDriverExpectedCondition;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class KpjController extends Controller
{
    public function index()
    {
        $status = Session::get('kpj_status', []);

        $status = array_filter($status, function ($row) {
            return isset($row['status']) && strtolower($row['status']) === 'disimpan';
        });

        $fileUploaded = Session::has('kpj_file_data');
        $seleniumStarted = Session::get('selenium_started', false);
        $gagalList = Session::get('kpj_gagal', []);

        return view('kpj.index', compact('status', 'fileUploaded', 'seleniumStarted', 'gagalList'));
    }

    public function upload(Request $request)
    {
        if (!$request->hasFile('kpj_file')) {
            return back()->with('error', 'File KPJ belum dipilih!');
        }

        $file = $request->file('kpj_file');
        $ext = strtolower($file->getClientOriginalExtension());

        if (!in_array($ext, ['xls', 'xlsx', 'csv'])) {
            return back()->with('error', 'Format file harus Excel/CSV!');
        }

        $uploadDir = storage_path('app/uploads');
        if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);

        $fileName = 'kpj_' . time() . '.' . $ext;
        $filePath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;
        $file->move($uploadDir, $fileName);

        try {
            $spreadsheet = IOFactory::load($filePath);
            $rows = $spreadsheet->getActiveSheet()->toArray();
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }

        if (empty($rows)) {
            return back()->with('error', 'File KPJ kosong atau tidak bisa dibaca.');
        }

        Session::put('kpj_file_data', $rows);
        Session::forget(['kpj_status', 'kpj_gagal', 'kpj_progress', 'kpj_partial_status']);

        return back()->with('success', 'File KPJ berhasil diupload!');
    }

    public function openSipp()
    {
        if (!Session::has('kpj_file_data')) {
            return back()->with('error', 'Silakan upload file KPJ terlebih dahulu.');
        }

        try {
            $port = 9515;

            // ✅ Jalankan chromedriver otomatis jika belum aktif
            $check = @fsockopen('localhost', $port);
            if (!$check) {
                $chromedriverPath = base_path('chromedriver.exe'); // sesuaikan path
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
                    $wait++;
                    if ($wait > 5) throw new \Exception("chromedriver gagal dijalankan otomatis.");
                }
            }

            $capabilities = DesiredCapabilities::chrome();
            $options = new \Facebook\WebDriver\Chrome\ChromeOptions();
            $options->addArguments([
                "--remote-debugging-port=9222",
                "--user-data-dir=" . storage_path('chrome-profile')
            ]);
            $capabilities->setCapability(\Facebook\WebDriver\Chrome\ChromeOptions::CAPABILITY, $options);

            $driver = RemoteWebDriver::create("http://localhost:$port", $capabilities);
            $driver->get("https://sipp.bpjsketenagakerjaan.go.id/tenaga-kerja/baru/form-tambah-tk-individu");
            sleep(2);

            Session::put('selenium_started', true);
            Session::put('selenium_port', $port);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal membuka SIPP melalui Selenium: ' . $e->getMessage());
        }

        return back()->with('success', 'Santai Sedang Di Proses Cek KPJ');
    }

    public function process()
    {
        set_time_limit(0);
        ini_set('max_execution_time', 0);

        if (!Session::has('kpj_file_data')) {
            return back()->with('error', 'Belum ada file KPJ diupload.');
        }
        if (!Session::get('selenium_started', false)) {
            return back()->with('error', 'Silakan buka SIPP dulu melalui tombol "Buka SIPP".');
        }

        $data = Session::get('kpj_file_data');
        $results = [];
        $port = Session::get('selenium_port', 9515);

        try {
            // ✅ Jalankan chromedriver otomatis jika belum aktif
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
                    $wait++;
                    if ($wait > 5) throw new \Exception("chromedriver gagal dijalankan otomatis.");
                }
            }

            $capabilities = DesiredCapabilities::chrome();
            $options = new \Facebook\WebDriver\Chrome\ChromeOptions();
            $options->addArguments([
                "--remote-debugging-port=9222",
                "--user-data-dir=" . storage_path('chrome-profile')
            ]);
            $capabilities->setCapability(\Facebook\WebDriver\Chrome\ChromeOptions::CAPABILITY, $options);

            $driver = RemoteWebDriver::create("http://localhost:$port", $capabilities);
            $driver->get("https://sipp.bpjsketenagakerjaan.go.id/tenaga-kerja/baru/form-tambah-tk-individu");
            sleep(2);

            $loginCheck = $driver->findElements(WebDriverBy::name("username"));
            if (count($loginCheck) > 0) {
                return back()->with('error', 'Anda belum login ke SIPP. Silakan login dulu di SIPP.');
            }

            $total = count($data) - 1;
            $done = 0;
            $gagalList = [];

            Session::put('kpj_progress', ['total' => $total, 'done' => 0, 'sisa' => $total, 'current' => null]);
            Session::put('kpj_partial_status', []);

            foreach ($data as $i => $row) {
                if ($i === 0) continue;
                $kpj = $row[0] ?? null;

                Session::put('kpj_progress.current', $kpj);

                $rowResult = [
                    'no' => $i,
                    'kpj' => $kpj ?: '-',
                    'status' => '-',
                    'nik' => '-', 'nama' => '-', 'tempat' => '-', 'tgl_lahir' => '-',
                    'email' => '-', 'handphone' => '-'
                ];

                if (!$kpj) {
                    $rowResult['status'] = 'KPJ kosong';
                    $results[] = $rowResult;
                    $gagalList[] = '-';
                } else {
                    try {
                        $driver->get("https://sipp.bpjsketenagakerjaan.go.id/tenaga-kerja/baru/form-tambah-tk-individu");
                        $wait = new WebDriverWait($driver, 1);

                        try {
                            $wait->until(
                                WebDriverExpectedCondition::elementToBeClickable(
                                    WebDriverBy::xpath("//button[contains(.,'Sudah')]")
                                )
                            )->click();
                            sleep(1);
                        } catch (\Exception $e) {}

                        $inputKpj = $wait->until(
                            WebDriverExpectedCondition::presenceOfElementLocated(
                                WebDriverBy::xpath("//input[@placeholder='Input No KPJ']")
                            )
                        );
                        $inputKpj->clear();
                        $inputKpj->sendKeys($kpj);

                        $wait->until(
                            WebDriverExpectedCondition::elementToBeClickable(
                                WebDriverBy::xpath("//button[contains(.,'Lanjut')]")
                            )
                        )->click();

                        try {
                            $lanjutkanBtn = (new WebDriverWait($driver, 5))->until(
                                WebDriverExpectedCondition::elementToBeClickable(
                                    WebDriverBy::xpath("//div[contains(@class,'swal2-container')]//button[contains(.,'Lanjutkan')]")
                                )
                            );
                            $lanjutkanBtn->click();
                        } catch (\Exception $e) {
                            $rowResult['status'] = 'Gagal klik Lanjutkan di popup';
                            $results[] = $rowResult;
                            $gagalList[] = $kpj;
                            continue;
                        }

                        $maxWait = 0;
                        while (strpos($driver->getCurrentURL(), "/form-tambah/kpj") === false && $maxWait < 20) {
                            sleep(1);
                            $maxWait++;
                        }

                        if (strpos($driver->getCurrentURL(), "/form-tambah/kpj") === false) {
                            $rowResult['status'] = 'Tidak redirect ke form-tambah/kpj';
                            $results[] = $rowResult;
                            $gagalList[] = $kpj;
                            continue;
                        }

                        try {
                            $wait->until(
                                WebDriverExpectedCondition::presenceOfElementLocated(
                                    WebDriverBy::name("no_identitas")
                                )
                            );

                            $rowResult['kpj']       = $driver->findElement(WebDriverBy::name("kpj"))->getAttribute("value");
                            $rowResult['nik']       = $driver->findElement(WebDriverBy::name("no_identitas"))->getAttribute("value");
                            $rowResult['nama']      = $driver->findElement(WebDriverBy::name("nama_lengkap"))->getAttribute("value");
                            $rowResult['tempat']    = $driver->findElement(WebDriverBy::name("tempat_lahir"))->getAttribute("value");
                            $rowResult['tgl_lahir'] = $driver->findElement(WebDriverBy::name("tgl_lahir"))->getAttribute("value");
                            $rowResult['email']     = $this->safeGet($driver, "email");
                            $rowResult['handphone'] = $this->safeGet($driver, "handphone");
                            $rowResult['status']    = 'Disimpan';
                        } catch (\Exception $e) {
                            $rowResult['status'] = 'kpj notpond ' . $e->getMessage();
                            $gagalList[] = $kpj;
                        }

                        try {
                            $simpanBtn = $wait->until(
                                WebDriverExpectedCondition::elementToBeClickable(
                                    WebDriverBy::xpath("//button[contains(.,'Simpan')]")
                                )
                            );
                            $simpanBtn->click();
                            sleep(2);
                        } catch (\Exception $e) {}
                    } catch (\Exception $e) {
                        $rowResult['status'] = 'Error: ' . $e->getMessage();
                        $gagalList[] = $kpj;
                    }

                    $results[] = $rowResult;
                }

                $done++;
                $sisa = $total - $done;

                Session::put('kpj_progress', [
                    'total' => $total,
                    'done'  => $done,
                    'sisa'  => $sisa,
                    'current' => $kpj
                ]);

                Session::put('kpj_partial_status', $results);
            }

        } catch (\Exception $e) {
            return back()->with('error', 'Gagal koneksi ke Selenium: ' . $e->getMessage());
        }

        // simpan otomatis hasil
        Session::put('kpj_status', $results);
        Session::put('kpj_gagal', $gagalList);
        Session::forget('kpj_progress');
        Session::forget('kpj_partial_status');

        try {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $headers = ['No', 'KPJ', 'Status', 'NIK', 'Nama', 'Tanggal Lahir', 'Email', 'Handphone'];
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . '1', $header);
                $col++;
            }

            $rowIndex = 2;
            foreach ($results as $row) {
                $sheet->setCellValue("A{$rowIndex}", $row['no'] ?? '-');
                $sheet->setCellValueExplicit("B{$rowIndex}", $row['kpj'] ?? '-', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue("C{$rowIndex}", $row['status'] ?? '-');
                $sheet->setCellValueExplicit("D{$rowIndex}", $row['nik'] ?? '-', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue("E{$rowIndex}", $row['nama'] ?? '-');
                $sheet->setCellValue("F{$rowIndex}", $row['tgl_lahir'] ?? '-');
                $sheet->setCellValue("G{$rowIndex}", $row['email'] ?? '-');
                $sheet->setCellValue("H{$rowIndex}", $row['handphone'] ?? '-');
                $rowIndex++;
            }

            $path = public_path('uploads/hasil_kpj_berhasil.xlsx');
            (new Xlsx($spreadsheet))->save($path);
        } catch (\Exception $e) {
          
        }

        return back()->with('success', 'Proses KPJ sudah selesai ✅');
    }

    private function safeGet($driver, $name)
    {
        try {
            return $driver->findElement(WebDriverBy::name($name))->getAttribute("value");
        } catch (\Exception $e) {
            return "-";
        }
    }

    public function progress()
    {
        $progress = Session::get('kpj_progress', [
            'total' => 0,
            'done' => 0,
            'sisa' => 0,
            'current' => null
        ]);

        return response()->json($progress);
    }

    public function partial()
    {
        $progress = Session::get('kpj_progress', [
            'total' => 0,
            'done' => 0,
            'sisa' => 0,
            'current' => null
        ]);
        $partial = Session::get('kpj_partial_status', []);
        return response()->json([
            'progress' => $progress,
            'partial' => $partial
        ]);
    }

   public function download()
{
    if (!Session::has('kpj_status')) {
        return back()->with('error', 'Belum ada hasil KPJ yang bisa diunduh.');
    }

    $status = Session::get('kpj_status');

    // 🔹 Filter hanya data "Disimpan" atau "Berhasil"
    $filtered = array_values(array_filter($status, function ($row) {
        return isset($row['status']) && preg_match('/(disimpan|berhasil)/i', $row['status']);
    }));

    if (empty($filtered)) {
        return back()->with('error', 'Tidak ada data "Disimpan" atau "Berhasil" untuk diunduh.');
    }

    // 🔹 Urutkan berdasarkan nomor (jika tersedia)
    usort($filtered, function ($a, $b) {
        return ($a['no'] ?? 0) <=> ($b['no'] ?? 0);
    });

    // 🔹 Buat file Excel
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Header kolom
    $headers = ['No', 'KPJ', 'Status', 'NIK', 'Nama', 'Tanggal Lahir', 'Email', 'Handphone'];
    $col = 'A';
    foreach ($headers as $header) {
        $sheet->setCellValue($col . '1', $header);
        $sheet->getStyle($col . '1')->getFont()->setBold(true);
        $sheet->getColumnDimension($col)->setAutoSize(true);
        $col++;
    }

    // Isi data
    $rowIndex = 2;
    foreach ($filtered as $row) {
        $sheet->setCellValue("A{$rowIndex}", $row['no'] ?? '-');
        $sheet->setCellValueExplicit("B{$rowIndex}", $row['kpj'] ?? '-', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    
        $sheet->setCellValueExplicit("D{$rowIndex}", $row['nik'] ?? '-', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValue("E{$rowIndex}", $row['nama'] ?? '-');
        $sheet->setCellValue("F{$rowIndex}", $row['tgl_lahir'] ?? '-');
        $sheet->setCellValue("G{$rowIndex}", $row['email'] ?? '-');
        $sheet->setCellValue("H{$rowIndex}", $row['handphone'] ?? '-');
        $rowIndex++;
    }

    // 🔹 Tambahkan border ke semua sel
    $lastRow = $rowIndex - 1;
    $styleArray = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                'color' => ['argb' => 'FF000000'],
            ],
        ],
        'alignment' => [
            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
        ],
    ];
    $sheet->getStyle("A1:H{$lastRow}")->applyFromArray($styleArray);
    $sheet->getDefaultRowDimension()->setRowHeight(18);

    // 🔹 Simpan file sementara
    $fileName = 'hasil_kpj_' . date('Ymd_His') . '.xlsx';
    $filePath = public_path('uploads/' . $fileName);

    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($filePath);

    // 🔹 Kembalikan file untuk di-download
    return response()->download($filePath)->deleteFileAfterSend(true);
}

}
