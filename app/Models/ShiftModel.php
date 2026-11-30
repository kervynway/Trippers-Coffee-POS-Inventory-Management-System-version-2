<?php

namespace App\Models;

use CodeIgniter\Model;

class ShiftModel extends Model
{
    protected $table         = 'shifts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'cashier_id', 'cashier_name', 'opened_at', 'closed_at', 'opening_float', 'closing_count',
        'expected_cash', 'variance', 'order_count', 'sales_total', 'status', 'notes', 'created_at',
    ];
}
