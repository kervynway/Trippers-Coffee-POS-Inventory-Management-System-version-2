<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Central stock engine for daily ingredient stock.
 *
 * Inventory batches are committed atomically. Order finalization can wrap
 * recipe deductions in its existing order transaction.
 */
class InventoryService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Make sure every active ingredient has a row for the requested day.
     * New days inherit the previous recorded day's closing quantity.
     */
    public function ensureDay(string $date, ?int $userId = null): void
    {
        $ingredients = $this->db->table('ingredients')
            ->where('active', 1)
            ->get()
            ->getResultArray();

        foreach ($ingredients as $ingredient) {
            if ($this->findStock($date, (int) $ingredient['id']) !== null) {
                continue;
            }

            $previous = $this->db->table('daily_stocks')
                ->select('current_qty')
                ->where('ingredient_id', $ingredient['id'])
                ->where('stock_date <', $date)
                ->orderBy('stock_date', 'DESC')
                ->get()
                ->getRowArray();
            $openingQty = (float) ($previous['current_qty'] ?? 0);

            $this->db->table('daily_stocks')->insert([
                'stock_date'    => $date,
                'ingredient_id' => $ingredient['id'],
                'opening_qty'   => $openingQty,
                'current_qty'   => $openingQty,
                'encoded_by'    => $userId,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * Save opening counts for multiple ingredients as one atomic operation.
     * Updating an opening count adjusts current stock by the difference, so
     * movements already recorded during the day are preserved.
     */
    public function setOpening(string $date, int $ingredientId, float $openingQty, ?int $userId, string $userName): void
    {
        $this->setOpenings($date, [$ingredientId => $openingQty], $userId, $userName);
    }

    /**
     * @param array<int|string, float|int|string> $quantities Ingredient ID => opening quantity.
     */
    public function setOpenings(string $date, array $quantities, ?int $userId, string $userName): void
    {
        $this->runTransaction(function () use ($date, $quantities, $userId, $userName): void {
            $this->ensureDay($date, $userId);

            foreach ($quantities as $ingredientId => $openingQty) {
                $ingredientId = (int) $ingredientId;
                $openingQty   = (float) $openingQty;
                $stock        = $this->findStock($date, $ingredientId);

                if ($stock === null) {
                    throw new RuntimeException('Daily stock row not found.');
                }
                if ($openingQty < 0) {
                    throw new RuntimeException('Opening stock cannot be below zero.');
                }

                $difference = $openingQty - (float) $stock['opening_qty'];
                $adjustedCurrent = (float) $stock['current_qty'] + $difference;
                if ($adjustedCurrent < -0.0001) {
                    throw new RuntimeException('This opening count would make remaining stock negative. Check the count and recorded movements.');
                }

                $this->db->table('daily_stocks')->where('id', $stock['id'])->update([
                    'opening_qty' => $openingQty,
                    'current_qty' => max(0, $adjustedCurrent),
                    'encoded_by'  => $userId,
                ]);

                if (abs($difference) > 0.0001) {
                    $this->writeMovement(
                        $date,
                        $ingredientId,
                        'adjustment',
                        $difference,
                        'opening_stock',
                        null,
                        'Opening count updated',
                        $userId,
                        $userName
                    );
                }
            }
        });
    }

    /**
     * Manual stock in, spoilage, and inventory corrections.
     */
    public function movement(
        string $date,
        int $ingredientId,
        string $type,
        float $quantity,
        string $reason,
        ?int $userId,
        string $userName
    ): void {
        $this->movementBatch($date, $type, [$ingredientId => $quantity], $reason, $userId, $userName);
    }

    /**
     * Apply one movement type to multiple ingredients atomically.
     *
     * @param array<int|string, float|int|string> $quantities Ingredient ID => quantity.
     */
    public function movementBatch(
        string $date,
        string $type,
        array $quantities,
        string $reason,
        ?int $userId,
        string $userName
    ): void {
        if (! in_array($type, ['in', 'waste', 'adjustment'], true)) {
            throw new RuntimeException('Unsupported movement type.');
        }

        $this->runTransaction(function () use ($date, $type, $quantities, $reason, $userId, $userName): void {
            $this->ensureDay($date, $userId);

            foreach ($quantities as $ingredientId => $quantity) {
                $ingredientId = (int) $ingredientId;
                $quantity     = (float) $quantity;
                if (abs($quantity) <= 0.0001) {
                    continue;
                }

                $stock = $this->findStock($date, $ingredientId);
                if ($stock === null) {
                    throw new RuntimeException('Daily stock row not found.');
                }

                $delta = $type === 'in' ? abs($quantity) : ($type === 'waste' ? -abs($quantity) : $quantity);

                if ($delta < 0 && (float) $stock['current_qty'] + $delta < -0.0001) {
                    throw new RuntimeException('Stock cannot go below zero for ingredient #' . $ingredientId . '.');
                }

                $this->applyDelta((int) $stock['id'], $delta);
                $this->writeMovement($date, $ingredientId, $type, $delta, 'manual', null, $reason, $userId, $userName);
            }
        });
    }

    /**
     * Deduct all recipe requirements for a completed order. Caller must begin
     * the transaction and set the stock_deducted guard first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function deductOrder(int $orderId, string $date, int $userId, string $userName): array
    {
        $this->ensureDay($date, $userId);

        $order = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();
        $requirements = $this->collectRequirements($orderId);

        $deductions = [];
        foreach ($requirements as $ingredientId => $quantity) {
            $stock = $this->findStock($date, $ingredientId);

            if ($stock === null || (float) $stock['current_qty'] < $quantity) {
                $ingredient = $this->db->table('ingredients')->where('id', $ingredientId)->get()->getRowArray();
                throw new RuntimeException('Insufficient stock for ' . ($ingredient['name'] ?? 'ingredient #' . $ingredientId) . '.');
            }

            $this->applyDelta((int) $stock['id'], -$quantity);
            $this->writeMovement(
                $date,
                (int) $ingredientId,
                'out',
                -$quantity,
                'order',
                $orderId,
                'Recipe deduction ' . ($order['order_no'] ?? ('#' . $orderId)),
                $userId,
                $userName
            );

            $deductions[] = ['ingredient_id' => (int) $ingredientId, 'quantity' => $quantity];
        }

        return $deductions;
    }

    /**
     * Return ingredients to stock when an approved void/refund is restocked.
     */
    public function restockOrder(int $orderId, string $date, ?int $userId, string $userName, int $refundId): void
    {
        $this->ensureDay($date, $userId);

        foreach ($this->collectRequirements($orderId) as $ingredientId => $quantity) {
            $stock = $this->findStock($date, $ingredientId);
            if ($stock === null) {
                continue;
            }

            $this->applyDelta((int) $stock['id'], $quantity);
            $this->writeMovement(
                $date,
                (int) $ingredientId,
                'adjustment',
                $quantity,
                'refund',
                $refundId,
                'Restocked from void/refund #' . $refundId,
                $userId,
                $userName
            );
        }
    }

    /**
     * Add up exact recipe quantities for every item and add-on on an order.
     *
     * @return array<int, float>
     */
    private function collectRequirements(int $orderId): array
    {
        $requirements = [];
        $items = $this->db->table('order_items')->where('order_id', $orderId)->get()->getResultArray();

        foreach ($items as $item) {
            $product = $this->db->table('products')
                ->select('track_inventory')
                ->where('id', $item['product_id'])
                ->get()
                ->getRowArray();

            if ($product === null || (int) $product['track_inventory'] === 1) {
                $sizeRows = $this->db->table('product_recipes')
                    ->select('ingredient_id, quantity')
                    ->where('product_id', $item['product_id'])
                    ->where('size_id', $item['size_id'])
                    ->get()
                    ->getResultArray();

                if ($sizeRows === []) {
                    $sizeRows = $this->db->table('product_recipes')
                        ->select('ingredient_id, quantity')
                        ->where('product_id', $item['product_id'])
                        ->where('size_id', null)
                        ->where('addon_id', null)
                        ->get()
                        ->getResultArray();
                }

                foreach ($sizeRows as $row) {
                    $ingredientId = (int) $row['ingredient_id'];
                    $requirements[$ingredientId] = ($requirements[$ingredientId] ?? 0)
                        + ((float) $row['quantity'] * (int) $item['quantity']);
                }
            }

            $addons = $this->db->table('order_item_addons')
                ->where('order_item_id', $item['id'])
                ->get()
                ->getResultArray();

            foreach ($addons as $addon) {
                $addonRows = $this->db->table('product_recipes')
                    ->select('ingredient_id, quantity')
                    ->where('addon_id', $addon['addon_id'])
                    ->where('product_id', $item['product_id'])
                    ->get()
                    ->getResultArray();

                if ($addonRows === []) {
                    $addonRows = $this->db->table('product_recipes')
                        ->select('ingredient_id, quantity')
                        ->where('addon_id', $addon['addon_id'])
                        ->where('product_id', null)
                        ->get()
                        ->getResultArray();
                }

                foreach ($addonRows as $row) {
                    $ingredientId = (int) $row['ingredient_id'];
                    $requirements[$ingredientId] = ($requirements[$ingredientId] ?? 0)
                        + ((float) $row['quantity'] * (int) $addon['quantity']);
                }
            }
        }

        return $requirements;
    }

    private function findStock(string $date, int $ingredientId): ?array
    {
        return $this->db->table('daily_stocks')
            ->where('stock_date', $date)
            ->where('ingredient_id', $ingredientId)
            ->get()
            ->getRowArray();
    }

    private function applyDelta(int $dailyStockId, float $delta): void
    {
        $this->db->table('daily_stocks')
            ->where('id', $dailyStockId)
            ->set('current_qty', 'current_qty + ' . $delta, false)
            ->update();
    }

    private function runTransaction(callable $callback): void
    {
        $this->db->transBegin();

        try {
            $callback();

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Inventory update failed and was rolled back.');
            }

            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    /**
     * @param int|string|null $referenceId
     */
    private function writeMovement(
        string $date,
        int $ingredientId,
        string $type,
        float $quantity,
        string $referenceType,
        $referenceId,
        string $reason,
        ?int $userId,
        string $userName
    ): void {
        $stock = $this->findStock($date, $ingredientId);

        $this->db->table('stock_movements')->insert([
            'stock_date'     => $date,
            'daily_stock_id' => $stock['id'] ?? null,
            'ingredient_id'  => $ingredientId,
            'movement_type'  => $type,
            'quantity'       => $quantity,
            'reference_type' => $referenceType,
            'reference_id'   => $referenceId,
            'reason'         => $reason,
            'user_id'        => $userId,
            'user_name'      => $userName,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
    }
}
