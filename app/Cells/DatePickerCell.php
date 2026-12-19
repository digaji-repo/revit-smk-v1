<?php

declare(strict_types=1);

namespace App\Cells;

use CodeIgniter\View\Cells\Cell;

class DatePickerCell extends Cell
{
    public string $name = 'date';
    public string $label = '';
    public string $value = '';
    public string $min = '';
    public string $max = '';
    public bool $required = false;
    public string $error = '';

    public function render(): string
    {
        return view('cells/date_picker', [
            'name'     => $this->name,
            'label'    => $this->label,
            'value'    => $this->value,
            'min'      => $this->min,
            'max'      => $this->max,
            'required' => $this->required,
            'error'    => $this->error,
        ]);
    }
}
