<?php

namespace App\Controllers;

use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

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
        $products = $this->db->table('products')
            ->select('products.*, categories.name AS category_name')
            ->join('categories', 'categories.id = products.category_id')
            ->orderBy('products.sort_order', 'ASC')->get()->getResultArray();
        $sizes = $this->db->table('product_sizes')
            ->select('product_sizes.*, products.name AS product_name')
            ->join('products', 'products.id = product_sizes.product_id')
            ->orderBy('product_sizes.product_id', 'ASC')->get()->getResultArray();
        $recipes = $this->db->table('product_recipes')
            ->select('product_recipes.*, products.name AS product_name, product_sizes.name AS size_name, addons.name AS addon_name, ingredients.name AS ingredient_name, ingredients.unit')
            ->join('products', 'products.id = product_recipes.product_id', 'left')
            ->join('product_sizes', 'product_sizes.id = product_recipes.size_id', 'left')
            ->join('addons', 'addons.id = product_recipes.addon_id', 'left')
            ->join('ingredients', 'ingredients.id = product_recipes.ingredient_id')
            ->orderBy('product_recipes.id', 'DESC')
            ->limit(120)
            ->get()
            ->getResultArray();

        return $this->render('catalog/index', [
            'categories'  => $this->db->table('categories')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'products'    => $products,
            'sizes'       => $sizes,
            'addons'      => $this->db->table('addons')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'productAddonGroups' => $this->productAddonGroups(),
            'ingredients' => $this->db->table('ingredients')->orderBy('name', 'ASC')->get()->getResultArray(),
            'recipes'     => $recipes,
            'productRecipeStatus' => $this->productRecipeStatus($products, $sizes),
        ], 'Catalog & Recipes | Trippers Coffee');
    }

    public function save(string $type)
    {
        if (! isset($this->tables[$type])) {
            return redirect()->back()->with('error', 'Unknown catalog item.');
        }

        $uploadedImagePath = null;
        $oldImagePath = null;

        try {
            $id   = (int) $this->request->getPost('id');
            $data = $this->buildData($type);
            $table = $this->tables[$type];
            $productAddonGroups = $type === 'product' ? $this->normalizeProductAddonGroups() : [];

            if ($type === 'product') {
                $data['slug'] = $this->uniqueProductSlug(
                    $data['slug'],
                    (int) $data['category_id'],
                    $id
                );
                $oldProduct = $id > 0
                    ? $this->db->table('products')->where('id', $id)->get()->getRowArray()
                    : null;
                if ($id > 0 && $oldProduct === null) {
                    throw new RuntimeException('The product being edited no longer exists.');
                }

                $oldImagePath = $oldProduct['image_path'] ?? null;
                $data['image_path'] = $this->request->getPost('remove_image') !== null
                    ? null
                    : $oldImagePath;

                $image = $this->request->getFile('image');
                if ($image !== null && $image->getError() !== UPLOAD_ERR_NO_FILE) {
                    $uploadedImagePath = $this->storeProductImage($image);
                    $data['image_path'] = $uploadedImagePath;
                }
            }

            if ($id > 0) {
                $this->db->table($table)->where('id', $id)->update($data);
                $savedId = $id;
                $message = ucfirst($type) . ' updated.';
            } else {
                $data['created_at'] = date('Y-m-d H:i:s');
                $this->db->table($table)->insert($data);
                $savedId = (int) $this->db->insertID();
                $message = ucfirst($type) . ' created.';
            }

            if ($type === 'product') {
                $this->syncProductAddonGroups($savedId, $productAddonGroups);
            }

            if ($type === 'product' && $oldImagePath !== null && $oldImagePath !== $data['image_path']) {
                $this->removeUnreferencedProductImage($oldImagePath);
            }

            log_trippers_activity('Saved ' . $type, 'Catalog', json_encode($data));

            return redirect()->back()->with('success', $message);
        } catch (\Throwable $exception) {
            if ($uploadedImagePath !== null) {
                $this->removeUnreferencedProductImage($uploadedImagePath);
            }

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
        $post = fn (string $key) => trim((string) $this->request->getPost($key));
        $flag = fn (string $key) => $this->request->getPost($key) !== null ? 1 : 0;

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
                    'track_inventory' => $flag('track_inventory'),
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

    private function productRecipeStatus(array $products, array $sizes): array
    {
        $recipeRows = $this->db->table('product_recipes')
            ->select('product_id, size_id')
            ->where('addon_id', null)
            ->get()->getResultArray();

        $recipesByProduct = [];
        foreach ($recipeRows as $row) {
            if ($row['product_id'] === null) {
                continue;
            }

            $productId = (int) $row['product_id'];
            if ($row['size_id'] === null) {
                $recipesByProduct[$productId]['any'] = true;
            } else {
                $recipesByProduct[$productId]['sizes'][(int) $row['size_id']] = true;
            }
        }

        $activeSizesByProduct = [];
        foreach ($sizes as $size) {
            if ((int) $size['active'] === 1) {
                $activeSizesByProduct[(int) $size['product_id']][] = (int) $size['id'];
            }
        }

        $status = [];
        foreach ($products as $product) {
            $productId = (int) $product['id'];
            if ((int) $product['track_inventory'] !== 1) {
                $status[$productId] = 'not_tracked';
                continue;
            }

            $sizesForProduct = $activeSizesByProduct[$productId] ?? [];
            $hasRecipe = $sizesForProduct !== [];
            foreach ($sizesForProduct as $sizeId) {
                if (empty($recipesByProduct[$productId]['sizes'][$sizeId])
                    && empty($recipesByProduct[$productId]['any'])) {
                    $hasRecipe = false;
                    break;
                }
            }

            $status[$productId] = $hasRecipe ? 'set' : 'missing';
        }

        return $status;
    }

    private function productAddonGroups(): array
    {
        $rows = $this->db->table('product_addon_groups')
            ->select('product_addon_groups.*, product_addons.addon_id')
            ->join('product_addons', 'product_addons.group_id = product_addon_groups.id', 'left')
            ->orderBy('product_addon_groups.product_id')->orderBy('product_addon_groups.sort_order')
            ->get()->getResultArray();
        $map = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            if (! isset($map[(int) $row['product_id']][$id])) {
                $map[(int) $row['product_id']][$id] = [
                    'name' => $row['name'],
                    'selection_mode' => $row['selection_mode'],
                    'addon_ids' => [],
                ];
            }
            if ($row['addon_id'] !== null) {
                $map[(int) $row['product_id']][$id]['addon_ids'][] = (int) $row['addon_id'];
            }
        }
        foreach ($map as $productId => $groups) {
            $map[$productId] = array_values($groups);
        }
        return $map;
    }

    private function syncProductAddonGroups(int $productId, array $groups): void
    {
        $this->db->transBegin();
        try {
            $this->db->table('product_addon_groups')->where('product_id', $productId)->delete();
            foreach ($groups as $sortOrder => $group) {
                $this->db->table('product_addon_groups')->insert([
                    'product_id' => $productId,
                    'name' => $group['name'],
                    'selection_mode' => $group['selection_mode'],
                    'sort_order' => $sortOrder + 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $groupId = (int) $this->db->insertID();
                foreach ($group['addon_ids'] as $addonId) {
                    $this->db->table('product_addons')->insert([
                        'group_id' => $groupId,
                        'addon_id' => $addonId,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function normalizeProductAddonGroups(): array
    {
        $postedGroups = $this->request->getPost('addon_groups');
        if (! is_array($postedGroups)) {
            return [];
        }

        $groups = [];
        $usedAddonIds = [];
        foreach ($postedGroups as $posted) {
            if (! is_array($posted)) {
                continue;
            }
            $name = trim((string) ($posted['name'] ?? ''));
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($posted['addon_ids'] ?? [])))));
            if ($name === '' && $ids === []) {
                continue;
            }
            if ($name === '') {
                throw new RuntimeException('Give each option group a name.');
            }
            if ($ids === []) {
                throw new RuntimeException('Choose at least one add-on for the “' . $name . '” group.');
            }
            if (array_intersect($ids, $usedAddonIds) !== []) {
                throw new RuntimeException('An add-on can only belong to one option group per drink.');
            }

            $activeIds = $this->db->table('addons')->select('id')->whereIn('id', $ids)
                ->where('active', 1)->get()->getResultArray();
            $activeIds = array_map(static fn ($row) => (int) $row['id'], $activeIds);
            if (count($activeIds) !== count($ids)) {
                throw new RuntimeException('One or more selected add-ons are inactive.');
            }

            $groups[] = [
                'name' => mb_substr($name, 0, 100),
                'selection_mode' => ($posted['selection_mode'] ?? '') === 'single_required' ? 'single_required' : 'multiple',
                'addon_ids' => $activeIds,
            ];
            $usedAddonIds = array_merge($usedAddonIds, $activeIds);
        }
        return $groups;
    }

    private function slug(string $value): string
    {
        return strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $value) ?? '', '-'));
    }

    private function uniqueProductSlug(string $slug, int $categoryId, int $excludeId): string
    {
        $slug = rtrim(substr($slug, 0, 120), '-');
        if ($slug === '') {
            $slug = 'product';
        }

        if (! $this->productSlugExists($slug, $excludeId)) {
            return $slug;
        }

        $category = $this->db->table('categories')
            ->select('slug')
            ->where('id', $categoryId)
            ->get()
            ->getRowArray();
        $categorySlug = $this->slug((string) ($category['slug'] ?? ''));
        $categorySuffix = '-' . ($categorySlug !== '' ? $categorySlug : 'category-' . $categoryId);
        $baseSlug = rtrim(substr($slug, 0, 120 - \strlen($categorySuffix)), '-');
        if ($baseSlug === '') {
            $baseSlug = 'product';
        }

        $candidate = $baseSlug . $categorySuffix;
        if (! $this->productSlugExists($candidate, $excludeId)) {
            return $candidate;
        }

        for ($suffix = 2; ; $suffix++) {
            $numberSuffix = '-' . $suffix;
            $candidate = substr($baseSlug . $categorySuffix, 0, 120 - \strlen($numberSuffix)) . $numberSuffix;
            if (! $this->productSlugExists($candidate, $excludeId)) {
                return $candidate;
            }
        }
    }

    private function productSlugExists(string $slug, int $excludeId): bool
    {
        $query = $this->db->table('products')->where('slug', $slug);
        if ($excludeId > 0) {
            $query->where('id !=', $excludeId);
        }

        return $query->countAllResults() > 0;
    }

    private function storeProductImage(UploadedFile $image): string
    {
        if (! $image->isValid()) {
            throw new RuntimeException('Product image upload failed: ' . $image->getErrorString());
        }

        if ($image->getSize() > 5 * 1024 * 1024) {
            throw new RuntimeException('Product images must be 5 MB or smaller.');
        }

        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        $mime = $image->getMimeType();
        if (! isset($extensions[$mime])) {
            throw new RuntimeException('Choose a JPG, PNG, or WebP product image.');
        }

        $details = @getimagesize($image->getTempName());
        if ($details === false || $details['mime'] !== $mime
            || $details[0] < 1 || $details[1] < 1
            || $details[0] * $details[1] > 20000000) {
            throw new RuntimeException('The selected file is not a supported image or is too large to display.');
        }

        $directory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products';
        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) {
            throw new RuntimeException('Unable to prepare product image storage.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        $image->move($directory, $filename);

        return $filename;
    }

    private function removeUnreferencedProductImage(string $filename): void
    {
        if (! preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $filename)) {
            return;
        }

        $isReferenced = $this->db->table('products')
            ->where('image_path', $filename)
            ->countAllResults() > 0;
        if ($isReferenced) {
            return;
        }

        $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path) && ! unlink($path)) {
            log_message('error', 'Unable to remove unreferenced product image: ' . $filename);
        }
    }
}
