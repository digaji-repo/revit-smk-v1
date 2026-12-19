<?php

declare(strict_types=1);

namespace App\Cells;

use CodeIgniter\View\Cells\Cell;

class StatCardCell extends Cell
{
    public string $label = '';
    public string $value = '';
    public string $sub = '';
    public string $icon = 'wallet';
    public string $tone = 'neutral'; // neutral|primary|success|warning|destructive

    public function render(): string
    {
        return view('cells/stat_card', [
            'label' => $this->label,
            'value' => $this->value,
            'sub'   => $this->sub,
            'icon'  => $this->icon,
            'tone'  => $this->tone,
        ]);
    }
}
