<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = ['username', 'full_name', 'email', 'password_hash', 'role', 'active', 'failed_attempts', 'locked_until', 'created_at', 'updated_at'];
    protected $validationRules  = [
        'username'  => 'required|min_length[3]|max_length[50]|is_unique[users.username,id,{id}]',
        'full_name' => 'required|max_length[100]',
        'role'      => 'required|in_list[admin,cashier]',
    ];

    /**
     * Hash plain passwords supplied by the user-management screen.
     */
    protected function beforeInsert(array $data): array
    {
        return $this->hashPassword($data);
    }

    protected function beforeUpdate(array $data): array
    {
        return $this->hashPassword($data);
    }

    private function hashPassword(array $data): array
    {
        if (isset($data['data']['password']) && $data['data']['password'] !== '') {
            $data['data']['password_hash'] = password_hash($data['data']['password'], PASSWORD_DEFAULT);
        }
        unset($data['data']['password']);

        return $data;
    }
}
