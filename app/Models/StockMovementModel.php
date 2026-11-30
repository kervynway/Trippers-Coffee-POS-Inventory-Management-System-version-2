<?php

namespace App\Models;

use CodeIgniter\Model;

class StockMovementModel extends Model
{
    protected $table         = 'stock_movements';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'stock_date', 'daily_stock_id', 'ingredient_id', 'movement_type', 'quantity',
        'reference_type', 'reference_id', 'reason', 'user_id', 'user_name', 'created_at',
    ];
}
