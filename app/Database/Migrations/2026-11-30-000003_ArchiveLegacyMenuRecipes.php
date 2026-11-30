<?php

namespace App\Database\Migrations;

use App\Support\TrippersMenu;
use CodeIgniter\Database\Migration;
use RuntimeException;
use Throwable;

class ArchiveLegacyMenuRecipes extends Migration
{
    public function up(): void
    {
        $this->db->transBegin();

        try {
            foreach (TrippersMenu::products() as $index => $product) {
                $row = $this->db->table('products')
                    ->where('slug', $product['slug'])
                    ->get()
                    ->getRowArray();

                if ($row === null) {
                    continue;
                }

                $recipeCount = $this->db->table('product_recipes')
                    ->where('product_id', $row['id'])
                    ->countAllResults();

                if ($recipeCount === 0) {
                    continue;
                }

                $this->db->table('product_sizes')->where('product_id', $row['id'])->update(['active' => 0]);
                $this->db->table('products')->where('id', $row['id'])->update([
                    'slug'   => 'demo-archive-' . $row['id'] . '-' . $row['slug'],
                    'active' => 0,
                ]);

                $category = $this->db->table('categories')
                    ->where('slug', $product['category'])
                    ->get()
                    ->getRowArray();

                if ($category === null) {
                    throw new RuntimeException('Menu category not found: ' . $product['category']);
                }

                $this->db->table('products')->insert([
                    'category_id' => $category['id'],
                    'name'        => $product['name'],
                    'slug'        => $product['slug'],
                    'description' => null,
                    'base_price'  => $product['price'],
                    'active'      => 1,
                    'sort_order'  => $index + 1,
                    'created_at'  => date('Y-m-d H:i:s'),
                ]);
                $productId = (int) $this->db->insertID();

                foreach ($product['sizes'] as $sizeOrder => $size) {
                    $this->db->table('product_sizes')->insert([
                        'product_id'       => $productId,
                        'name'             => $size['name'],
                        'price_adjustment' => 0,
                        'is_default'       => $size['is_default'],
                        'active'           => 1,
                        'sort_order'       => $sizeOrder + 1,
                        'created_at'       => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Could not archive legacy menu recipes.');
            }

            $this->db->transCommit();
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'This migration preserves product records referenced by orders and cannot be safely rolled back.'
        );
    }
}
