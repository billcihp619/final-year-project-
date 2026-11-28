# ShopWise — Web-Based Working Capital Management System

Built for the Group 19 proposal: a mobile-first web app that helps informal micro-retailers in Accra
record sales, purchases and expenses, track cash/MoMo, stock, receivables and payables, and respond to rising costs.

## Run it (XAMPP)
1. Start **MySQL** in XAMPP.
2. Either copy this folder into `/Applications/XAMPP/xamppfiles/htdocs/shopwise` and open http://localhost/shopwise/
   or run: `/Applications/XAMPP/xamppfiles/bin/php -S localhost:8080 -t .` and open http://localhost:8080
3. Click **Create an account**. The `shopwise` database and tables are created automatically
   (or import `schema.sql` in phpMyAdmin). Settings are in `config.php`.

## Features (mapped to Sprints 1–4 in Table 3.1)
| Area | Pages |
|---|---|
| User accounts (hashed passwords, CSRF protection, per-user data) | `register.php`, `login.php` |
| Sales — cash, MoMo, part-paid or credit, multi-item, undo | `sales.php` |
| Purchases — updates stock, weighted-average cost, latest cost, price history, undo | `purchases.php` |
| Expenses by category | `expenses.php` |
| Stock, low-stock alerts, damaged/lost stock | `products.php` |
| Receivables & payables, due dates, part payments (oldest first) | `customers.php`, `suppliers.php` |
| Cash book, owner capital/drawings, Cash↔MoMo transfers, 7-day cash outlook | `cash.php` |
| Income statement, statement of financial position, cash-flow summary, ratios | `reports.php` |
| Inflation tools: cost-rise alerts, suggested selling prices, restock planner vs available cash | `prices.php` |
| Dashboard with alerts and 7-day chart | `index.php` |

## Accounting notes
- Inventory is valued at weighted-average cost; cost of goods sold uses the average cost at time of sale.
- Stock entered when adding a product counts as owner's capital (no money moves).
- Stock losses are expensed at average cost.
- Every money movement is stored in `cash_movements`, so cash/MoMo balances and the cash book always agree.
- The statement of financial position balances by construction: Assets − Payables = Capital + Profit − Drawings.

## Known limits
- To correct a sale or purchase, **Undo** it and record it again. Undo puts stock, average cost, latest cost
  and money back exactly as before. It is refused when a later customer/supplier payment has been applied to
  that record, or when goods from a purchase have already been sold.
- One user per business; no staff accounts.
