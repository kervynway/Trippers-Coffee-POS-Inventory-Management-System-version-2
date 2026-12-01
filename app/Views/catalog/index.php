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
$options['sizes'] = array_map(static fn ($row) => [
    'value' => (int) $row['id'], 'label' => $row['product_name'] . ' · ' . $row['name'],
], $sizes);
?>

<div class="d-flex justify-content-between align-items-end mb-3">
    <div><h4 class="mb-0">Catalog & Recipes</h4><div class="text-muted-small">Manage drinks, sizes, add-ons, ingredients, and exact recipe quantities.</div></div>
    <button class="btn btn-outline-primary btn-sm" data-add="recipe">Add recipe line</button>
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
        <div class="card"><div class="card-header d-flex justify-content-between"><span>Categories</span><button class="btn btn-sm btn-primary" data-add="category">Add category</button></div>
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Name</th><th>Slug</th><th>Order</th><th>Active</th><th></th></tr></thead><tbody>
        <?php foreach ($categories as $row): ?>
            <tr><td><?= (int) $row['id'] ?></td><td><?= e($row['name']) ?></td><td><?= e($row['slug']) ?></td><td><?= (int) $row['sort_order'] ?></td><td><?= $row['active'] ? 'Yes' : 'No' ?></td>
            <td class="text-end">
                <button class="btn btn-sm btn-outline-primary" data-edit="category" data-json="<?= e(json_encode($row)) ?>">Edit</button>
                <form class="d-inline" method="post" action="<?= e(site_url('admin/catalog/delete/category/' . $row['id'])) ?>" data-confirm="Delete this category?"><button class="btn btn-sm btn-outline-danger">Delete</button></form>
            </td></tr>
        <?php endforeach; ?>
        </tbody></table></div></div>
    </div>

    <div class="tab-pane fade" id="tab-product">
        <div class="card"><div class="card-header d-flex justify-content-between"><span>Drinks</span><button class="btn btn-sm btn-primary" data-add="product">Add drink</button></div>
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Photo</th><th>Name</th><th>Category</th><th class="text-end">Base price</th><th>Active</th><th></th></tr></thead><tbody>
        <?php foreach ($products as $row): ?>
            <tr><td><?= (int) $row['id'] ?></td><td>
                <?php if (! empty($row['image_path'])): ?>
                    <img class="catalog-product-thumb" src="<?= e(site_url('product-image/' . rawurlencode($row['image_path']))) ?>" alt="<?= e($row['name']) ?>" loading="lazy">
                <?php else: ?>
                    <span class="text-muted-small">No photo</span>
                <?php endif; ?>
            </td><td><?= e($row['name']) ?></td><td><?= e($row['category_name']) ?></td><td class="text-end"><?= e(money($row['base_price'])) ?></td><td><?= $row['active'] ? 'Yes' : 'No' ?></td>
            <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-edit="product" data-json="<?= e(json_encode($row)) ?>">Edit</button>
            <form class="d-inline" method="post" action="<?= e(site_url('admin/catalog/delete/product/' . $row['id'])) ?>" data-confirm="Delete this drink?"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
        <?php endforeach; ?>
        </tbody></table></div></div>
    </div>

    <div class="tab-pane fade" id="tab-size">
        <div class="card"><div class="card-header d-flex justify-content-between"><span>Size variants</span><button class="btn btn-sm btn-primary" data-add="size">Add size</button></div>
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Drink</th><th>Size</th><th class="text-end">Adjustment</th><th>Default</th><th></th></tr></thead><tbody>
        <?php foreach ($sizes as $row): ?>
            <tr><td><?= (int) $row['id'] ?></td><td><?= e($row['product_name']) ?></td><td><?= e($row['name']) ?></td><td class="text-end"><?= e(money($row['price_adjustment'])) ?></td><td><?= $row['is_default'] ? 'Yes' : 'No' ?></td>
            <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-edit="size" data-json="<?= e(json_encode($row)) ?>">Edit</button>
            <form class="d-inline" method="post" action="<?= e(site_url('admin/catalog/delete/size/' . $row['id'])) ?>" data-confirm="Delete this size?"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
        <?php endforeach; ?>
        </tbody></table></div></div>
    </div>

    <div class="tab-pane fade" id="tab-addon">
        <div class="card"><div class="card-header d-flex justify-content-between"><span>Add-ons</span><button class="btn btn-sm btn-primary" data-add="addon">Add add-on</button></div>
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Name</th><th class="text-end">Price</th><th>Active</th><th></th></tr></thead><tbody>
        <?php foreach ($addons as $row): ?>
            <tr><td><?= (int) $row['id'] ?></td><td><?= e($row['name']) ?></td><td class="text-end"><?= e(money($row['price'])) ?></td><td><?= $row['active'] ? 'Yes' : 'No' ?></td>
            <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-edit="addon" data-json="<?= e(json_encode($row)) ?>">Edit</button>
            <form class="d-inline" method="post" action="<?= e(site_url('admin/catalog/delete/addon/' . $row['id'])) ?>" data-confirm="Delete this add-on?"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
        <?php endforeach; ?>
        </tbody></table></div></div>
    </div>

    <div class="tab-pane fade" id="tab-ingredient">
        <div class="card"><div class="card-header d-flex justify-content-between"><span>Raw ingredients</span><button class="btn btn-sm btn-primary" data-add="ingredient">Add ingredient</button></div>
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Name</th><th>Unit</th><th class="text-end">Low threshold</th><th></th></tr></thead><tbody>
        <?php foreach ($ingredients as $row): ?>
            <tr><td><?= (int) $row['id'] ?></td><td><?= e($row['name']) ?></td><td><?= e($row['unit']) ?></td><td class="text-end"><?= e($row['low_stock_threshold']) ?></td>
            <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-edit="ingredient" data-json="<?= e(json_encode($row)) ?>">Edit</button>
            <form class="d-inline" method="post" action="<?= e(site_url('admin/catalog/delete/ingredient/' . $row['id'])) ?>" data-confirm="Delete this ingredient?"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
        <?php endforeach; ?>
        </tbody></table></div></div>
    </div>

    <div class="tab-pane fade" id="tab-recipe">
        <div class="card"><div class="card-header"><span>Recipe lines</span></div>
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Drink / Add-on</th><th>Size</th><th>Ingredient</th><th class="text-end">Quantity</th><th></th></tr></thead><tbody>
        <?php foreach ($recipes as $row): ?>
            <tr>
                <td><?= (int) $row['id'] ?></td>
                <td><?= e($row['addon_name'] ?? $row['product_name'] ?? '—') ?></td>
                <td><?= e($row['size_name'] ?? 'Any') ?></td>
                <td><?= e($row['ingredient_name']) ?> <span class="text-muted-small"><?= e($row['unit']) ?></span></td>
                <td class="text-end"><?= e($row['quantity']) ?></td>
                <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-edit="recipe" data-json="<?= e(json_encode($row)) ?>">Edit</button>
                <form class="d-inline" method="post" action="<?= e(site_url('admin/catalog/delete/recipe/' . $row['id'])) ?>" data-confirm="Delete this recipe line?"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div></div>
    </div>
</div>

<div class="modal fade" id="catalogModal" tabindex="-1">
    <div class="modal-dialog">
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
const CATALOG_TAB_STORAGE_KEY = 'trippers.catalog.activeTab';
const CATALOG_FIELDS = {
    category: [
        ['name', 'Name', 'text'], ['description', 'Description', 'text'],
        ['sort_order', 'Sort order', 'number'], ['active', 'Active', 'checkbox']
    ],
    product: [
        ['category_id', 'Category', 'select', 'categories'], ['name', 'Name', 'text'],
        ['description', 'Description', 'text'], ['base_price', 'Base price', 'number'],
        ['sort_order', 'Sort order', 'number'], ['active', 'Active', 'checkbox'],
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
        ['product_id', 'Drink', 'selectOptional', 'products'],
        ['size_id', 'Size', 'selectOptional', 'sizes'],
        ['addon_id', 'Add-on (leave blank for a drink)', 'selectOptional', 'addons'],
        ['ingredient_id', 'Ingredient', 'select', 'ingredients'],
        ['quantity', 'Quantity per serving', 'number'], ['notes', 'Notes', 'text']
    ]
};

function catalogField(definition) {
    const [name, label, type, source] = definition;
    let control;
    if (type === 'select' || type === 'selectOptional') {
        const options = (CATALOG_OPTIONS[source] || []).map((option) =>
            '<option value="' + option.value + '">' + option.label.replace(/"/g, '&quot;') + '</option>').join('');
        control = '<select class="form-select" name="' + name + '">' + (type === 'selectOptional' ? '<option value="">— None —</option>' : '') + options + '</select>';
    } else if (type === 'file') {
        return '<div class="col-12"><label class="form-label">' + label + '</label><input class="form-control" type="file" name="' + name + '" accept="image/jpeg,image/png,image/webp"><div class="form-text">JPG, PNG, or WebP; maximum 5 MB.</div></div>';
    } else if (type === 'checkbox') {
        control = '<input class="form-check-input" type="checkbox" name="' + name + '"' + (name === 'active' || name === 'is_default' ? ' checked' : '') + '>';
        return '<div class="col-md-6"><div class="form-check">' + control + '<label class="form-check-label">' + label + '</label></div></div>';
    } else {
        const step = type === 'number' ? ' step="0.001"' : '';
        control = '<input class="form-control" type="' + (type === 'number' ? 'number' : 'text') + '" name="' + name + '"' + step + '>';
    }
    return '<div class="col-md-6"><label class="form-label">' + label + '</label>' + control + '</div>';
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

    new bootstrap.Modal(document.getElementById('catalogModal')).show();
}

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
</script>
