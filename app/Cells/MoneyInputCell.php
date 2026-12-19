<?php

declare(strict_types=1);

namespace App\Cells;

use CodeIgniter\View\Cells\Cell;

class MoneyInputCell extends Cell
{
    public string $name = 'amount';
    public string $label = '';
    public string $value = '';
    public bool $required = false;
    public string $placeholder = '0';
    public string $error = '';
    public string $id = '';

    public function render(): string
    {
        return view('cells/money_input', [
            'name'        => $this->name,
            'label'       => $this->label,
            'value'       => $this->value,
            'required'    => $this->required,
            'placeholder' => $this->placeholder,
            'error'       => $this->error,
            'id'          => $this->id ?: 'money_' . preg_replace('/[^a-z0-9_]/i', '_', $this->name),
        ]);
    }
}
