<?php

namespace App\Controllers;

use Config\Services;

class InventoryController extends BaseController
{
    public function index(): string
    {
        $date = $this->requestedDate();
        $this->inventory->ensureDay($date, $this->currentUserId(), $this->currentUserName());

        $stock = $this->db->table('daily_stocks')
            ->select('daily_stocks.*, ingredients.name, ingredients.unit, ingredients.low_stock_threshold')
            ->join('ingredients', 'ingredients.id = daily_stocks.ingredient_id')
            ->where('daily_stocks.stock_date', $date)
            ->orderBy('ingredients.name', 'ASC')
            ->get()
            ->getResultArray();

        return $this->render('inventory/index', [
            'date'       => $date,
            'today'      => date('Y-m-d'),
            'stock'      => $stock,
            'ingredients'=> $this->db->table('ingredients')->where('active', 1)->orderBy('name', 'ASC')->get()->getResultArray(),
            'movements'  => $this->db->table('stock_movements')
                ->select('stock_movements.*, ingredients.name AS ingredient_name, ingredients.unit')
                ->join('ingredients', 'ingredients.id = stock_movements.ingredient_id')
                ->where('stock_movements.stock_date', $date)
                ->orderBy('stock_movements.id', 'DESC')
                ->limit(20)
                ->get()
                ->getResultArray(),
        ], 'Inventory | Trippers Coffee');
    }

    public function saveOpening()
    {
        $validation = Services::validation();
        $validation->setRules([
            'date' => 'required|valid_date[Y-m-d]',
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        if ((string) $this->request->getPost('date') > date('Y-m-d')) {
            return redirect()->back()->with('error', 'Inventory records cannot be entered for a future date.');
        }

        $quantities = $this->postedQuantities('opening_qty', false);
        if ($quantities === null || $quantities === []) {
            return redirect()->back()->withInput()->with('error', 'Enter a valid opening amount for every ingredient.');
        }

        try {
            $this->inventory->setOpenings(
                (string) $this->request->getPost('date'),
                $quantities,
                $this->currentUserId(),
                $this->currentUserName()
            );

            log_trippers_activity('Encoded opening stock', 'Inventory', count($quantities) . ' ingredients for ' . (string) $this->request->getPost('date'));
            return redirect()->back()->with('success', 'Opening stock saved for all ingredients.');
        } catch (\Throwable $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    public function movement()
    {
        $validation = Services::validation();
        $validation->setRules([
            'date'          => 'required|valid_date[Y-m-d]',
            'movement_type' => 'required|in_list[in,waste,adjustment]',
            'reason'        => 'required|max_length[255]',
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        if ((string) $this->request->getPost('date') > date('Y-m-d')) {
            return redirect()->back()->with('error', 'Inventory records cannot be entered for a future date.');
        }

        $quantities = $this->postedQuantities('quantity', true);
        if ($quantities === null || $quantities === [] || array_filter($quantities, static fn ($quantity) => abs($quantity) > 0.0001) === []) {
            return redirect()->back()->withInput()->with('error', 'Enter a quantity for at least one ingredient.');
        }

        try {
            $this->inventory->movementBatch(
                (string) $this->request->getPost('date'),
                (string) $this->request->getPost('movement_type'),
                $quantities,
                (string) $this->request->getPost('reason'),
                $this->currentUserId(),
                $this->currentUserName()
            );

            log_trippers_activity(
                'Stock movement',
                'Inventory',
                ucfirst((string) $this->request->getPost('movement_type')) . ' for ' . count($quantities) . ' ingredients'
            );

            return redirect()->back()->with('success', 'Stock movement recorded for all entered ingredients.');
        } catch (\Throwable $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    public function movements(): string
    {
        $date = $this->requestedDate();

        $builder = $this->db->table('stock_movements')
            ->select('stock_movements.*, ingredients.name AS ingredient_name, ingredients.unit, users.full_name AS encoded_by_name')
            ->join('ingredients', 'ingredients.id = stock_movements.ingredient_id')
            ->join('users', 'users.id = stock_movements.user_id', 'left')
            ->where('stock_movements.stock_date', $date);

        $type = (string) $this->request->getGet('type');
        if (in_array($type, ['in', 'out', 'waste', 'adjustment'], true)) {
            $builder->where('stock_movements.movement_type', $type);
        }

        return $this->render('inventory/movements', [
            'date'      => $date,
            'today'     => date('Y-m-d'),
            'type'      => $type,
            'movements' => $builder->orderBy('stock_movements.id', 'DESC')->limit(200)->get()->getResultArray(),
        ], 'Stock Movements | Trippers Coffee');
    }

    private function requestedDate(): string
    {
        $date = (string) ($this->request->getGet('date') ?? date('Y-m-d'));
        $today = date('Y-m-d');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))
            || $date > $today) {
            return $today;
        }

        return $date;
    }

    /**
     * @return array<int, float>|null Ingredient ID => quantity, or null when invalid.
     */
    private function postedQuantities(string $field, bool $allowBlank): ?array
    {
        $posted = $this->request->getPost($field);
        if (! is_array($posted) || $posted === []) {
            return null;
        }

        $quantities = [];
        foreach ($posted as $ingredientId => $rawQuantity) {
            if (! ctype_digit((string) $ingredientId) || (int) $ingredientId < 1 || ! is_scalar($rawQuantity)) {
                return null;
            }

            $rawQuantity = trim((string) $rawQuantity);
            if ($rawQuantity === '' && $allowBlank) {
                continue;
            }
            if (! preg_match('/^-?\d+(?:\.\d{1,3})?$/', $rawQuantity)) {
                return null;
            }

            $quantity = (float) $rawQuantity;
            if (! $allowBlank && $quantity < 0) {
                return null;
            }

            $quantities[(int) $ingredientId] = $quantity;
        }

        return $quantities;
    }
}
