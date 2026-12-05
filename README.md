# Trippers Coffee — Web POS & Inventory System

A local, browser-based point-of-sale and inventory system built with CodeIgniter 4, MySQLi, Bootstrap 5, and vanilla JavaScript. Designed for one owner/admin and multiple cashier/barista users on XAMPP.

## Features

- Role-based login with admin and cashier accounts, failed-attempt lockout, and activity logging.
- Shift clock-in/out with opening float and closing count variance.
- POS for dine-in, takeout, and delivery with drink sizes, add-ons, discounts, customers, and delivery fee.
- Recipe-driven ingredient stock deduction, guarded against duplicate deduction.
- Live order queue with `pending` → `preparing` → `ready` → `completed` status flow.
- Customer lookup, signature-based loyalty, and fifth-signature free-drink reward.
- Refund requests with admin approval/rejection; approved refunds restock ingredients once.
- 1-day stock opening/current/waste tracking, stock movements, low-stock warnings.
- Catalog management for categories, products, sizes, add-ons, ingredients, and recipes.
- Trippers Coffee's 37-item menu, including hot/iced coffee options, drink sizes, prices, Extra Shot, Upsize, and Fruit Soda flavors.
- End-of-day reports, CSV exports, printable report, and local SQL backup download.
- Migration, PHP seeder, and ready-to-import SQL dump.

## Requirements

- XAMPP with PHP **8.2+** (CodeIgniter 4.7 requires 8.2), MySQL/MariaDB, Apache.
- PHP extensions: `intl`, `mbstring`, `mysqli`; `sqlite3` and `pdo_sqlite` for tests.
- Composer 2.x (only needed if rebuilding dependencies).

In XAMPP, open `php.ini` and uncomment:

```ini
extension=intl
extension=mbstring
extension=mysqli
```

Restart Apache after changing `php.ini`.

## 1. Put the app on `http://localhost/trippers/`

The project front controller is in `public/`. Add an Apache alias in `httpd-vhosts.conf`:

```apache
Alias /trippers "C:/Users/kervz/OneDrive/Desktop/Trippers ver 2/public"

<Directory "C:/Users/kervz/OneDrive/Desktop/Trippers ver 2/public">
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
```

Make sure `mod_rewrite` is enabled, then restart Apache.

For a quick CLI test instead, temporarily set `app.baseURL = 'http://localhost:8080/'` in `.env` and run:

```powershell
php spark serve --port 8080
```

Then open `http://localhost:8080/`.

## 2. Database setup

Start MySQL in XAMPP, then choose one method.

### Method A — import the prepared SQL file

Import `trippers_db.sql` through phpMyAdmin, or run:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root < trippers_db.sql
```

This creates and populates `trippers_coffee_pos` with demo data. An older local database named `trippers_db` is left untouched.

### Method B — migrate and seed

Create an empty `trippers_coffee_pos` database, then run from the project root:

```powershell
php spark migrate
php spark db:seed TrippersSeeder
```

The seeder clears and rebuilds the POS tables, so only use it on a fresh or disposable database.

### Update an existing installation

To replace the demo POS menu without clearing users, customers, or order history, run:

```powershell
php spark migrate
```

This adds the current Trippers Coffee menu and deactivates the old demo catalog. Do **not** run the seeder on a live database; it clears POS data. Configure product ingredient recipes in **Catalog & Recipes**, then open daily stock quantities before relying on automatic stock deductions.

In **Catalog & Recipes → Drinks**, edit a drink to add option groups. Each group can allow any number of selections or require exactly one. Create options in the **Add-ons** tab first. For example, Fruit Soda can have a required **Flavour** group and an optional **Add-ons** group with Upsize, while coffee drinks can have an optional group with Extra Shot and Upsize.

## 3. Configuration

`.env` is already configured for:

```ini
app.baseURL = 'http://localhost/trippers/'
app.appTimezone = 'Asia/Manila'
database.default.database = trippers_coffee_pos
database.default.username = root
database.default.password =
```

Copy `.env.example` to `.env` if you need to recreate it.

## Demo logins

| Role | Username | Password |
|---|---|---|
| Admin / Owner | `admin` | `admin123` |
| Cashier / Barista | `cashier` | `cashier123` |

Change these passwords before any real use. Admin users can reset passwords from **Users & Access**.

## Main routes

Shared after login:

- `dashboard`
- `shifts`
- `pos`
- `pos/orders`
- `customers`
- `refunds`

Admin only:

- `admin/inventory`
- `admin/inventory/movements`
- `admin/catalog`
- `admin/reports`
- `admin/refunds/review/{id}`
- `admin/users`
- `admin/activity`

## Daily workflow

1. **Clock in** on the Shifts page with the opening cash count.
2. **Open daily stock** on the Inventory page for each ingredient.
3. **Build catalog** on the Catalog page: categories, products, sizes, add-ons, ingredients, and recipes.
4. **Create orders** on POS: choose type, drink, size, add-ons, discount, and customer.
5. **Move the order queue** through preparing → ready → completed.
6. **Finalize payment** with cash, GCash, card, or Maya, then print/view the receipt.
7. **Collect signatures**; the fifth signature unlocks a reward and subsequent rewards decrement the count.
8. **Log waste or adjustments** from Inventory.
9. **Review refunds** as admin; approval restocks ingredients once.
10. **Clock out** with the closing cash count.
11. **Run end-of-day reports**, export CSV, and download the SQL backup.

## Stock engine

`app/Libraries/InventoryService.php` owns stock behavior:

- Opening stock is saved per ingredient per date.
- Completing/finalizing an order deducts recipe quantities once using `orders.stock_deducted`.
- Editing an order before completion reverses then reapplies deductions.
- Cancelling or an approved refund restocks ingredients and sets `stock_deducted = 2`.
- All changes are recorded in `stock_movements` and `activity_logs`.

## Backup and restore

- Download a SQL dump from **End-of-Day Reports → Download SQL backup**.
- Restore through phpMyAdmin after creating/emptying `trippers_coffee_pos`.
- Or stop Apache and MySQL, replace `C:\xampp\mysql\data\trippers_coffee_pos` with the backed-up folder, then restart both services.

## Verification commands

```powershell
php -l app/Controllers/PosController.php
php spark routes
php spark migrate:status
```

## Project layout

- `app/Controllers` — auth, POS, shifts, inventory, catalog, customers, refunds, reports, admin.
- `app/Models` — one model per table.
- `app/Libraries/InventoryService.php` — transactional stock engine.
- `app/Filters` — `auth` and `role` guards.
- `app/Database/Migrations` — full schema migration.
- `app/Database/Seeds/TrippersSeeder.php` — PHP demo-data seeder.
- `app/Helpers/trippers_helper.php` — money, status badges, activity logging.
- `app/Views` — Bootstrap views, including printable receipt/report.
- `public/assets` — CSS and POS JavaScript.
- `trippers_db.sql` — ready-to-import MySQL dump.
