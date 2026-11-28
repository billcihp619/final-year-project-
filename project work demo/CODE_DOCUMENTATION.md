# ShopWise Technical Documentation

## 1. Purpose
ShopWise is a PHP and MariaDB/MySQL working-capital management system for SMEs. It records transactions, stock, cash, Mobile Money, receivables, payables and operating expenses, then converts those records into dashboards, reports and inflation-response decision support.

## 2. Architecture
- **Presentation layer:** PHP templates, HTML, CSS and JavaScript.
- **Application layer:** PHP validation, accounting calculations, inventory rules, forecasting and scenario logic.
- **Data layer:** MariaDB/MySQL accessed through PHP Data Objects (PDO) and prepared statements.

## 3. Shared files
### `config.php`
Defines database connection values, the application name, currency and the Africa/Accra timezone. Environment variables can override the local XAMPP defaults.

### `includes/init.php`
Loads configuration, helper functions and the database layer. It starts the session, identifies the current user, protects private pages and checks CSRF tokens.

### `includes/db.php`
Creates one reusable PDO connection. The helper functions `q`, `rows`, `row`, `val` and `last_id` standardise database access. `move_money` writes every inflow or outflow to the cash book. `balances` calculates Cash and Mobile Money balances from those movements.

### `includes/helpers.php`
Contains output escaping, money and quantity formatting, Ghana telephone normalisation, name validation, date validation, redirects, flash messages, CSRF protection, account controls and SVG icons.

### `includes/header.php` and `includes/footer.php`
Provide the shared page shell, UPSA-colour navigation, responsive desktop sidebar, mobile navigation and linked visual/animation assets.

## 4. Authentication
### `register.php`
Validates the SME owner’s name, business name, Ghana phone number and password. Phone numbers are stored in international `+233` format. Passwords are hashed before storage. Opening Cash and Mobile Money are recorded as owner capital and corresponding cash movements.

### `login.php`
Normalises the submitted Ghana phone number, retrieves the matching user and checks the submitted password using `password_verify`. The session identifier is regenerated after successful authentication.

### `logout.php`
Checks the CSRF token, removes the user session and returns the user to the login page.

## 5. Core transaction modules
### `products.php`
Creates and updates product records, opening stock, selling prices, cost prices and reorder levels. Stock losses are recorded at weighted-average cost.

### `sales.php`
Records cash, Mobile Money, part-paid and credit sales. Each sale stores line items, reduces stock, calculates cost of goods sold and records money received.

### `purchases.php`
Records inventory purchases, supplier credit and payments. It increases stock, updates weighted-average cost, stores the latest and previous costs and adds entries to `price_history`.

### `expenses.php`
Records operating expenses by category and reduces Cash or Mobile Money where applicable.

### `customers.php` and `suppliers.php`
Display receivables and payables, due dates and part payments. Payments are applied to the oldest outstanding transactions first.

### `cash.php`
Provides the cash book, owner capital, drawings, Cash-to-MoMo transfers and a seven-day liquidity view.

## 6. Reporting and dashboard
### `index.php`
Calculates working capital, stock value, receivables, payables, daily sales, daily profit, alerts and seven-day sales/expense trends.

### `reports.php`
Generates an income statement, statement of financial position, cash-flow summary and basic liquidity/performance ratios.

### Dashboard chart JavaScript
`dashboard-charts.js` converts PHP-rendered dashboard values into animated line, area and doughnut charts without sending financial data to an external service.

## 7. Inflation-response tools
### `prices.php`
Calculates suggested selling prices from the latest replacement cost and the user’s target margin. It also recommends restock quantities using recent sales velocity and available cash after near-term supplier obligations.

### `forecast.php`
Uses recorded purchase-cost history to produce a thirty-day replacement-cost outlook. The estimate uses the compound daily rate between the earliest and latest available observations, capped to limit extreme daily assumptions. It is decision support, not a guaranteed market forecast.

### `scenario.php`
Lets an SME test assumptions about supplier-cost increases, sales reductions, expense increases and receivable collection. The page calculates projected sales, costs, profit and cash position.

### `exposure.php`
Ranks products by recent cost pressure and shows inventory value and estimated days of stock cover.

### `supplier_quotes.php`
Stores quotations from different suppliers so the SME can compare expected replacement costs before purchasing.

## 8. Database tables
- `users`: account and target-margin information.
- `customers`, `suppliers`: trading-party records.
- `products`: quantities, costs, prices and reorder levels.
- `sales`, `sale_items`: sales headers and line items.
- `purchases`, `purchase_items`: purchase headers and line items.
- `expenses`: operating expenses.
- `equity`: capital and drawings.
- `payments`: customer and supplier part payments.
- `cash_movements`: complete Cash and Mobile Money ledger.
- `price_history`: historical product replacement costs.
- `supplier_quotes`: supplier quotations by product and date.

## 9. Security controls
- Password hashing and verification.
- PDO prepared statements.
- Per-user filtering through `user_id`.
- CSRF tokens for state-changing requests.
- Session regeneration after login.
- HTML output escaping.
- Server-side validation of identity, phone and monetary inputs.

## 10. Testing focus
Test registration, login, validation, product creation, cash/credit sales, inventory updates, purchases, weighted-average costing, expenses, receivables, payables, cash transfers, reports, forecasts, supplier quotes, scenario calculations and cross-user data isolation.
