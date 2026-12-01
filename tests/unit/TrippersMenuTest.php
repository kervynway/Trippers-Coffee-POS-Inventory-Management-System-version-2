<?php

use App\Support\TrippersMenu;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class TrippersMenuTest extends CIUnitTestCase
{
    public function testMenuContainsAllListedProductsAndPrices(): void
    {
        $products = array_column(TrippersMenu::products(), null, 'slug');

        $this->assertCount(37, $products);
        $this->assertSame(49.00, $products['cafe-latte']['price']);
        $this->assertSame(69.00, $products['salted-caramel']['price']);
        $this->assertSame(79.00, $products['biscoff-latte']['price']);
        $this->assertSame(89.00, $products['strawberry-frappe']['price']);
        $this->assertSame(69.00, $products['ube-oreo']['price']);
        $this->assertSame(59.00, $products['matcha-latte']['price']);
    }

    public function testCoffeeHasHotAndIcedOptionsAtTheListedSize(): void
    {
        $products = array_column(TrippersMenu::products(), null, 'slug');

        $this->assertSame([
            ['name' => 'Hot 16oz', 'is_default' => 1],
            ['name' => 'Iced 16oz', 'is_default' => 0],
        ], $products['americano']['sizes']);
    }

    public function testOnlyListedAddonsAreActiveMenuOptions(): void
    {
        $this->assertSame([
            ['name' => 'Extra Shot', 'price' => 10.00, 'sort_order' => 1],
            ['name' => 'Upsize', 'price' => 20.00, 'sort_order' => 2],
            ['name' => 'Green Apple Flavor', 'price' => 0.00, 'sort_order' => 3],
            ['name' => 'Strawberry Flavor', 'price' => 0.00, 'sort_order' => 4],
            ['name' => 'Blueberry Flavor', 'price' => 0.00, 'sort_order' => 5],
            ['name' => 'Lychee Flavor', 'price' => 0.00, 'sort_order' => 6],
        ], TrippersMenu::addons());
    }
}
