<?php

namespace App\Controllers;

use CodeIgniter\Controller;

abstract class BaseController extends Controller
{
    protected $helpers = ['text'];

    protected function render(string $view, array $data): string
    {
        return view('templates/header', $data)
            . view('templates/sidebar', $data)
            . view($view, $data)
            . view('templates/footer', $data);
    }

    /**
     * Request values can be arrays (?q[]=x); those count as empty.
     */
    protected function str(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    protected function isAsync(): bool
    {
        return $this->request->isAJAX() || strtolower($this->request->getHeaderLine('HX-Request')) === 'true';
    }
}
