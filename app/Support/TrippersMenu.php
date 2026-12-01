<?php

namespace App\Support;

final class TrippersMenu
{
    /**
     * @return list<array{slug: string, name: string, description: string, sort_order: int}>
     */
    public static function categories(): array
    {
        return [
            ['slug' => 'coffee', 'name' => 'Coffee', 'description' => 'Hot or iced, 16 oz', 'sort_order' => 1],
            ['slug' => 'non-coffee', 'name' => 'Non-Coffee', 'description' => '16 oz', 'sort_order' => 2],
            ['slug' => 'premium-non-coffee', 'name' => 'Premium Non-Coffee', 'description' => '16 oz', 'sort_order' => 3],
            ['slug' => 'frappe', 'name' => 'Frappe', 'description' => '22 oz', 'sort_order' => 4],
            ['slug' => 'ube-series', 'name' => 'Ube Series', 'description' => '16 oz', 'sort_order' => 5],
            ['slug' => 'matcha-series', 'name' => 'Matcha Series', 'description' => '16 oz', 'sort_order' => 6],
        ];
    }

    /**
     * @return list<array{category: string, name: string, slug: string, price: float, sizes: list<array{name: string, is_default: int}>}>
     */
    public static function products(): array
    {
        $coffeeSizes = [
            ['name' => 'Hot 16oz', 'is_default' => 1],
            ['name' => 'Iced 16oz', 'is_default' => 0],
        ];
        $sixteenOz = [['name' => '16oz', 'is_default' => 1]];
        $twentyTwoOz = [['name' => '22oz', 'is_default' => 1]];

        return [
            ['category' => 'coffee', 'name' => 'Cafe Latte', 'slug' => 'cafe-latte', 'price' => 49.00, 'sizes' => $coffeeSizes],
            ['category' => 'coffee', 'name' => 'Americano', 'slug' => 'americano', 'price' => 49.00, 'sizes' => $coffeeSizes],
            ['category' => 'coffee', 'name' => 'Vietnamese', 'slug' => 'vietnamese', 'price' => 59.00, 'sizes' => $coffeeSizes],
            ['category' => 'coffee', 'name' => 'Spanish Latte', 'slug' => 'spanish-latte', 'price' => 59.00, 'sizes' => $coffeeSizes],
            ['category' => 'coffee', 'name' => 'Mocha Latte', 'slug' => 'mocha-latte', 'price' => 59.00, 'sizes' => $coffeeSizes],
            ['category' => 'coffee', 'name' => 'White Mocha', 'slug' => 'white-mocha', 'price' => 59.00, 'sizes' => $coffeeSizes],
            ['category' => 'coffee', 'name' => 'Caramel Latte', 'slug' => 'caramel-latte', 'price' => 59.00, 'sizes' => $coffeeSizes],
            ['category' => 'coffee', 'name' => 'Hazelnut', 'slug' => 'hazelnut', 'price' => 59.00, 'sizes' => $coffeeSizes],
            ['category' => 'coffee', 'name' => 'Caramel Hazelnut', 'slug' => 'caramel-hazelnut', 'price' => 69.00, 'sizes' => $coffeeSizes],
            ['category' => 'coffee', 'name' => 'Caramel Macchiato', 'slug' => 'caramel-macchiato', 'price' => 69.00, 'sizes' => $coffeeSizes],
            ['category' => 'coffee', 'name' => 'Caramel Mocha', 'slug' => 'caramel-mocha', 'price' => 69.00, 'sizes' => $coffeeSizes],
            ['category' => 'coffee', 'name' => 'Salted Caramel', 'slug' => 'salted-caramel', 'price' => 69.00, 'sizes' => $coffeeSizes],
            ['category' => 'coffee', 'name' => 'French Vanilla', 'slug' => 'french-vanilla', 'price' => 69.00, 'sizes' => $coffeeSizes],

            ['category' => 'non-coffee', 'name' => 'Iced Choco', 'slug' => 'iced-choco', 'price' => 49.00, 'sizes' => $sixteenOz],
            ['category' => 'non-coffee', 'name' => 'Strawberry Latte', 'slug' => 'strawberry-latte', 'price' => 49.00, 'sizes' => $sixteenOz],
            ['category' => 'non-coffee', 'name' => 'Strawberry Oreo', 'slug' => 'strawberry-oreo', 'price' => 59.00, 'sizes' => $sixteenOz],
            ['category' => 'non-coffee', 'name' => 'Cookies and Cream', 'slug' => 'cookies-and-cream', 'price' => 59.00, 'sizes' => $sixteenOz],
            ['category' => 'non-coffee', 'name' => 'Choco Hazelnut', 'slug' => 'choco-hazelnut', 'price' => 59.00, 'sizes' => $sixteenOz],
            ['category' => 'non-coffee', 'name' => 'Fruit Soda', 'slug' => 'fruit-soda', 'price' => 49.00, 'sizes' => $sixteenOz],
            ['category' => 'non-coffee', 'name' => 'Vanilla Strawberry', 'slug' => 'vanilla-strawberry', 'price' => 59.00, 'sizes' => $sixteenOz],
            ['category' => 'non-coffee', 'name' => 'White Cookie', 'slug' => 'white-cookie', 'price' => 69.00, 'sizes' => $sixteenOz],

            ['category' => 'premium-non-coffee', 'name' => 'Biscoff Latte', 'slug' => 'biscoff-latte', 'price' => 79.00, 'sizes' => $sixteenOz],
            ['category' => 'premium-non-coffee', 'name' => 'Nutella Latte', 'slug' => 'nutella-latte', 'price' => 79.00, 'sizes' => $sixteenOz],

            ['category' => 'frappe', 'name' => 'Strawberry', 'slug' => 'strawberry-frappe', 'price' => 89.00, 'sizes' => $twentyTwoOz],
            ['category' => 'frappe', 'name' => 'Oreo Matcha', 'slug' => 'oreo-matcha-frappe', 'price' => 89.00, 'sizes' => $twentyTwoOz],
            ['category' => 'frappe', 'name' => 'Cookies and Cream', 'slug' => 'cookies-and-cream-frappe', 'price' => 89.00, 'sizes' => $twentyTwoOz],
            ['category' => 'frappe', 'name' => 'Ube', 'slug' => 'ube-frappe', 'price' => 89.00, 'sizes' => $twentyTwoOz],
            ['category' => 'frappe', 'name' => 'Caramel', 'slug' => 'caramel-frappe', 'price' => 89.00, 'sizes' => $twentyTwoOz],
            ['category' => 'frappe', 'name' => 'Chocolate', 'slug' => 'chocolate-frappe', 'price' => 89.00, 'sizes' => $twentyTwoOz],

            ['category' => 'ube-series', 'name' => 'Ube Latte', 'slug' => 'ube-latte', 'price' => 59.00, 'sizes' => $sixteenOz],
            ['category' => 'ube-series', 'name' => 'Ube Oreo', 'slug' => 'ube-oreo', 'price' => 69.00, 'sizes' => $sixteenOz],
            ['category' => 'ube-series', 'name' => 'Cafe Ube', 'slug' => 'cafe-ube', 'price' => 69.00, 'sizes' => $sixteenOz],
            ['category' => 'ube-series', 'name' => 'Ube Matcha', 'slug' => 'ube-matcha', 'price' => 69.00, 'sizes' => $sixteenOz],

            ['category' => 'matcha-series', 'name' => 'Matcha Latte', 'slug' => 'matcha-latte', 'price' => 59.00, 'sizes' => $sixteenOz],
            ['category' => 'matcha-series', 'name' => 'Oreo Matcha', 'slug' => 'oreo-matcha', 'price' => 59.00, 'sizes' => $sixteenOz],
            ['category' => 'matcha-series', 'name' => 'Dirty Matcha', 'slug' => 'dirty-matcha', 'price' => 59.00, 'sizes' => $sixteenOz],
            ['category' => 'matcha-series', 'name' => 'Matcha Strawberry', 'slug' => 'matcha-strawberry', 'price' => 59.00, 'sizes' => $sixteenOz],
        ];
    }

    /**
     * @return list<array{name: string, price: float, sort_order: int}>
     */
    public static function addons(): array
    {
        return [
            ['name' => 'Extra Shot', 'price' => 10.00, 'sort_order' => 1],
            ['name' => 'Upsize', 'price' => 20.00, 'sort_order' => 2],
            ['name' => 'Green Apple Flavor', 'price' => 0.00, 'sort_order' => 3],
            ['name' => 'Strawberry Flavor', 'price' => 0.00, 'sort_order' => 4],
            ['name' => 'Blueberry Flavor', 'price' => 0.00, 'sort_order' => 5],
            ['name' => 'Lychee Flavor', 'price' => 0.00, 'sort_order' => 6],
        ];
    }
}
