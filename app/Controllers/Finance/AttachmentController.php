<?php

declare(strict_types=1);

namespace App\Controllers\Finance;

use App\Controllers\BaseController;
use App\Services\AttachmentService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class AttachmentController extends BaseController
{
    public function upload(int $txnId): RedirectResponse
    {
        if ($r = $this->denyIfCannot('finance.write')) {
            return $r;
        }
        $txn = $this->db->table('transactions')->where(['id' => $txnId, 'program_id' => $this->programId()])->get()->getRowArray();
        if (! $txn) {
            return redirect()->back()->with('error', 'Transaksi tidak ditemukan.');
        }

        $file = $this->request->getFile('file');
        if (! $file) {
            return redirect()->back()->with('error', 'Pilih file bukti terlebih dahulu.');
        }

        try {
            (new AttachmentService())->store('transaction', $txnId, $file, (int) $this->currentUser['id']);

            return redirect()->back()->with('success', 'Lampiran bukti berhasil diunggah.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function download(int $id): ResponseInterface
    {
        $att = $this->db->table('attachments')->where('id', $id)->get()->getRowArray();
        if (! $att) {
            throw PageNotFoundException::forPageNotFound('Lampiran tidak ditemukan.');
        }
        if ($att['entity_type'] === 'transaction') {
            $exists = $this->db->table('transactions')->where(['id' => (int) $att['entity_id'], 'program_id' => $this->programId()])->countAllResults() > 0;
            if (! $exists) {
                throw PageNotFoundException::forPageNotFound('Lampiran tidak ditemukan pada program aktif.');
            }
        }

        $fullPath = WRITEPATH . $att['file_path'];
        if (! is_file($fullPath)) {
            throw PageNotFoundException::forPageNotFound('File fisik lampiran tidak ditemukan.');
        }

        return $this->response
            ->setHeader('Content-Type', (string) ($att['mime'] ?: 'application/octet-stream'))
            ->setHeader('Content-Disposition', 'inline; filename="' . basename((string) ($att['original_name'] ?: $att['file_path'])) . '"')
            ->setBody((string) file_get_contents($fullPath));
    }
}
