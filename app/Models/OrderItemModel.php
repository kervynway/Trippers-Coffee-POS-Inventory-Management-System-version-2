<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderItemModel extends Model
{
    protected $table         = 'order_items';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'order_id', 'product_id', 'size_id', 'product_name', 'size_name',
        'unit_price', 'quantity', 'line_total', 'notes',
    ];
}
