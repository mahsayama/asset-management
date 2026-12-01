<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table         = 'users';
    protected $returnType    = 'object';
    protected $useTimestamps = true;
    protected $allowedFields = ['name', 'email', 'password'];

    public function getAll(): array
    {
        return $this->orderBy('name', 'ASC')->findAll();
    }

    public function getByUsernameOrEmail(string $login): ?object
    {
        return $this->where('name', $login)->orWhere('email', $login)->first();
    }
}
