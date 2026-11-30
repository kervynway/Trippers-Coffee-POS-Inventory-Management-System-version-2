<?php

namespace App\Models;

use CodeIgniter\Model;

class RefundModel extends Model
{
    protected $table         = 'refunds';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'refund_no', 'order_id', 'refund_type', 'amount', 'reason', 'status', 'restock',
        'requested_by', 'reviewed_by', 'reviewed_at', 'created_at',
    ];
}
