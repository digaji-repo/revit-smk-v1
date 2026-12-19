<?php

declare(strict_types=1);

namespace App\Controllers;

class UiGalleryController extends BaseController
{
    public function index(): string
    {
        return $this->render('ui/gallery', [
            'title' => 'Galeri Komponen UI Kit',
        ]);
    }
}
