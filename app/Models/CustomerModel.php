<?php

namespace App\Models;

use CodeIgniter\Model;

class CustomerModel extends Model
{
    protected $table         = 'customers';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'name', 'phone', 'email', 'social_handle', 'signature_count',
        'reward_available', 'reward_count', 'active', 'created_at',
    ];
}
