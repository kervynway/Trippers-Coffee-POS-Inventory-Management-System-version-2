<?php

namespace App\Models;

use CodeIgniter\Model;

class LoyaltyEventModel extends Model
{
    protected $table         = 'loyalty_events';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['customer_id', 'order_id', 'stamps_awarded', 'reward_unlocked', 'note', 'created_at'];
}
