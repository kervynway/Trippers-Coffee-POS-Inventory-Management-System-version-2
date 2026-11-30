<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table         = 'products';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['category_id', 'name', 'slug', 'description', 'image_path', 'base_price', 'active', 'sort_order', 'created_at'];
}
