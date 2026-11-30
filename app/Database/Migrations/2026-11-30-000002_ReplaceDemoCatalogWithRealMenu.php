<?php

namespace App\Database\Migrations;

use App\Support\TrippersMenu;
use CodeIgniter\Database\Migration;
use RuntimeException;
use Throwable;

class ReplaceDemoCatalogWithRealMenu extends Migration
{
    public function up(): void
    {
        $this->db->transBegin();

        try {
            $this->db->table('categories')->update(['active' => 0]);
            $this->db->table('products')->update(['active' => 0]);
            $this->db->table('product_sizes')->update(['active' => 0]);
            $this->db->table('addons')->update(['active' => 0]);

            $categoryIds = [];
            foreach (TrippersMenu::categories() as $category) {
                $row = $this->db->table('categories')
                    ->where('slug', $category['slug'])
                    ->get()
                    ->getRowArray();

                $data = [
                    'name'        => $category['name'],
                    'description' => $category['description'],
                    'active'      => 1,
                    'sort_order'  => $category['sort_order'],
                ];

                if ($row === null) {
                    $data['slug'] = $category['slug'];
                    $data['created_at'] = date('Y-m-d H:i:s');
                    $this->db->table('categories')->insert($data);
                    $categoryIds[$category['slug']] = (int) $this->db->insertID();
                } else {
                    $this->db->table('categories')->where('id', $row['id'])->update($data);
                    $categoryIds[$category['slug']] = (int) $row['id'];
                }
            }

            foreach (TrippersMenu::products() as $index => $product) {
                $row = $this->db->table('products')
                    ->where('slug', $product['slug'])
                    ->get()
                    ->getRowArray();

                if ($row !== null && (
                    $row['name'] !== $product['name']
                    || $this->db->table('product_recipes')->where('product_id', $row['id'])->countAllResults() > 0
                )) {
                    $this->db->table('products')->where('id', $row['id'])->update([
                        'slug'   => 'demo-archive-' . $row['id'] . '-' . $row['slug'],
                        'active' => 0,
                    ]);
                    $row = null;
                }

                $data = [
                    'category_id' => $categoryIds[$product['category']],
                    'name'        => $product['name'],
                    'description' => null,
                    'base_price'  => $product['price'],
                    'active'      => 1,
                    'sort_order'  => $index + 1,
                ];

                if ($row === null) {
                    $data['slug'] = $product['slug'];
                    $data['created_at'] = date('Y-m-d H:i:s');
                    $this->db->table('products')->insert($data);
                    $productId = (int) $this->db->insertID();
                } else {
                    $this->db->table('products')->where('id', $row['id'])->update($data);
                    $productId = (int) $row['id'];
                }

                foreach ($product['sizes'] as $sizeOrder => $size) {
                    $sizeRow = $this->db->table('product_sizes')
                        ->where('product_id', $productId)
                        ->where('name', $size['name'])
                        ->get()
                        ->getRowArray();
                    $sizeData = [
                        'price_adjustment' => 0,
                        'is_default'       => $size['is_default'],
                        'active'           => 1,
                        'sort_order'       => $sizeOrder + 1,
                    ];

                    if ($sizeRow === null) {
                        $sizeData['product_id'] = $productId;
                        $sizeData['name'] = $size['name'];
                        $sizeData['created_at'] = date('Y-m-d H:i:s');
                        $this->db->table('product_sizes')->insert($sizeData);
                    } else {
                        $this->db->table('product_sizes')->where('id', $sizeRow['id'])->update($sizeData);
                    }
                }
            }

            foreach (TrippersMenu::addons() as $addon) {
                $row = $this->db->table('addons')
                    ->where('name', $addon['name'])
                    ->get()
                    ->getRowArray();
                $data = [
                    'price'      => $addon['price'],
                    'active'     => 1,
                    'sort_order' => $addon['sort_order'],
                ];

                if ($row === null) {
                    $data['name'] = $addon['name'];
                    $data['created_at'] = date('Y-m-d H:i:s');
                    $this->db->table('addons')->insert($data);
                } else {
                    $this->db->table('addons')->where('id', $row['id'])->update($data);
                }
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Could not apply the Trippers Coffee menu.');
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
            'This catalog migration preserves products referenced by order history and cannot be safely rolled back. Apply a forward migration to change the menu.'
        );
    }
}
