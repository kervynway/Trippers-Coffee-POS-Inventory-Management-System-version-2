<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;
use Throwable;

class AddIngredientsAndFruitSodaFlavors extends Migration
{
    public function up(): void
    {
        $this->db->transBegin();

        try {
            $ingredients = [
                ['name' => 'Sugar', 'unit' => 'g', 'opening' => 500, 'threshold' => 50],
                ['name' => 'Condensed Milk', 'unit' => 'pcs', 'opening' => 10, 'threshold' => 2],
                ['name' => 'Milk', 'unit' => 'ml', 'opening' => 5000, 'threshold' => 500],
                ['name' => 'Coffee', 'unit' => 'g', 'opening' => 500, 'threshold' => 50],
                ['name' => 'Vanilla Syrup', 'unit' => 'ml', 'opening' => 1000, 'threshold' => 100],
                ['name' => 'Salted Caramel Syrup', 'unit' => 'ml', 'opening' => 1000, 'threshold' => 100],
                ['name' => 'Ube Sauce', 'unit' => 'ml', 'opening' => 1000, 'threshold' => 100],
                ['name' => 'Hazelnut and White Sauce', 'unit' => 'ml', 'opening' => 1000, 'threshold' => 100],
                ['name' => 'Strawberry Jam', 'unit' => 'g', 'opening' => 3000, 'threshold' => 300],
                ['name' => 'Nutella', 'unit' => 'pcs', 'opening' => 1, 'threshold' => 1],
                ['name' => 'Biscoff', 'unit' => 'pcs', 'opening' => 1, 'threshold' => 1],
                ['name' => 'Hazelnut and Cocoa', 'unit' => 'g', 'opening' => 1000, 'threshold' => 100],
                ['name' => 'Frappe Powder', 'unit' => 'g', 'opening' => 500, 'threshold' => 50],
                ['name' => 'Crushed Oreo', 'unit' => 'g', 'opening' => 500, 'threshold' => 50],
                ['name' => 'Crushed Biscoff', 'unit' => 'g', 'opening' => 250, 'threshold' => 25],
                ['name' => 'Green Apple Flavor', 'unit' => 'g', 'opening' => 1250, 'threshold' => 125],
                ['name' => 'Strawberry Flavor', 'unit' => 'g', 'opening' => 1250, 'threshold' => 125],
                ['name' => 'Blueberry Flavor', 'unit' => 'g', 'opening' => 1250, 'threshold' => 125],
                ['name' => 'Lychee Flavor', 'unit' => 'g', 'opening' => 1250, 'threshold' => 125],
            ];

            $date = date('Y-m-d');
            foreach ($ingredients as $ingredient) {
                $row = $this->db->table('ingredients')
                    ->where('name', $ingredient['name'])
                    ->get()
                    ->getRowArray();

                if ($row === null) {
                    $this->db->table('ingredients')->insert([
                        'name' => $ingredient['name'],
                        'unit' => $ingredient['unit'],
                        'low_stock_threshold' => $ingredient['threshold'],
                        'active' => 1,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                    $ingredientId = (int) $this->db->insertID();
                } else {
                    $ingredientId = (int) $row['id'];
                    $this->db->table('ingredients')->where('id', $ingredientId)->update([
                        'unit' => $ingredient['unit'],
                        'low_stock_threshold' => $ingredient['threshold'],
                        'active' => 1,
                    ]);
                }

                $stock = $this->db->table('daily_stocks')
                    ->where('stock_date', $date)
                    ->where('ingredient_id', $ingredientId)
                    ->get()
                    ->getRowArray();

                if ($stock === null) {
                    $this->db->table('daily_stocks')->insert([
                        'stock_date' => $date,
                        'ingredient_id' => $ingredientId,
                        'opening_qty' => $ingredient['opening'],
                        'current_qty' => $ingredient['opening'],
                        'encoded_by' => null,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            $flavors = [
                ['name' => 'Green Apple Flavor', 'sort_order' => 3],
                ['name' => 'Strawberry Flavor', 'sort_order' => 4],
                ['name' => 'Blueberry Flavor', 'sort_order' => 5],
                ['name' => 'Lychee Flavor', 'sort_order' => 6],
            ];

            foreach ($flavors as $flavor) {
                $addon = $this->db->table('addons')
                    ->where('name', $flavor['name'])
                    ->get()
                    ->getRowArray();

                if ($addon === null) {
                    $this->db->table('addons')->insert([
                        'name' => $flavor['name'],
                        'price' => 0,
                        'active' => 1,
                        'sort_order' => $flavor['sort_order'],
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                    $addonId = (int) $this->db->insertID();
                } else {
                    $addonId = (int) $addon['id'];
                    $this->db->table('addons')->where('id', $addonId)->update([
                        'price' => 0,
                        'active' => 1,
                        'sort_order' => $flavor['sort_order'],
                    ]);
                }

                $ingredient = $this->db->table('ingredients')
                    ->where('name', $flavor['name'])
                    ->get()
                    ->getRowArray();
                $recipe = $ingredient === null ? null : $this->db->table('product_recipes')
                    ->where('addon_id', $addonId)
                    ->where('ingredient_id', (int) $ingredient['id'])
                    ->get()
                    ->getRowArray();

                if ($ingredient !== null && $recipe === null) {
                    $this->db->table('product_recipes')->insert([
                        'product_id' => null,
                        'size_id' => null,
                        'addon_id' => $addonId,
                        'ingredient_id' => (int) $ingredient['id'],
                        'quantity' => 50,
                        'notes' => $flavor['name'] . ' recipe',
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Could not add ingredients and fruit soda flavors.');
            }

            $this->db->transCommit();
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function down(): void
    {
        throw new RuntimeException('This migration adds inventory data and cannot be safely rolled back.');
    }
}
