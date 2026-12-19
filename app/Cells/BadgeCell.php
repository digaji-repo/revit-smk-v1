<?php

declare(strict_types=1);

namespace App\Cells;

use CodeIgniter\View\Cells\Cell;

class BadgeCell extends Cell
{
    public string $status = 'neutral';
    public string $label = '';

    public function render(): string
    {
        $map = [
            'posted'      => ['badge-success', 'Posted'],
            'open'        => ['badge-success', 'Terbuka'],
            'received'    => ['badge-success', 'Cair'],
            'deposited'   => ['badge-success', 'Disetor'],
            'active'      => ['badge-success', 'Aktif'],
            'draft'       => ['badge-warning', 'Draft'],
            'planned'     => ['badge-neutral', 'Rencana'],
            'closed'      => ['badge-destructive', 'Tertutup'],
            'inactive'    => ['badge-neutral', 'Nonaktif'],
            'overridden'  => ['badge-warning', 'Override Manual'],
            'confirm'     => ['badge-warning', 'Perlu Konfirmasi'],
            'info'        => ['badge-primary', $this->label ?: 'Info'],
            'success'     => ['badge-success', $this->label ?: 'Sukses'],
            'warning'     => ['badge-warning', $this->label ?: 'Peringatan'],
            'destructive' => ['badge-destructive', $this->label ?: 'Bahaya'],
            'neutral'     => ['badge-neutral', $this->label ?: '-'],
        ];
        [$cls, $defaultLabel] = $map[$this->status] ?? ['badge-neutral', $this->status];
        $text = $this->label !== '' ? $this->label : $defaultLabel;

        return sprintf('<span class="badge %s">%s</span>', esc($cls, 'attr'), esc($text));
    }
}
