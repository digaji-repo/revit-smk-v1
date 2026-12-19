<?php

declare(strict_types=1);

namespace App\Cells;

use CodeIgniter\View\Cells\Cell;

class AlertCell extends Cell
{
    public string $type = 'info'; // info|success|warning|destructive
    public string $title = '';
    public string $message = '';
    public bool $dismissible = true;

    public function render(): string
    {
        return view('cells/alert', [
            'type'        => $this->type,
            'title'       => $this->title,
            'message'     => $this->message,
            'dismissible' => $this->dismissible,
        ]);
    }
}
