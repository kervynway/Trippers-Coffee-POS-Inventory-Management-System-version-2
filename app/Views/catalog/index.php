<?php
$toOptions = static fn (array $rows, string $label): array => array_map(static fn ($row) => [
    'value' => (int) $row['id'], 'label' => (string) $row[$label],
], $rows);
$options = [
    'categories'  => $toOptions($categories, 'name'),
    'products'    => $toOptions($products, 'name'),
    'sizes'       => $toOptions($sizes, 'product_name') + [], // sizes need product-aware labels
    'addons'      => $toOptions($addons, 'name'),
    'ingredients' => $toOptions($ingredients, 'name'),
];
$options['addons'] = array_values(array_map(static fn ($row) => [
    'value' => (int) $row['id'], 'label' => (string) $row['name'],
], array_filter($addons, static fn ($row) => (int) $row['active'] === 1)));
$options['sizes'] = array_map(static fn ($row) => [
    'value' => (int) $row['id'], 'label' => $row['product_name'] . ' · ' . $row['name'],
], $sizes);

$searchControl = static function (string $id, string $target, string $placeholder): void {
    ?>
    <div class="input-group input-group-sm catalog-search-group">
        <span class="input-group-text catalog-search-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg>
        </span>
        <input class="form-control" type="search" id="<?= e($id) ?>" placeholder="<?= e($placeholder) ?>" aria-label="<?= e($placeholder) ?>" data-catalog-search data-search-target="<?= e($target) ?>">
    </div>
    <?php
};

$recipeGroups = [];
foreach ($recipes as $row) {
    $isAddon = ! empty($row['addon_id']);
    $groupKey = $isAddon
        ? 'addon-' . $row['addon_id']
        : 'product-' . $row['product_id'] . '-size-' . ($row['size_id'] ?? 'any');
    if (! isset($recipeGroups[$groupKey])) {
        $recipeGroups[$groupKey] = [
            'title' => $isAddon ? 'Add-on: ' . $row['addon_name'] : $row['product_name'],
            'scope' => $isAddon ? 'Any drink size' : ($row['size_name'] ?? 'Any size fallback'),
            'rows' => [],
        ];
    }
    $recipeGroups[$groupKey]['rows'][] = $row;
}
?>

<div class="d-flex justify-content-between align-items-end mb-3">
    <div><h4 class="mb-0">Catalog & Recipes</h4><div class="text-muted-small">Manage menu items, ingredients, and the recipes that use them.</div></div>
    <button class="btn btn-outline-primary btn-sm" data-add="recipe">Add ingredient usage</button>
</div>

<ul class="nav nav-tabs catalog-tabs" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-category">Categories</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-product">Drinks</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-size">Sizes</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-addon">Add-ons</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-ingredient">Ingredients</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-recipe">Recipes</button></li>
</ul>

<div class="tab-content pt-3">
    <div class="tab-pane fade show active" id="tab-category">
        <div class="card"><div class="card-header"><div class="catalog-search-toolbar catalog-search-row"><?php $searchControl('category-search', 'category-list', 'Search categories'); ?><button class="btn btn-sm btn-primary" data-add="category">Add category</button></div></div>
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Name</th><th>Slug</th><th>Order</th><th>Active</th><th></th></tr></thead><tbody id="category-list">
        <?php foreach ($categories as $row): ?>
            <tr data-catalog-search-item data-search-text="<?= e(mb_strtolower($row['name'] . ' ' . $row['slug'])) ?>"><td><?= e($row['name']) ?></td><td><?= e($row['slug']) ?></td><td><?= (int) $row['sort_order'] ?></td><td><?= $row['active'] ? 'Yes' : 'No' ?></td>
            <td class="text-end">
                <button class="btn btn-sm btn-outline-primary" data-edit="category" data-json="<?= e(json_encode($row)) ?>">Edit</button>
                <form class="d-inline" method="post" action="<?= e(site_url('admin/catalog/delete/category/' . $row['id'])) ?>" data-confirm="Delete this category?"><button class="btn btn-sm btn-outline-danger">Delete</button></form>
            </td></tr>
        <?php endforeach; ?>
        <tr data-catalog-search-empty hidden><td colspan="5" class="text-center text-muted py-4">No categories match your search.</td></tr>
        </tbody></table></div></div>
    </div>

    <div class="tab-pane fade" id="tab-product">
        <div class="card"><div class="card-header">
            <div class="catalog-search-toolbar drink-toolbar">
                <div class="input-group input-group-sm catalog-search-group">
                    <span class="input-group-text catalog-search-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg>
                    </span>
                    <input class="form-control" type="search" id="drink-search" placeholder="Search drinks" aria-label="Search drinks">
                </div>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-primary drink-category-filter" id="drink-category-button" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Filter drinks by category" title="Filter by category">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16l-6.2 7.1v5.1l-3.6 1.8v-6.9L4 5Z"></path></svg>
                        <span class="drink-filter-dot" id="drink-filter-dot" hidden></span>
                    </button>
                    <ul class="dropdown-menu p-1" aria-labelledby="drink-category-button">
                        <li><h6 class="dropdown-header">Filter by category</h6></li>
                        <li><button class="dropdown-item is-selected" type="button" data-drink-category="" role="menuitemradio" aria-checked="true">All categories</button></li>
                        <?php foreach ($categories as $category): ?>
                            <li><button class="dropdown-item" type="button" data-drink-category="<?= (int) $category['id'] ?>" role="menuitemradio" aria-checked="false"><?= e($category['name']) ?></button></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <button class="btn btn-sm btn-primary drink-add-button" data-add="product">Add drink</button>
            </div>
        </div>
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Photo</th><th>Name</th><th>Category</th><th class="text-end">Base price</th><th>Active</th><th>Recipe status</th><th></th></tr></thead><tbody>
        <?php foreach ($products as $row): ?>
            <tr data-drink-row data-name="<?= e(mb_strtolower($row['name'])) ?>" data-category="<?= (int) $row['category_id'] ?>"><td>
                <?php if (! empty($row['image_path'])): ?>
                    <img class="catalog-product-thumb" src="<?= e(site_url('product-image/' . rawurlencode($row['image_path']))) ?>" alt="<?= e($row['name']) ?>" loading="lazy">
                <?php else: ?>
                    <span class="text-muted-small">No photo</span>
                <?php endif; ?>
            </td><td><?= e($row['name']) ?></td><td><?= e($row['category_name']) ?></td><td class="text-end"><?= e(money($row['base_price'])) ?></td><td><?= $row['active'] ? 'Yes' : 'No' ?></td>
            <td>
                <?php if (($productRecipeStatus[(int) $row['id']] ?? 'missing') === 'not_tracked'): ?>
                    <span class="badge text-bg-secondary">Not tracked</span>
                <?php elseif (($productRecipeStatus[(int) $row['id']] ?? 'missing') === 'set'): ?>
                    <span class="badge text-bg-success">Set</span>
                <?php else: ?>
                    <span class="badge text-bg-warning">Needs ingredients</span>
                <?php endif; ?>
            </td>
            <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-edit="product" data-json="<?= e(json_encode($row)) ?>">Edit</button>
            <form class="d-inline" method="post" action="<?= e(site_url('admin/catalog/delete/product/' . $row['id'])) ?>" data-confirm="Delete this drink?"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
        <?php endforeach; ?>
        <tr id="drink-filter-empty" hidden><td colspan="7" class="text-center text-muted py-4">No drinks match your search and category filter.</td></tr>
        </tbody></table></div></div>
    </div>

    <div class="tab-pane fade" id="tab-size">
        <div class="card"><div class="card-header"><div class="catalog-search-toolbar catalog-search-row"><?php $searchControl('size-search', 'size-list', 'Search sizes or drinks'); ?><button class="btn btn-sm btn-primary" data-add="size">Add size</button></div></div>
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Drink</th><th>Size</th><th class="text-end">Adjustment</th><th>Default</th><th></th></tr></thead><tbody id="size-list">
        <?php foreach ($sizes as $row): ?>
            <tr data-catalog-search-item data-search-text="<?= e(mb_strtolower($row['product_name'] . ' ' . $row['name'])) ?>"><td><?= e($row['product_name']) ?></td><td><?= e($row['name']) ?></td><td class="text-end"><?= e(money($row['price_adjustment'])) ?></td><td><?= $row['is_default'] ? 'Yes' : 'No' ?></td>
            <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-edit="size" data-json="<?= e(json_encode($row)) ?>">Edit</button>
            <form class="d-inline" method="post" action="<?= e(site_url('admin/catalog/delete/size/' . $row['id'])) ?>" data-confirm="Delete this size?"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
        <?php endforeach; ?>
        <tr data-catalog-search-empty hidden><td colspan="5" class="text-center text-muted py-4">No sizes match your search.</td></tr>
        </tbody></table></div></div>
    </div>

    <div class="tab-pane fade" id="tab-addon">
        <div class="card"><div class="card-header"><div class="catalog-search-toolbar catalog-search-row"><?php $searchControl('addon-search', 'addon-list', 'Search add-ons'); ?><button class="btn btn-sm btn-primary" data-add="addon">Add add-on</button></div></div>
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Name</th><th class="text-end">Price</th><th>Active</th><th></th></tr></thead><tbody id="addon-list">
        <?php foreach ($addons as $row): ?>
            <tr data-catalog-search-item data-search-text="<?= e(mb_strtolower($row['name'])) ?>"><td><?= e($row['name']) ?></td><td class="text-end"><?= e(money($row['price'])) ?></td><td><?= $row['active'] ? 'Yes' : 'No' ?></td>
            <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-edit="addon" data-json="<?= e(json_encode($row)) ?>">Edit</button>
            <form class="d-inline" method="post" action="<?= e(site_url('admin/catalog/delete/addon/' . $row['id'])) ?>" data-confirm="Delete this add-on?"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
        <?php endforeach; ?>
        <tr data-catalog-search-empty hidden><td colspan="4" class="text-center text-muted py-4">No add-ons match your search.</td></tr>
        </tbody></table></div></div>
    </div>

    <div class="tab-pane fade" id="tab-ingredient">
        <div class="card"><div class="card-header"><div class="catalog-search-toolbar catalog-search-row"><?php $searchControl('ingredient-search', 'ingredient-list', 'Search ingredients'); ?><button class="btn btn-sm btn-primary" data-add="ingredient">Add ingredient</button></div></div>
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Name</th><th>Unit</th><th class="text-end">Low threshold</th><th></th></tr></thead><tbody id="ingredient-list">
        <?php foreach ($ingredients as $row): ?>
            <tr data-catalog-search-item data-search-text="<?= e(mb_strtolower($row['name'] . ' ' . $row['unit'])) ?>"><td><?= e($row['name']) ?></td><td><?= e($row['unit']) ?></td><td class="text-end"><?= e($row['low_stock_threshold']) ?></td>
            <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-edit="ingredient" data-json="<?= e(json_encode($row)) ?>">Edit</button>
            <form class="d-inline" method="post" action="<?= e(site_url('admin/catalog/delete/ingredient/' . $row['id'])) ?>" data-confirm="Delete this ingredient?"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
        <?php endforeach; ?>
        <tr data-catalog-search-empty hidden><td colspan="4" class="text-center text-muted py-4">No ingredients match your search.</td></tr>
        </tbody></table></div></div>
    </div>

    <div class="tab-pane fade" id="tab-recipe">
        <div class="alert alert-info">
            Enter the amount used for one drink or add-on. When payment is finalized, these amounts are deducted from today's stock.
            For a drink, add its ingredients for each size. For an add-on, choose the add-on and leave the drink blank.
        </div>
        <div class="d-flex justify-content-start mb-3">
            <?php $searchControl('recipe-search', 'recipe-list', 'Search recipes'); ?>
        </div>
        <div id="recipe-list">
        <?php if ($recipeGroups === []): ?>
            <div class="card"><div class="card-body text-muted">No ingredient usage has been entered yet.</div></div>
        <?php endif; ?>
        <?php if ($recipeGroups !== []): ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-xxl-3 g-3">
                <?php foreach ($recipeGroups as $group): ?>
                    <?php $groupSearch = $group['title'] . ' ' . $group['scope'] . ' ' . implode(' ', array_column($group['rows'], 'ingredient_name')); ?>
                    <div class="col" data-catalog-search-item data-search-text="<?= e(mb_strtolower($groupSearch)) ?>">
                        <article class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center gap-2">
                                <strong><?= e($group['title']) ?></strong>
                                <span class="badge text-bg-light flex-shrink-0"><?= e($group['scope']) ?></span>
                            </div>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($group['rows'] as $row): ?>
                                    <li class="list-group-item px-3 py-2">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                            <span><?= e($row['ingredient_name']) ?></span>
                                            <strong class="text-nowrap"><?= e($row['quantity']) ?> <?= e($row['unit']) ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button class="btn btn-sm btn-outline-primary" data-edit="recipe" data-json="<?= e(json_encode($row)) ?>">Edit</button>
                                            <form method="post" action="<?= e(site_url('admin/catalog/delete/recipe/' . $row['id'])) ?>" data-confirm="Remove this ingredient usage?"><button class="btn btn-sm btn-outline-danger">Remove</button></form>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="card mt-3" data-catalog-search-empty hidden><div class="card-body text-center text-muted">No recipes match your search.</div></div>
        </div>
    </div>
</div>

<div class="modal fade" id="catalogModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <form class="modal-content" id="catalogForm" method="post" enctype="multipart/form-data">
            <div class="modal-header"><h5 class="modal-title" id="catalogTitle">Catalog item</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3" id="catalogFields"></div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
        </form>
    </div>
</div>

<script>
const CATALOG_OPTIONS = <?= json_encode($options, JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const PRODUCT_IMAGE_URL = <?= json_encode(site_url('product-image')) ?>;
const PRODUCT_ADDON_GROUPS = <?= json_encode($productAddonGroups, JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const CATALOG_TAB_STORAGE_KEY = 'trippers.catalog.activeTab';
const CATALOG_FIELDS = {
    category: [
        ['name', 'Name', 'text'], ['description', 'Description', 'text'],
        ['sort_order', 'Sort order', 'number'], ['active', 'Active', 'checkbox']
    ],
    product: [
        ['category_id', 'Category', 'select', 'categories'], ['name', 'Name', 'text'],
        ['description', 'Description', 'text'], ['base_price', 'Base price', 'number'],
        ['addon_groups', 'Option groups', 'addonGroups'],
        ['sort_order', 'Sort order', 'number'], ['active', 'Available for sale', 'checkbox'],
        ['track_inventory', 'Track ingredient stock', 'checkbox'],
        ['image', 'Product image', 'file']
    ],
    size: [
        ['product_id', 'Drink', 'select', 'products'], ['name', 'Size name', 'text'],
        ['price_adjustment', 'Price adjustment', 'number'], ['sort_order', 'Sort order', 'number'],
        ['is_default', 'Default size', 'checkbox'], ['active', 'Active', 'checkbox']
    ],
    addon: [
        ['name', 'Name', 'text'], ['price', 'Price', 'number'],
        ['sort_order', 'Sort order', 'number'], ['active', 'Active', 'checkbox']
    ],
    ingredient: [
        ['name', 'Name', 'text'], ['unit', 'Unit', 'text'],
        ['low_stock_threshold', 'Low stock threshold', 'number'], ['active', 'Active', 'checkbox']
    ],
    recipe: [
        ['product_id', 'Drink (leave blank for an add-on)', 'selectOptional', 'products'],
        ['size_id', 'Size (blank uses the any-size recipe as fallback)', 'selectOptional', 'sizes'],
        ['addon_id', 'Add-on (leave blank for a drink)', 'selectOptional', 'addons'],
        ['ingredient_id', 'Ingredient', 'select', 'ingredients'],
        ['quantity', 'Amount used per serving', 'number'], ['notes', 'Notes', 'text']
    ]
};

function catalogField(definition) {
    const [name, label, type, source] = definition;
    let control;
    if (type === 'select' || type === 'selectOptional') {
        const options = (CATALOG_OPTIONS[source] || []).map((option) =>
            '<option value="' + option.value + '">' + option.label.replace(/"/g, '&quot;') + '</option>').join('');
        control = '<select class="form-select" name="' + name + '">' + (type === 'selectOptional' ? '<option value="">— None —</option>' : '') + options + '</select>';
    } else if (type === 'addonGroups') {
        return '<div class="col-12"><label class="form-label">' + label + '</label><div id="productAddonGroups"></div>' +
            '<button type="button" class="btn btn-sm btn-outline-primary mt-2" id="addProductAddonGroup">Add option group</button>' +
            '<div class="form-text">Each group has its own selection rule. For example, require one flavour and allow optional add-ons like Upsize.</div></div>';
    } else if (type === 'file') {
        return '<div class="col-12"><label class="form-label">' + label + '</label><input class="form-control" type="file" name="' + name + '" accept="image/jpeg,image/png,image/webp"><div class="form-text">JPG, PNG, or WebP; maximum 5 MB. The saved photo is cropped to portrait without stretching.</div>' +
            '<div class="product-crop-editor d-none" id="productCropEditor">' +
                '<div class="product-crop-heading">POS preview · 3:4 portrait</div>' +
                '<canvas class="product-crop-canvas" id="productCropCanvas" width="900" height="1200" role="img" aria-label="Product image crop preview"></canvas>' +
                '<div class="product-crop-controls"><label for="productCropZoom">Zoom</label><input id="productCropZoom" type="range" min="1" max="3" step="0.01" value="1"><button class="btn btn-sm btn-outline-secondary" type="button" id="resetProductCrop">Reset</button></div>' +
                '<div class="form-text">Drag the photo to reposition it. Use the slider to zoom.</div>' +
                '<div class="product-crop-error d-none" id="productCropError" role="alert"></div>' +
            '</div></div>';
    } else if (type === 'checkbox') {
        control = '<input class="form-check-input" type="checkbox" name="' + name + '"' + (name === 'active' || name === 'is_default' || name === 'track_inventory' ? ' checked' : '') + '>';
        const help = name === 'track_inventory'
            ? '<div class="form-text">Turn off only if this drink should not use ingredient stock. Add-on ingredients can still be tracked.</div>'
            : '';
        return '<div class="col-md-6"><div class="form-check">' + control + '<label class="form-check-label">' + label + '</label></div>' + help + '</div>';
    } else {
        const step = type === 'number' ? ' step="0.001"' : '';
        control = '<input class="form-control" type="' + (type === 'number' ? 'number' : 'text') + '" name="' + name + '"' + step + '>';
    }
    return '<div class="col-md-6"><label class="form-label">' + label + '</label>' + control + '</div>';
}

function escapeCatalogHtml(value) {
    return String(value).replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
}

function optionGroupMarkup(group, index) {
    const selected = (group.addon_ids || []).map(Number);
    const options = (CATALOG_OPTIONS.addons || []).map((option) =>
        '<label class="form-check"><input class="form-check-input" type="checkbox" name="addon_groups[' + index + '][addon_ids][]" value="' + option.value + '"' + (selected.includes(Number(option.value)) ? ' checked' : '') + '> <span class="form-check-label">' + escapeCatalogHtml(option.label) + '</span></label>'
    ).join('');
    return '<div class="card card-body mb-2" data-option-group>' +
        '<div class="d-flex justify-content-between align-items-center mb-2"><strong>Option group ' + (index + 1) + '</strong><button type="button" class="btn btn-sm btn-outline-danger" data-remove-option-group>Remove</button></div>' +
        '<div class="row g-2 mb-2"><div class="col-md-6"><label class="form-label">Group name</label><input class="form-control" name="addon_groups[' + index + '][name]" maxlength="100" value="' + escapeCatalogHtml(group.name || '') + '" placeholder="Flavour or Add-ons"></div>' +
        '<div class="col-md-6"><label class="form-label">Selection rule</label><select class="form-select" name="addon_groups[' + index + '][selection_mode]"><option value="multiple"' + (group.selection_mode !== 'single_required' ? ' selected' : '') + '>Choose any (optional)</option><option value="single_required"' + (group.selection_mode === 'single_required' ? ' selected' : '') + '>Choose one (required)</option></select></div></div>' +
        '<div class="small text-muted mb-1">Options</div>' + (options || '<div class="text-muted-small">Add active options in the Add-ons tab first.</div>') + '</div>';
}

function initializeProductAddonGroups(fields, groups) {
    const container = fields.querySelector('#productAddonGroups');
    const addButton = fields.querySelector('#addProductAddonGroup');
    let nextIndex = 0;
    const addGroup = (group = {}) => {
        container.insertAdjacentHTML('beforeend', optionGroupMarkup(group, nextIndex++));
    };
    (groups || []).forEach(addGroup);
    addButton.addEventListener('click', () => addGroup());
    container.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-option-group]');
        if (button) button.closest('[data-option-group]').remove();
    });
}

function openCatalog(type, data) {
    const fields = document.getElementById('catalogFields');
    fields.innerHTML = CATALOG_FIELDS[type].map(catalogField).join('');
    document.getElementById('catalogTitle').textContent = (data ? 'Edit ' : 'Add ') + type;
    document.getElementById('catalogForm').action = '<?= e(site_url('admin/catalog/save')) ?>/' + type;

    let values = data || {};
    if (data) {
        values = Object.assign({}, data);
        values.id = data.id;
    }

    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = 'id';
    hidden.value = values.id || '';
    fields.appendChild(hidden);

    if (type === 'product' && values.image_path) {
        const preview = document.createElement('div');
        preview.className = 'col-12 d-flex align-items-center gap-3';

        const image = document.createElement('img');
        image.className = 'catalog-image-preview';
        image.src = PRODUCT_IMAGE_URL + '/' + encodeURIComponent(values.image_path);
        image.alt = 'Current product image';
        preview.appendChild(image);

        const removeLabel = document.createElement('label');
        removeLabel.className = 'form-check-label';
        const removeCheckbox = document.createElement('input');
        removeCheckbox.className = 'form-check-input me-2';
        removeCheckbox.type = 'checkbox';
        removeCheckbox.name = 'remove_image';
        removeCheckbox.value = '1';
        removeLabel.appendChild(removeCheckbox);
        removeLabel.appendChild(document.createTextNode('Remove current image'));
        preview.appendChild(removeLabel);
        fields.appendChild(preview);
    }

    Object.keys(values).forEach((key) => {
        const element = fields.querySelector('[name="' + key + '"]');
        if (!element) return;
        if (element.type === 'checkbox') element.checked = Number(values[key]) === 1;
        else element.value = values[key] ?? '';
    });

    if (type === 'product') {
        initializeProductAddonGroups(fields, PRODUCT_ADDON_GROUPS[String(values.id)] || []);
        initializeProductCropper(fields);
    }

    new bootstrap.Modal(document.getElementById('catalogModal')).show();
}

let productCropImage = null;
let productCropObjectUrl = null;
let productCropZoom = 1;
let productCropX = 0;
let productCropY = 0;
let productCropPointer = null;

function initializeProductCropper(fields) {
    if (productCropObjectUrl) URL.revokeObjectURL(productCropObjectUrl);
    productCropImage = null;
    productCropObjectUrl = null;
    productCropZoom = 1;
    productCropX = 0;
    productCropY = 0;
    productCropPointer = null;

    const input = fields.querySelector('[name="image"]');
    const editor = fields.querySelector('#productCropEditor');
    const canvas = fields.querySelector('#productCropCanvas');
    const zoom = fields.querySelector('#productCropZoom');
    const error = fields.querySelector('#productCropError');
    const context = canvas.getContext('2d');

    const showError = (text) => {
        error.textContent = text;
        error.classList.toggle('d-none', text === '');
    };

    const dimensions = () => {
        const scale = Math.max(canvas.width / productCropImage.naturalWidth, canvas.height / productCropImage.naturalHeight) * productCropZoom;
        return {
            width: productCropImage.naturalWidth * scale,
            height: productCropImage.naturalHeight * scale,
        };
    };

    const clampPosition = (size) => {
        productCropX = Math.min(0, Math.max(canvas.width - size.width, productCropX));
        productCropY = Math.min(0, Math.max(canvas.height - size.height, productCropY));
    };

    const draw = () => {
        if (!productCropImage) return;
        const size = dimensions();
        clampPosition(size);
        context.clearRect(0, 0, canvas.width, canvas.height);
        context.fillStyle = '#f1e8dc';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(productCropImage, productCropX, productCropY, size.width, size.height);
    };

    const reset = () => {
        if (!productCropImage) return;
        productCropZoom = 1;
        zoom.value = '1';
        const size = dimensions();
        productCropX = (canvas.width - size.width) / 2;
        productCropY = (canvas.height - size.height) / 2;
        draw();
    };

    input.addEventListener('change', () => {
        const file = input.files[0];
        showError('');
        productCropImage = null;
        editor.classList.add('d-none');
        if (!file) return;

        productCropObjectUrl = URL.createObjectURL(file);
        const image = new Image();
        image.onload = () => {
            productCropImage = image;
            editor.classList.remove('d-none');
            reset();
        };
        image.onerror = () => {
            editor.classList.remove('d-none');
            showError('This image could not be opened. Please choose another JPG, PNG, or WebP image.');
        };
        image.src = productCropObjectUrl;
    });

    zoom.addEventListener('input', () => {
        if (!productCropImage) return;
        const oldSize = dimensions();
        const focusX = (canvas.width / 2 - productCropX) / oldSize.width;
        const focusY = (canvas.height / 2 - productCropY) / oldSize.height;
        productCropZoom = Number(zoom.value);
        const newSize = dimensions();
        productCropX = canvas.width / 2 - focusX * newSize.width;
        productCropY = canvas.height / 2 - focusY * newSize.height;
        draw();
    });

    fields.querySelector('#resetProductCrop').addEventListener('click', reset);
    canvas.addEventListener('pointerdown', (event) => {
        if (!productCropImage) return;
        productCropPointer = { id: event.pointerId, x: event.clientX, y: event.clientY };
        canvas.setPointerCapture(event.pointerId);
        canvas.classList.add('is-dragging');
    });
    canvas.addEventListener('pointermove', (event) => {
        if (!productCropPointer || productCropPointer.id !== event.pointerId) return;
        const bounds = canvas.getBoundingClientRect();
        productCropX += (event.clientX - productCropPointer.x) * canvas.width / bounds.width;
        productCropY += (event.clientY - productCropPointer.y) * canvas.height / bounds.height;
        productCropPointer.x = event.clientX;
        productCropPointer.y = event.clientY;
        draw();
    });
    const stopDragging = () => {
        productCropPointer = null;
        canvas.classList.remove('is-dragging');
    };
    canvas.addEventListener('pointerup', stopDragging);
    canvas.addEventListener('pointercancel', stopDragging);
}

document.getElementById('catalogModal').addEventListener('hidden.bs.modal', () => {
    if (productCropObjectUrl) URL.revokeObjectURL(productCropObjectUrl);
    productCropImage = null;
    productCropObjectUrl = null;
    productCropPointer = null;
});

document.getElementById('catalogForm').addEventListener('submit', async (event) => {
    const form = event.currentTarget;
    const input = form.querySelector('[name="image"]');
    if (!input || input.files.length === 0) return;

    event.preventDefault();
    const canvas = form.querySelector('#productCropCanvas');
    const error = form.querySelector('#productCropError');
    const saveButton = form.querySelector('.modal-footer .btn-primary');
    if (!productCropImage) {
        error.textContent = 'Wait for the photo preview to load, or choose another image.';
        error.classList.remove('d-none');
        error.closest('.product-crop-editor').classList.remove('d-none');
        return;
    }

    saveButton.disabled = true;
    try {
        const blob = await new Promise((resolve, reject) => {
            canvas.toBlob((result) => result ? resolve(result) : reject(new Error('The cropped image could not be created.')), 'image/jpeg', 0.92);
        });
        const baseName = input.files[0].name.replace(/\.[^.]+$/, '') || 'product-photo';
        const croppedFile = new File([blob], baseName + '-crop.jpg', { type: 'image/jpeg' });
        const transfer = new DataTransfer();
        transfer.items.add(croppedFile);
        input.files = transfer.files;
        HTMLFormElement.prototype.submit.call(form);
    } catch (cropError) {
        error.textContent = cropError.message || 'The cropped image could not be created. Please try again.';
        error.classList.remove('d-none');
        saveButton.disabled = false;
    }
});

document.querySelectorAll('[data-add]').forEach((button) => button.addEventListener('click', () => openCatalog(button.dataset.add, null)));
document.querySelectorAll('[data-edit]').forEach((button) => button.addEventListener('click', () => {
    openCatalog(button.dataset.edit, JSON.parse(button.dataset.json));
}));

document.querySelectorAll('[data-bs-toggle="tab"]').forEach((tab) => {
    tab.addEventListener('shown.bs.tab', () => {
        sessionStorage.setItem(CATALOG_TAB_STORAGE_KEY, tab.dataset.bsTarget);
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const savedTarget = sessionStorage.getItem(CATALOG_TAB_STORAGE_KEY);
    const savedTab = savedTarget
        ? document.querySelector('[data-bs-target="' + savedTarget + '"]')
        : null;

    if (savedTab) {
        bootstrap.Tab.getOrCreateInstance(savedTab).show();
    }
});

const drinkSearch = document.getElementById('drink-search');
const drinkCategoryButton = document.getElementById('drink-category-button');
const drinkCategoryOptions = [...document.querySelectorAll('[data-drink-category]')];
const drinkFilterDot = document.getElementById('drink-filter-dot');
const drinkRows = [...document.querySelectorAll('[data-drink-row]')];
const drinkFilterEmpty = document.getElementById('drink-filter-empty');
let selectedDrinkCategory = '';

function filterDrinks() {
    const query = (drinkSearch?.value || '').trim().toLocaleLowerCase();
    let visibleCount = 0;

    drinkRows.forEach((row) => {
        const matchesName = row.dataset.name.includes(query);
        const matchesCategory = selectedDrinkCategory === '' || row.dataset.category === selectedDrinkCategory;
        const visible = matchesName && matchesCategory;
        row.hidden = !visible;
        if (visible) visibleCount++;
    });

    if (drinkFilterEmpty) drinkFilterEmpty.hidden = visibleCount !== 0;
}

drinkSearch?.addEventListener('input', filterDrinks);
drinkCategoryOptions.forEach((option) => {
    option.addEventListener('click', () => {
        selectedDrinkCategory = option.dataset.drinkCategory || '';
        drinkCategoryOptions.forEach((item) => {
            const selected = item === option;
            item.classList.toggle('is-selected', selected);
            item.setAttribute('aria-checked', selected ? 'true' : 'false');
        });
        if (drinkCategoryButton) drinkCategoryButton.classList.toggle('active', selectedDrinkCategory !== '');
        if (drinkFilterDot) drinkFilterDot.hidden = selectedDrinkCategory === '';
        filterDrinks();
        bootstrap.Dropdown.getOrCreateInstance(drinkCategoryButton).hide();
    });
});

document.querySelectorAll('[data-catalog-search]').forEach((input) => {
    const target = document.getElementById(input.dataset.searchTarget);
    if (!target) return;

    const items = [...target.querySelectorAll('[data-catalog-search-item]')];
    const empty = target.querySelector('[data-catalog-search-empty]');
    const filterItems = () => {
        const query = input.value.trim().toLocaleLowerCase();
        let visibleCount = 0;

        items.forEach((item) => {
            const visible = (item.dataset.searchText || '').includes(query);
            item.hidden = !visible;
            if (visible) visibleCount++;
        });

        if (empty) empty.hidden = items.length > 0 ? visibleCount !== 0 : query === '';
    };

    input.addEventListener('input', filterItems);
});
</script>
