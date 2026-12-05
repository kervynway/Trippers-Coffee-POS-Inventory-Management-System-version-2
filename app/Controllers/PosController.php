<?php

namespace App\Controllers;

use App\Libraries\LoyaltyProgram;
use RuntimeException;

class PosController extends BaseController
{
    public function index(): string
    {
        $categories = $this->db->table('categories')
            ->where('active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $products = $this->db->table('products')
            ->select('products.*, categories.name AS category_name')
            ->join('categories', 'categories.id = products.category_id')
            ->where('products.active', 1)
            ->orderBy('products.sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $sizes = $this->db->table('product_sizes')
            ->where('active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $productAddonGroups = [];
        foreach ($this->db->table('product_addon_groups')
            ->select('product_addon_groups.id AS group_id, product_addon_groups.product_id, product_addon_groups.name AS group_name, product_addon_groups.selection_mode, addons.id AS addon_id, addons.name AS addon_name, addons.price')
            ->join('product_addons', 'product_addons.group_id = product_addon_groups.id')
            ->join('addons', 'addons.id = product_addons.addon_id')
            ->where('addons.active', 1)
            ->orderBy('product_addon_groups.sort_order', 'ASC')
            ->orderBy('addons.sort_order', 'ASC')
            ->get()->getResultArray() as $row) {
            $productId = (int) $row['product_id'];
            $groupId = (int) $row['group_id'];
            if (! isset($productAddonGroups[$productId][$groupId])) {
                $productAddonGroups[$productId][$groupId] = [
                    'group_id' => $groupId,
                    'group_name' => $row['group_name'],
                    'selection_mode' => $row['selection_mode'],
                    'options' => [],
                ];
            }
            $productAddonGroups[$productId][$groupId]['options'][] = [
                'id' => (int) $row['addon_id'],
                'name' => $row['addon_name'],
                'price' => (float) $row['price'],
            ];
        }
        foreach ($productAddonGroups as $productId => $groups) {
            $productAddonGroups[$productId] = array_values($groups);
        }

        $grouped = [];
        foreach ($products as $product) {
            $grouped[$product['category_id']]['category'] = $product['category_name'];
            $grouped[$product['category_id']]['products'][] = $product;
        }

        return $this->render('pos/index', [
            'groupedProducts' => $grouped,
            'sizes'           => $sizes,
            'productAddonGroups' => $productAddonGroups,
            'discounts'       => $this->db->table('discounts')->where('active', 1)->get()->getResultArray(),
            'activeOrders'    => $this->activeOrderList(),
        ], 'Point of Sale | Trippers Coffee');
    }

    public function orders(): string
    {
        return $this->render('pos/orders', [
            'activeOrders' => $this->activeOrderList(),
            'recentOrders' => $this->db->table('orders')
                ->select('orders.*, customers.name AS loyalty_name')
                ->join('customers', 'customers.id = orders.customer_id', 'left')
                ->whereIn('orders.status', ['completed', 'cancelled'])
                ->orderBy('orders.id', 'DESC')
                ->limit(40)
                ->get()
                ->getResultArray(),
        ], 'Order Queue | Trippers Coffee');
    }

    public function show($id)
    {
        $order = $this->orderWithCustomer((int) $id);
        if ($order === null) {
            return $this->json(['ok' => false, 'message' => 'Order not found.'], 404);
        }

        $order['items'] = $this->itemsFor((int) $id);

        return $this->json(['ok' => true, 'order' => $order]);
    }

    public function store()
    {
        try {
            $shift = $this->requireActiveShift();
            $cart  = $this->parseCart();

            if ($cart === []) {
                throw new RuntimeException('Add at least one drink to the order.');
            }

            $payload   = $this->payload();
            $customer  = $this->resolveCustomer($payload);
            $pricing   = $this->buildPricing(
                $cart,
                $payload,
                $customer,
                $this->deliveryFee($payload)
            );

            $this->db->transStart();

            $orderId   = $this->insertOrder($shift, $payload, $customer, $pricing);
            $orderNo   = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray()['order_no'];

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Could not save the order.');
            }

            log_trippers_activity('Created order', 'POS', $orderNo . ' saved as ' . strtoupper($payload['status'] ?? 'pending'));

            return $this->json([
                'ok'       => true,
                'order_id' => $orderId,
                'order_no' => $orderNo,
                'total'    => $pricing['total'],
            ]);
        } catch (\Throwable $exception) {
            $this->safeRollback();

            return $this->json(['ok' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function update($id)
    {
        $orderId = (int) $id;

        try {
            $order = $this->db->table('orders')
                ->where('id', $orderId)
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->get()
                ->getRowArray();

            if ($order === null) {
                throw new RuntimeException('Only active orders can be edited.');
            }

            $cart    = $this->parseCart();
            if ($cart === []) {
                throw new RuntimeException('An order must contain at least one drink.');
            }

            $payload  = $this->payload();
            $customer = $this->resolveCustomer($payload);
            $pricing  = $this->buildPricing($cart, $payload, $customer, $this->deliveryFee($payload));

            $this->db->transStart();

            $this->db->table('orders')->where('id', $orderId)->update([
                'order_type'      => $payload['order_type'] ?? $order['order_type'],
                'customer_id'     => $customer['id'] ?? null,
                'customer_name'   => $payload['customer_name'] ?? ($customer['name'] ?? null),
                'customer_phone'  => $payload['customer_phone'] ?? ($customer['phone'] ?? null),
                'delivery_address'=> $payload['delivery_address'] ?? ($order['delivery_address'] ?? null),
                'social_handle'   => $payload['social_handle'] ?? ($customer['social_handle'] ?? null),
                'subtotal'        => $pricing['subtotal'],
                'discount_id'     => $pricing['discount_id'],
                'discount_amount' => $pricing['discount_amount'],
                'loyalty_discount'=> $pricing['loyalty_discount'],
                'delivery_fee'    => $pricing['delivery_fee'],
                'total'           => $pricing['total'],
                'notes'           => $payload['notes'] ?? ($order['notes'] ?? null),
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);

            $this->replaceItems($orderId, $pricing['items']);

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Could not update the order.');
            }

            log_trippers_activity('Edited order', 'POS', 'Order #' . $orderId . ' items updated before completion');

            return $this->json(['ok' => true, 'message' => 'Order updated.', 'total' => $pricing['total']]);
        } catch (\Throwable $exception) {
            $this->safeRollback();

            return $this->json(['ok' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function status($id)
    {
        try {
            $status = strtolower((string) $this->input('status'));
            if (! in_array($status, ['pending', 'preparing', 'ready'], true)) {
                throw new RuntimeException('Unknown order status.');
            }

            $order = $this->db->table('orders')
                ->select('status')
                ->where('id', (int) $id)
                ->whereIn('status', ['pending', 'preparing', 'ready'])
                ->get()
                ->getRowArray();

            if ($order === null) {
                throw new RuntimeException('Order is no longer active.');
            }

            $allowedNext = [
                'pending'   => ['pending', 'preparing', 'ready'],
                'preparing' => ['preparing', 'ready'],
                'ready'     => ['ready'],
            ];
            if (! in_array($status, $allowedNext[$order['status']], true)) {
                throw new RuntimeException('Orders cannot move back to an earlier status.');
            }

            if ($status === $order['status']) {
                return $this->json(['ok' => true, 'status' => $status]);
            }

            $this->db->table('orders')->where('id', (int) $id)
                ->where('status', $order['status'])
                ->update([
                    'status'     => $status,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            if ($this->db->affectedRows() === 0) {
                throw new RuntimeException('Order status changed. Refresh the queue and try again.');
            }

            log_trippers_activity('Status changed', 'POS', 'Order #' . (int) $id . ' moved to ' . $status);

            return $this->json(['ok' => true, 'status' => $status]);
        } catch (\Throwable $exception) {
            return $this->json(['ok' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function finalize($id)
    {
        $orderId = (int) $id;

        try {
            $order = $this->orderWithCustomer($orderId);
            if ($order === null) {
                throw new RuntimeException('Order not found.');
            }
            if ($order['status'] === 'completed') {
                return $this->json(['ok' => true, 'message' => 'Order was already finalized.', 'already' => true]);
            }
            if ($order['status'] === 'cancelled') {
                throw new RuntimeException('Cancelled orders cannot be finalized.');
            }

            $shift = $this->requireActiveShift();
            $payload = $this->payload();
            $method  = strtolower((string) ($payload['payment_method'] ?? ''));

            if (! in_array($method, ['cash', 'gcash', 'card', 'maya'], true)) {
                throw new RuntimeException('Choose Cash, GCash, Card, or Maya.');
            }

            $tendered = (float) ($payload['amount_tendered'] ?? $order['total']);
            $reference = trim((string) ($payload['payment_reference'] ?? ''));

            if ($method === 'cash' && $tendered < (float) $order['total']) {
                throw new RuntimeException('Cash tendered is less than the order total.');
            }
            if ($method !== 'cash' && $reference === '') {
                throw new RuntimeException('A payment reference number is required.');
            }

            $change = $method === 'cash' ? $tendered - (float) $order['total'] : 0;

            $this->db->transStart();

            // The guard is flipped in the same transaction as the deductions.
            $this->db->table('orders')
                ->where('id', $orderId)
                ->where('stock_deducted', 0)
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->update([
                    'status'           => 'completed',
                    'shift_id'         => $shift['id'],
                    'payment_method'   => $method,
                    'payment_reference'=> $method === 'cash' ? null : $reference,
                    'amount_tendered'  => $method === 'cash' ? $tendered : (float) $order['total'],
                    'change_amount'    => $change,
                    'stock_deducted'   => 1,
                    'completed_at'     => date('Y-m-d H:i:s'),
                    'updated_at'       => date('Y-m-d H:i:s'),
                    'payment_failure_reason' => null,
                ]);

            if ($this->db->affectedRows() === 0) {
                throw new RuntimeException('This order was already finalized in another request.');
            }

            $this->inventory->deductOrder(
                $orderId,
                date('Y-m-d'),
                $this->currentUserId(),
                $this->currentUserName()
            );

            $this->awardLoyalty($order);

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Finalization failed and was rolled back.');
            }

            log_trippers_activity('Completed order', 'POS', $order['order_no'] . ' paid via ' . strtoupper($method));

            return $this->json([
                'ok'       => true,
                'order_id' => $orderId,
                'order_no' => $order['order_no'],
                'receipt_url' => site_url('pos/receipt/' . $orderId),
            ]);
        } catch (\Throwable $exception) {
            $this->safeRollback();
            $this->recordPaymentFailure($orderId, $exception->getMessage());

            return $this->json(['ok' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function cancel($id)
    {
        try {
            $reason = trim((string) $this->input('reason'));
            if ($reason === '') {
                throw new RuntimeException('A cancellation reason is required.');
            }

            $updated = $this->db->table('orders')
                ->where('id', (int) $id)
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->update([
                    'status'             => 'cancelled',
                    'cancellation_reason'=> $reason,
                    'cancelled_at'       => date('Y-m-d H:i:s'),
                    'updated_at'         => date('Y-m-d H:i:s'),
                ]);

            if ($this->db->affectedRows() === 0) {
                throw new RuntimeException('Only active orders can be cancelled.');
            }

            log_trippers_activity('Cancelled order', 'POS', 'Order #' . (int) $id . ': ' . $reason);

            return $this->json(['ok' => true, 'message' => 'Order cancelled without stock changes.']);
        } catch (\Throwable $exception) {
            return $this->json(['ok' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function receipt($id): string
    {
        $order = $this->orderWithCustomer((int) $id);
        if ($order === null || $order['status'] !== 'completed') {
            show_404();
        }

        return $this->standalone('pos/receipt', [
            'order' => $order,
            'items' => $this->itemsFor((int) $id),
        ], 'E-Receipt ' . $order['order_no']);
    }

    private function activeOrderList(): array
    {
        return $this->db->table('orders')
            ->select('orders.*, customers.name AS loyalty_name')
            ->join('customers', 'customers.id = orders.customer_id', 'left')
            ->whereIn('orders.status', ['pending', 'preparing', 'ready'])
            ->orderBy('orders.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function recordPaymentFailure(int $orderId, string $reason): void
    {
        if ($orderId < 1) {
            return;
        }

        $this->db->table('orders')
            ->where('id', $orderId)
            ->whereIn('status', ['pending', 'preparing', 'ready'])
            ->update([
                'payment_failure_reason' => substr($reason, 0, 255),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function jsonBody(): ?array
    {
        $contentType = strtolower($this->request->getHeaderLine('Content-Type'));
        if (! str_contains($contentType, 'application/json')) {
            return null;
        }

        return $this->request->getJSON(true);
    }

    /**
     * Accept either a JSON body or a form field containing JSON cart data.
     */
    private function parseCart(): array
    {
        $body = $this->jsonBody();
        if (! is_array($body)) {
            $decoded = json_decode((string) $this->request->getPost('items'), true);
            $body    = is_array($decoded) ? $decoded : [];
        }

        $cart = $body['items'] ?? $body;
        if (! is_array($cart)) {
            return [];
        }

        $clean = [];
        foreach ($cart as $item) {
            if (! is_array($item) || empty($item['product_id']) || empty($item['size_id'])) {
                continue;
            }

            $addons = $item['addons'] ?? [];
            if (is_string($addons)) {
                $addons = json_decode($addons, true) ?: [];
            }

            $clean[] = [
                'product_id' => (int) $item['product_id'],
                'size_id'    => (int) $item['size_id'],
                'quantity'   => max(1, (int) ($item['quantity'] ?? 1)),
                'addons'     => array_values(array_filter(array_map('intval', (array) $addons))),
                'notes'      => trim((string) ($item['notes'] ?? '')),
            ];
        }

        return $clean;
    }

    /**
     * Read a field from either JSON or form-encoded requests.
     */
    private function input(string $key, $default = null)
    {
        $body = $this->jsonBody();
        if (is_array($body) && array_key_exists($key, $body)) {
            return $body[$key];
        }

        return $this->request->getPost($key) ?? $default;
    }

    private function payload(): array
    {
        return [
            'order_type'      => strtolower((string) ($this->input('order_type', 'dine_in') ?? 'dine_in')),
            'customer_id'     => $this->input('customer_id'),
            'customer_name'   => trim((string) ($this->input('customer_name') ?? '')),
            'customer_phone'  => trim((string) ($this->input('customer_phone') ?? '')),
            'delivery_address'=> trim((string) ($this->input('delivery_address') ?? '')),
            'social_handle'   => trim((string) ($this->input('social_handle') ?? '')),
            'discount_code'   => trim((string) ($this->input('discount_code') ?? '')),
            'id_verified'     => filter_var($this->input('id_verified', false), FILTER_VALIDATE_BOOLEAN),
            'notes'           => trim((string) ($this->input('notes') ?? '')),
            'status'          => strtolower((string) ($this->input('status', 'pending') ?? 'pending')),
            'payment_method'  => $this->input('payment_method'),
            'payment_reference'=> $this->input('payment_reference'),
            'amount_tendered' => $this->input('amount_tendered'),
        ];
    }

    private function deliveryFee(array $payload): float
    {
        if ($payload['order_type'] !== 'delivery') {
            return 0.0;
        }

        return max(0, (float) ($this->input('delivery_fee', 0) ?? 0));
    }

    private function resolveCustomer(array $payload): ?array
    {
        if (! empty($payload['customer_id'])) {
            return $this->db->table('customers')->where('id', (int) $payload['customer_id'])->get()->getRowArray();
        }

        $search = $payload['customer_phone'] !== '' ? $payload['customer_phone'] : ltrim($payload['social_handle'], '@');
        if ($search === '') {
            return null;
        }

        return $this->db->table('customers')
            ->groupStart()
                ->where('phone', $search)
                ->where('social_handle', $payload['social_handle'])
            ->groupEnd()
            ->where('active', 1)
            ->limit(1)
            ->get()
            ->getRowArray();
    }

    /**
     * Price an order from current catalog data. Nothing here trusts client prices.
     *
     * @param array<int, array<string, mixed>> $cart
     * @param array<string, mixed>             $payload
     * @return array<string, mixed>
     */
    private function buildPricing(array $cart, array $payload, ?array $customer, float $deliveryFee): array
    {
        $items    = [];
        $subtotal = 0.0;
        $maxLine  = 0.0;

        foreach ($cart as $line) {
            $product = $this->db->table('products')
                ->where('id', $line['product_id'])->where('active', 1)->get()->getRowArray();
            $size = $this->db->table('product_sizes')
                ->where('id', $line['size_id'])->where('product_id', $line['product_id'])
                ->where('active', 1)->get()->getRowArray();

            if ($product === null || $size === null) {
                throw new RuntimeException('A selected drink or size is no longer available.');
            }

            $unitPrice = (float) $product['base_price'] + (float) $size['price_adjustment'];
            $addons    = [];
            $addonTotal = 0.0;

            $groups = $this->db->table('product_addon_groups')
                ->select('product_addon_groups.id, product_addon_groups.name, product_addon_groups.selection_mode, product_addons.addon_id')
                ->join('product_addons', 'product_addons.group_id = product_addon_groups.id')
                ->join('addons', 'addons.id = product_addons.addon_id')
                ->where('product_addon_groups.product_id', $product['id'])
                ->where('addons.active', 1)
                ->get()->getResultArray();
            $availableAddonIds = [];
            $groupModes = [];
            $groupNames = [];
            $addonGroupIds = [];
            foreach ($groups as $group) {
                $groupId = (int) $group['id'];
                $addonId = (int) $group['addon_id'];
                $availableAddonIds[] = $addonId;
                $groupModes[$groupId] = $group['selection_mode'];
                $groupNames[$groupId] = $group['name'];
                $addonGroupIds[$addonId] = $groupId;
            }
            $selectedAddonIds = array_values(array_unique($line['addons']));
            if (array_diff($selectedAddonIds, $availableAddonIds) !== []) {
                throw new RuntimeException('One of the selected add-ons is not available for this drink.');
            }
            foreach ($groupModes as $groupId => $mode) {
                $selectedInGroup = array_filter($selectedAddonIds, static fn ($addonId) => ($addonGroupIds[$addonId] ?? null) === $groupId);
                if ($mode === 'single_required' && count($selectedInGroup) !== 1) {
                    throw new RuntimeException('Choose one option from ' . $groupNames[$groupId] . ' for ' . $product['name'] . '.');
                }
            }

            foreach ($selectedAddonIds as $addonId) {
                $addon = $this->db->table('addons')->where('id', $addonId)->where('active', 1)->get()->getRowArray();
                if ($addon === null) {
                    continue;
                }
                $addons[] = [
                    'addon_id'   => (int) $addon['id'],
                    'addon_name' => $addon['name'],
                    'price'      => (float) $addon['price'],
                    'quantity'   => $line['quantity'],
                ];
                $addonTotal += (float) $addon['price'] * $line['quantity'];
            }

            $lineTotal = ($unitPrice * $line['quantity']) + $addonTotal;
            $maxLine   = max($maxLine, $unitPrice);

            $items[] = [
                'product_id'  => (int) $product['id'],
                'size_id'     => (int) $size['id'],
                'product_name'=> $product['name'],
                'size_name'   => $size['name'],
                'unit_price'  => $unitPrice,
                'quantity'    => $line['quantity'],
                'line_total'  => $lineTotal,
                'notes'       => $line['notes'],
                'addons'      => $addons,
            ];

            $subtotal += $lineTotal;
        }

        $discountId     = null;
        $discountAmount = 0.0;
        if ($payload['discount_code'] !== '') {
            $discount = $this->db->table('discounts')
                ->where('code', strtoupper($payload['discount_code']))
                ->where('active', 1)
                ->get()
                ->getRowArray();

            if ($discount === null) {
                throw new RuntimeException('Promo code not found.');
            }
            if ((int) $discount['requires_id'] === 1 && ! $payload['id_verified']) {
                throw new RuntimeException('This discount requires ID verification.');
            }

            $discountId = (int) $discount['id'];
            $discountAmount = $discount['discount_type'] === 'percent'
                ? $subtotal * ((float) $discount['value'] / 100)
                : min($subtotal, (float) $discount['value']);
        }

        $loyaltyDiscount = 0.0;
        if (LoyaltyProgram::hasAvailableReward($customer)) {
            $loyaltyDiscount = $maxLine;
        }

        $discountAmount  = min($subtotal, $discountAmount);
        $loyaltyDiscount = min(max(0, $subtotal - $discountAmount), $loyaltyDiscount);
        $total           = max(0, $subtotal - $discountAmount - $loyaltyDiscount + $deliveryFee);

        return [
            'items'            => $items,
            'subtotal'         => $subtotal,
            'discount_id'      => $discountId,
            'discount_amount'  => $discountAmount,
            'loyalty_discount' => $loyaltyDiscount,
            'delivery_fee'     => $deliveryFee,
            'total'            => $total,
        ];
    }

    private function insertOrder(array $shift, array $payload, ?array $customer, array $pricing): int
    {
        $status = in_array($payload['status'], ['pending', 'preparing', 'ready'], true)
            ? $payload['status']
            : 'pending';

        $data = [
            'order_no'        => $this->nextOrderNo(),
            'order_type'      => in_array($payload['order_type'], ['dine_in', 'takeout', 'delivery', 'walk_in'], true) ? $payload['order_type'] : 'dine_in',
            'customer_id'     => $customer['id'] ?? null,
            'customer_name'   => $payload['customer_name'] !== '' ? $payload['customer_name'] : ($customer['name'] ?? 'Walk-in Customer'),
            'customer_phone'  => $payload['customer_phone'] !== '' ? $payload['customer_phone'] : ($customer['phone'] ?? null),
            'delivery_address'=> $payload['delivery_address'] !== '' ? $payload['delivery_address'] : null,
            'social_handle'   => $payload['social_handle'] !== '' ? $payload['social_handle'] : ($customer['social_handle'] ?? null),
            'cashier_id'      => $this->currentUserId(),
            'shift_id'        => $shift['id'],
            'status'          => $status,
            'subtotal'        => $pricing['subtotal'],
            'discount_id'     => $pricing['discount_id'],
            'discount_amount' => $pricing['discount_amount'],
            'loyalty_discount'=> $pricing['loyalty_discount'],
            'delivery_fee'    => $pricing['delivery_fee'],
            'total'           => $pricing['total'],
            'notes'           => $payload['notes'] !== '' ? $payload['notes'] : null,
            'created_at'      => date('Y-m-d H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        $this->db->table('orders')->insert($data);
        $orderId = (int) $this->db->insertID();
        $this->replaceItems($orderId, $pricing['items']);

        return $orderId;
    }

    /**
     * Replace order lines while the order is still active, so no stock has
     * been deducted yet and totals stay internally consistent.
     *
     * @param array<int, array<string, mixed>> $items
     */
    private function replaceItems(int $orderId, array $items): void
    {
        $oldItems = $this->db->table('order_items')->select('id')->where('order_id', $orderId)->get()->getResultArray();
        if ($oldItems !== []) {
            $ids = array_column($oldItems, 'id');
            $this->db->table('order_item_addons')->whereIn('order_item_id', $ids)->delete();
            $this->db->table('order_items')->whereIn('id', $ids)->delete();
        }

        foreach ($items as $item) {
            $this->db->table('order_items')->insert([
                'order_id'    => $orderId,
                'product_id'  => $item['product_id'],
                'size_id'     => $item['size_id'],
                'product_name'=> $item['product_name'],
                'size_name'   => $item['size_name'],
                'unit_price'  => $item['unit_price'],
                'quantity'    => $item['quantity'],
                'line_total'  => $item['line_total'],
                'notes'       => $item['notes'] !== '' ? $item['notes'] : null,
            ]);

            $itemId = (int) $this->db->insertID();
            foreach ($item['addons'] as $addon) {
                $this->db->table('order_item_addons')->insert([
                    'order_item_id' => $itemId,
                    'addon_id'      => $addon['addon_id'],
                    'addon_name'    => $addon['addon_name'],
                    'price'         => $addon['price'],
                    'quantity'      => $addon['quantity'],
                ]);
            }
        }
    }

    /**
     * Stamp the loyalty card and handle the five-signature reward in the
     * same finalize transaction as the stock deductions.
     */
    private function awardLoyalty(array $order): void
    {
        if (empty($order['customer_id'])) {
            return;
        }

        $customer = $this->db->table('customers')->where('id', $order['customer_id'])->get()->getRowArray();
        if ($customer === null) {
            return;
        }

        $progress = LoyaltyProgram::completeOrder($customer, (string) $order['order_no']);

        $this->db->table('customers')->where('id', $customer['id'])->update([
            'signature_count'  => $progress['signature_count'],
            'reward_available' => $progress['reward_available'],
            'reward_count'     => $progress['reward_count'],
        ]);

        $this->db->table('loyalty_events')->insert([
            'customer_id'    => $customer['id'],
            'order_id'       => $order['id'],
            'stamps_awarded' => 1,
            'reward_unlocked'=> $progress['reward_unlocked'] ? 1 : 0,
            'note'           => $progress['note'],
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    private function orderWithCustomer(int $id): ?array
    {
        return $this->db->table('orders')
            ->select('orders.*, customers.name AS loyalty_name, customers.signature_count, customers.reward_available')
            ->join('customers', 'customers.id = orders.customer_id', 'left')
            ->where('orders.id', $id)
            ->get()
            ->getRowArray();
    }

    private function itemsFor(int $orderId): array
    {
        $items = $this->db->table('order_items')->where('order_id', $orderId)->orderBy('id', 'ASC')->get()->getResultArray();

        foreach ($items as &$item) {
            $item['addons'] = $this->db->table('order_item_addons')
                ->where('order_item_id', $item['id'])
                ->get()
                ->getResultArray();
        }

        return $items;
    }

    private function nextOrderNo(): string
    {
        $prefix = 'TRP-' . date('Ymd') . '-';
        $last   = $this->db->table('orders')
            ->select('order_no')
            ->like('order_no', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $number = $last === null ? 1 : ((int) substr($last['order_no'], strlen($prefix)) + 1);

        do {
            $candidate = $prefix . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
            $exists    = $this->db->table('orders')->where('order_no', $candidate)->countAllResults() > 0;
            $number++;
        } while ($exists);

        return $candidate;
    }

    private function safeRollback(): void
    {
        try {
            if ($this->db->transStatus() !== false) {
                $this->db->transRollback();
            }
        } catch (\Throwable $exception) {
            log_message('error', 'POS rollback failed: ' . $exception->getMessage());
        }
    }
}
