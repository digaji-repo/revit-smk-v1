<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ExcelImportService;
use CodeIgniter\HTTP\RedirectResponse;

class ExcelImportController extends BaseController
{
    public function index(): string
    {
        $token    = trim((string) $this->request->getGet('token'));
        $analysis = null;
        if ($token !== '' && preg_match('/^[a-f0-9]{32}$/', $token)) {
            $jsonFile = WRITEPATH . "uploads/imports/{$token}.json";
            if (is_file($jsonFile)) {
                $analysis = json_decode((string) file_get_contents($jsonFile), true);
            }
        }

        // Daftar file contoh lokal di folder DATA/ agar bisa langsung diuji pratinjaunya
        $sampleFiles = [];
        $dataDir     = ROOTPATH . 'DATA';
        if (is_dir($dataDir)) {
            foreach (scandir($dataDir) ?: [] as $f) {
                if (preg_match('/\.(xlsx|xls)$/i', $f)) {
                    $sampleFiles[] = $f;
                }
            }
        }

        return $this->render('import/index', [
            'title'       => 'Impor Excel & Rekonsiliasi',
            'token'       => $token,
            'analysis'    => $analysis,
            'sampleFiles' => $sampleFiles,
            'reconcile'   => session()->getFlashdata('reconcile'),
        ]);
    }

    public function preview(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('import.run')) {
            return $r;
        }
        $dir = WRITEPATH . 'uploads/imports';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $sampleName = trim((string) $this->request->getPost('sample_file'));
        $sheetName  = trim((string) $this->request->getPost('sheet_name')) ?: null;
        $token      = bin2hex(random_bytes(16));

        if ($sampleName !== '') {
            $safeBase = basename($sampleName);
            $srcPath  = ROOTPATH . 'DATA' . DIRECTORY_SEPARATOR . $safeBase;
            if (! is_file($srcPath)) {
                return redirect()->back()->with('error', 'File contoh di folder DATA tidak ditemukan.');
            }
            $filePath = $srcPath;
            $origName = $safeBase;
        } else {
            $file = $this->request->getFile('excel_file');
            if (! $file || ! $file->isValid()) {
                return redirect()->back()->with('error', 'Pilih file Excel (.xlsx / .xls) terlebih dahulu.');
            }
            $ext = strtolower($file->getExtension());
            if (! in_array($ext, ['xlsx', 'xls'], true)) {
                return redirect()->back()->with('error', 'Format file harus .xlsx atau .xls.');
            }
            $file->move($dir, "{$token}.{$ext}");
            $filePath = $dir . DIRECTORY_SEPARATOR . "{$token}.{$ext}";
            $origName = $file->getClientName();
        }

        try {
            $analysis = (new ExcelImportService($this->db))->analyze($filePath, $sheetName);
            $analysis['file_name'] = $origName;
            $analysis['file_path'] = $filePath;
            file_put_contents($dir . DIRECTORY_SEPARATOR . "{$token}.json", json_encode($analysis, JSON_UNESCAPED_UNICODE));

            return redirect()->to('/impor?token=' . $token)->with('success', "Pratinjau selesai untuk {$origName} (sheet {$analysis['target_sheet']}). Periksa sebelum menyimpan.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal membaca Excel: ' . $e->getMessage());
        }
    }

    public function switchSheet(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('import.run')) {
            return $r;
        }
        $token = trim((string) $this->request->getPost('token'));
        $sheet = trim((string) $this->request->getPost('sheet_name'));
        $json  = WRITEPATH . "uploads/imports/{$token}.json";
        if (! preg_match('/^[a-f0-9]{32}$/', $token) || ! is_file($json)) {
            return redirect()->to('/impor')->with('error', 'Sesi pratinjau tidak ditemukan.');
        }
        $prev = json_decode((string) file_get_contents($json), true);
        $analysis = (new ExcelImportService($this->db))->analyze($prev['file_path'], $sheet);
        $analysis['file_name'] = $prev['file_name'];
        $analysis['file_path'] = $prev['file_path'];
        file_put_contents($json, json_encode($analysis, JSON_UNESCAPED_UNICODE));

        return redirect()->to('/impor?token=' . $token);
    }

    public function commit(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('import.run')) {
            return $r;
        }
        $token   = trim((string) $this->request->getPost('token'));
        $accType = (string) ($this->request->getPost('account_type') ?: 'CASH');
        $json    = WRITEPATH . "uploads/imports/{$token}.json";
        if (! preg_match('/^[a-f0-9]{32}$/', $token) || ! is_file($json)) {
            return redirect()->to('/impor')->with('error', 'Sesi pratinjau kedaluwarsa. Unggah ulang file Excel.');
        }

        $analysis = json_decode((string) file_get_contents($json), true);
        try {
            $res = (new ExcelImportService($this->db))->commit($analysis, $this->programId(), $accType, (int) $this->currentUser['id']);

            return redirect()->to('/impor')->with('reconcile', $res)->with('success', "Impor selesai: {$res['imported']} baris diposting, {$res['skipped']} dilewati.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
