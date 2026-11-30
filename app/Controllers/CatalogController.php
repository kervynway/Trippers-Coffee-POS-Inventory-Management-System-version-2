<?php

namespace App\Controllers;

class CatalogController extends BaseController
{
    private array $tables = [
        'category'   => 'categories',
        'product'    => 'products',
        'size'       => 'product_sizes',
        'addon'      => 'addons',
        'ingredient' => 'ingredients',
        'recipe'     => 'product_recipes',
    ];

    public function index(): string
    {
        return $this->render('catalog/index', [
            'categories'  => $this->db->table('categories')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'products'    => $this->db->table('products')
                ->select('products.*, categories.name AS category_name')
                ->join('categories', 'categories.id = products.category_id')
                ->orderBy('products.sort_order', 'ASC')->get()->getResultArray(),
            'sizes'       => $this->db->table('product_sizes')
                ->select('product_sizes.*, products.name AS product_name')
                ->join('products', 'products.id = product_sizes.product_id')
                ->orderBy('product_sizes.product_id', 'ASC')->get()->getResultArray(),
            'addons'      => $this->db->table('addons')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'ingredients' => $this->db->table('ingredients')->orderBy('name', 'ASC')->get()->getResultArray(),
            'recipes'     => $this->db->table('product_recipes')
                ->select('product_recipes.*, products.name AS product_name, product_sizes.name AS size_name, addons.name AS addon_name, ingredients.name AS ingredient_name, ingredients.unit')
                ->join('products', 'products.id = product_recipes.product_id', 'left')
                ->join('product_sizes', 'product_sizes.id = product_recipes.size_id', 'left')
                ->join('addons', 'addons.id = product_recipes.addon_id', 'left')
                ->join('ingredients', 'ingredients.id = product_recipes.ingredient_id')
                ->orderBy('product_recipes.id', 'DESC')
                ->limit(120)
                ->get()
                ->getResultArray(),
        ], 'Catalog & Recipes | Trippers Coffee');
    }

    public function save(string $type)
    {
        if (! isset($this->tables[$type])) {
            return redirect()->back()->with('error', 'Unknown catalog item.');
        }

        try {
            $id   = (int) $this->request->getPost('id');
            $data = $this->buildData($type);
            $table = $this->tables[$type];

            if ($id > 0) {
                $this->db->table($table)->where('id', $id)->update($data);
                $message = ucfirst($type) . ' updated.';
            } else {
                $data['created_at'] = date('Y-m-d H:i:s');
                $this->db->table($table)->insert($data);
                $message = ucfirst($type) . ' created.';
            }

            log_trippers_activity('Saved ' . $type, 'Catalog', json_encode($data));

            return redirect()->back()->with('success', $message);
        } catch (\Throwable $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    public function delete(string $type, $id)
    {
        if (! isset($this->tables[$type])) {
            return redirect()->back()->with('error', 'Unknown catalog item.');
        }

        try {
            $this->db->table($this->tables[$type])->where('id', (int) $id)->delete();
            log_trippers_activity('Deleted ' . $type, 'Catalog', 'ID ' . (int) $id);

            return redirect()->back()->with('success', ucfirst($type) . ' deleted.');
        } catch (\Throwable $exception) {
            return redirect()->back()->with('error', 'Cannot delete this item while it is in use.');
        }
    }

    private function buildData(string $type): array
    {
        $post = static fn (string $key) => trim((string) $this->request->getPost($key));
        $flag = static fn (string $key) => $this->request->getPost($key) !== null ? 1 : 0;

        switch ($type) {
            case 'category':
                return [
                    'name'        => $post('name'),
                    'slug'        => $this->slug($post('name')),
                    'description' => $post('description') ?: null,
                    'active'      => $flag('active'),
                    'sort_order'  => (int) $this->request->getPost('sort_order'),
                ];

            case 'product':
                return [
                    'category_id' => (int) $this->request->getPost('category_id'),
                    'name'        => $post('name'),
                    'slug'        => $this->slug($post('name')),
                    'description' => $post('description') ?: null,
                    'base_price'  => (float) $this->request->getPost('base_price'),
                    'active'      => $flag('active'),
                    'sort_order'  => (int) $this->request->getPost('sort_order'),
                ];

            case 'size':
                return [
                    'product_id'      => (int) $this->request->getPost('product_id'),
                    'name'            => $post('name'),
                    'price_adjustment'=> (float) $this->request->getPost('price_adjustment'),
                    'is_default'      => $flag('is_default'),
                    'active'          => $flag('active'),
                    'sort_order'      => (int) $this->request->getPost('sort_order'),
                ];

            case 'addon':
                return [
                    'name'       => $post('name'),
                    'price'      => (float) $this->request->getPost('price'),
                    'active'     => $flag('active'),
                    'sort_order' => (int) $this->request->getPost('sort_order'),
                ];

            case 'ingredient':
                return [
                    'name'               => $post('name'),
                    'unit'               => $post('unit') ?: 'pcs',
                    'low_stock_threshold'=> (float) $this->request->getPost('low_stock_threshold'),
                    'active'             => $flag('active'),
                ];

            default:
                $addonId = $this->request->getPost('addon_id');
                $isAddon = ! empty($addonId);

                return [
                    'product_id'   => $isAddon ? null : (int) $this->request->getPost('product_id'),
                    'size_id'      => $isAddon || empty($this->request->getPost('size_id'))
                        ? null
                        : (int) $this->request->getPost('size_id'),
                    'addon_id'     => $isAddon ? (int) $addonId : null,
                    'ingredient_id'=> (int) $this->request->getPost('ingredient_id'),
                    'quantity'     => (float) $this->request->getPost('quantity'),
                    'notes'        => $post('notes') ?: null,
                    'created_at'   => date('Y-m-d H:i:s'),
                ];
        }
    }

    private function slug(string $value): string
    {
        return strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $value) ?? '', '-'));
    }
}
