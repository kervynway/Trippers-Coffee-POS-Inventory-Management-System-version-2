<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    protected $table         = 'orders';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'order_no', 'order_type', 'customer_id', 'customer_name', 'customer_phone', 'delivery_address',
        'social_handle', 'cashier_id', 'shift_id', 'status', 'subtotal', 'discount_id', 'discount_amount',
        'loyalty_discount', 'delivery_fee', 'total', 'payment_method', 'payment_reference',
        'amount_tendered', 'change_amount', 'notes', 'stock_deducted', 'cancellation_reason', 'payment_failure_reason',
        'completed_at', 'cancelled_at', 'created_at', 'updated_at',
    ];
}
