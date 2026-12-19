<?php

declare(strict_types=1);

namespace App\Cells;

use CodeIgniter\View\Cells\Cell;

class EmptyStateCell extends Cell
{
    public string $title = 'Belum ada data';
    public string $description = 'Data akan tampil di sini setelah ditambahkan.';
    public string $icon = 'layers';
    public string $actionLabel = '';
    public string $actionUrl = '';

    public function render(): string
    {
        return view('cells/empty_state', [
            'title'       => $this->title,
            'description' => $this->description,
            'icon'        => $this->icon,
            'actionLabel' => $this->actionLabel,
            'actionUrl'   => $this->actionUrl,
        ]);
    }
}
