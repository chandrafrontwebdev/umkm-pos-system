# Kopi Senja POS

Point-of-sale, stock and employee attendance system for small businesses, built with PHP and MySQL. Demo data is a fictional coffee shop ("Kopi Senja") with realistic menu, staff and a week of sales, so the whole flow can be tried right away.

## Features

- **Two roles** — owner and cashier logins with hashed passwords (`password_hash` / `password_verify`) and sessions
- **Cashier screen** — tap menu items into a cart, cash or QRIS payment, change calculation, printable receipt
- **Automatic stock** — stock drops on every sale inside a database transaction; a sale is rejected when stock is not enough, and every movement is written to a stock log
- **Owner dashboard** — today's sales, last 7 days, best-selling menu, low-stock warnings, staff present today
- **Employee attendance** — clock in / clock out per employee, monthly recap with attendance totals
- **CSV export** — sales report and monthly attendance export that opens cleanly in Excel (semicolon-separated, UTF-8 BOM)
- **Menu & staff management** — add/edit menu items with price and stock, activate/deactivate menu and employees
- **Transaction history** — filter by date, reprint any receipt

## Demo accounts

| Role    | Username | Password   |
|---------|----------|------------|
| Owner   | `owner`  | `owner123` |
| Cashier | `kasir`  | `kasir123` |

Change these before using the system for a real shop.

## Running it locally (XAMPP)

1. Copy this folder into `htdocs`, for example `htdocs/kopi-senja`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin, import `db_kopi_senja.sql`. It creates the `db_kopi_senja` database, 7 tables and the demo data.
4. `koneksi.php` already points at the XAMPP defaults (`localhost`, user `root`, empty password, database `db_kopi_senja`). Adjust it if your setup differs, for example on shared hosting.
5. Open `http://localhost/kopi-senja/` and sign in with a demo account.

## Project structure

```
├── index.php          Owner dashboard
├── kasir.php          Cashier screen and checkout
├── struk.php          Printable receipt
├── transaksi.php      Transaction history with date filter
├── menu.php           Menu and stock management (owner)
├── karyawan.php       Employee list (owner)
├── absensi.php        Clock in/out and monthly attendance recap
├── export.php         CSV export for sales and attendance
├── login.php          Sign in
├── logout.php         Sign out
├── auth.php           Session and role helpers
├── koneksi.php        Database connection
├── navbar.php         Shared navigation
├── footer.php         Shared footer
├── style.css          Clean cafe theme
├── db_kopi_senja.sql  Schema and demo data
├── css/               Bootstrap 5.3.3
└── js/                Bootstrap 5.3.3 bundle
```

## Database

Seven tables: `users`, `karyawan` (employees), `menu`, `transaksi` (sales), `detail_transaksi` (sale items), `absensi` (attendance) and `stok_log` (stock movements). Sale items keep their own copy of the menu name and price, so old receipts stay correct after a menu price changes.

## Tech

PHP (mysqli with prepared statements), MySQL/MariaDB, Bootstrap 5.3.3, vanilla JavaScript for the cart. No build step and no Composer dependencies — it runs on plain shared hosting.

## License

MIT
