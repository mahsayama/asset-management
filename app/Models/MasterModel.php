<?php

namespace App\Models;

use CodeIgniter\Model;

abstract class MasterModel extends Model
{
    protected $returnType    = 'object';
    protected $allowedFields = ['nama'];

    public function getAll(): array
    {
        return $this->orderBy('nama', 'ASC')->findAll();
    }

    public function firstOrCreate(string $nama): int
    {
        return (int) ($this->where('nama', $nama)->first()->id ?? $this->insert(['nama' => $nama]));
    }
}
