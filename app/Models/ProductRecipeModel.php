<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductRecipeModel extends Model
{
    protected $table         = 'product_recipes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['product_id', 'size_id', 'addon_id', 'ingredient_id', 'quantity', 'notes', 'created_at'];
}
