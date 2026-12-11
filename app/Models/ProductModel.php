<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table         = 'products';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['category_id', 'name', 'slug', 'description', 'image_path', 'base_price', 'addon_selection_mode', 'active', 'track_inventory', 'sort_order', 'created_at'];
}
