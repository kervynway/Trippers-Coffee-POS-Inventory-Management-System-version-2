<?php

namespace App\Models;

use CodeIgniter\Model;

class DailyStockModel extends Model
{
    protected $table         = 'daily_stocks';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['stock_date', 'ingredient_id', 'opening_qty', 'current_qty', 'encoded_by', 'created_at'];
}
