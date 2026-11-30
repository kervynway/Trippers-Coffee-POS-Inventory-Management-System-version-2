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
        ], '1-Day Stock | Trippers Coffee');
    }

    public function saveOpening()
    {
        $validation = Services::validation();
        $validation->setRules([
            'date'          => 'required|valid_date[Y-m-d]',
            'ingredient_id' => 'required|integer',
            'opening_qty'   => 'required|numeric|greater_than_equal_to[0]',
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        try {
            $this->inventory->setOpening(
                (string) $this->request->getPost('date'),
                (int) $this->request->getPost('ingredient_id'),
                (float) $this->request->getPost('opening_qty'),
                $this->currentUserId(),
                $this->currentUserName()
            );

            log_trippers_activity('Encoded opening stock', 'Inventory', (string) $this->request->getPost('date'));
            return redirect()->back()->with('success', 'Opening stock saved.');
        } catch (\Throwable $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    public function movement()
    {
        $validation = Services::validation();
        $validation->setRules([
            'date'          => 'required|valid_date[Y-m-d]',
            'ingredient_id' => 'required|integer',
            'movement_type' => 'required|in_list[in,waste,adjustment]',
            'quantity'      => 'required|numeric',
            'reason'        => 'required|max_length[255]',
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        try {
            $this->inventory->movement(
                (string) $this->request->getPost('date'),
                (int) $this->request->getPost('ingredient_id'),
                (string) $this->request->getPost('movement_type'),
                (float) $this->request->getPost('quantity'),
                (string) $this->request->getPost('reason'),
                $this->currentUserId(),
                $this->currentUserName()
            );

            log_trippers_activity(
                'Stock movement',
                'Inventory',
                ucfirst((string) $this->request->getPost('movement_type')) . ' ' . (string) $this->request->getPost('quantity')
            );

            return redirect()->back()->with('success', 'Stock movement logged.');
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
            'type'      => $type,
            'movements' => $builder->orderBy('stock_movements.id', 'DESC')->limit(200)->get()->getResultArray(),
        ], 'Stock Movements | Trippers Coffee');
    }

    private function requestedDate(): string
    {
        $date = (string) ($this->request->getGet('date') ?? date('Y-m-d'));

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : date('Y-m-d');
    }
}
