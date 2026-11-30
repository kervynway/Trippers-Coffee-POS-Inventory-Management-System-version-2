<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductSizeModel extends Model
{
    protected $table         = 'product_sizes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['product_id', 'name', 'price_adjustment', 'is_default', 'active', 'sort_order', 'created_at'];
}
