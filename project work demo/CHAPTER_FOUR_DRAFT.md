# CHAPTER FOUR
# SYSTEM IMPLEMENTATION, RESULTS AND DISCUSSION

## 4.1 Introduction
This chapter presents the implementation of ShopWise, a web-based working-capital intelligence system developed for small and medium-sized enterprises in Accra. It describes the implemented requirements, development environment, architecture, database, user interface, major modules, inflation-response tools, validation and security controls. The chapter also provides a framework for presenting system-testing and user-evaluation results. The system was implemented to organise day-to-day business records and provide decision support for cash, inventory, receivables, payables, expenses and changing replacement costs.

## 4.2 Implemented Requirements
The implemented functional requirements include SME registration and authentication, product and stock management, sales, purchases, expenses, customer receivables, supplier payables, cash and Mobile Money tracking, supplier quotations, financial reporting, price monitoring, restock planning, replacement-cost outlooks, inflation exposure analysis and what-if scenario testing. The non-functional requirements include mobile responsiveness, clear navigation, input validation, privacy, maintainability, low external dependency, accessibility and secure handling of business records.

## 4.3 Development Environment
The system was developed as a PHP web application. XAMPP supplied Apache, PHP, MariaDB and phpMyAdmin for local development on an Apple-silicon Mac. Git and GitHub were used for source control. The interface was implemented with HTML5, CSS3 and JavaScript, while server-side processing and business rules were implemented with PHP. MariaDB/MySQL was used to store user and transaction records.

## 4.4 System Architecture
ShopWise follows a three-tier architecture. The presentation layer consists of responsive pages, forms, cards, charts and navigation. The application layer contains authentication, validation, transaction processing, inventory calculations, reporting, forecasts and scenario calculations. The data layer contains relational tables accessed through PDO prepared statements. Separating these responsibilities makes the interface easier to change without redesigning the accounting logic or database.

## 4.5 Database Implementation
The database stores users, customers, suppliers, products, sales, sale items, purchases, purchase items, expenses, equity, payments, cash movements, product-price history and supplier quotations. Header-and-detail structures are used for sales and purchases. The `cash_movements` table acts as a Cash and Mobile Money ledger. The `price_history` table supports cost-change analysis and replacement-cost projections. Each business record is associated with a user identifier to separate the records of different SMEs.

## 4.6 User Interface Implementation
The interface uses UPSA-inspired navy-blue and gold colours. A fixed desktop sidebar provides access to the major modules, while smaller screens use bottom navigation. Forms use large controls and plain labels. Cards, alerts, charts and animated transitions present important information without changing the underlying business data. A reduced-motion option is respected for users whose devices request fewer animations.

## 4.7 System Modules
### 4.7.1 Registration and Authentication
Registration captures the owner’s name, business name, Ghana telephone number, password and opening balances. Ghana telephone numbers are normalised to the `+233` international format. Names are restricted to appropriate alphabetic characters, while business names may contain letters and numbers. Passwords require at least eight characters with a letter and a number and are stored as hashes. Login verifies the hash and regenerates the session identifier.

### 4.7.2 Product and Inventory Management
The product module records units, quantities, average costs, latest costs, selling prices and reorder levels. Purchases increase stock and update weighted-average cost. Sales reduce stock and recognise cost of goods sold. Low-stock alerts and estimated stock-cover days support replenishment decisions.

### 4.7.3 Sales, Purchases and Expenses
The sales module supports cash, Mobile Money, part-paid and credit transactions with multiple products. The purchase module supports cash and credit purchases and links purchases to suppliers. The expense module stores operating expenses by category. Money movements are recorded automatically so the cash book remains linked to the underlying transactions.

### 4.7.4 Receivables, Payables and Cash
Customer and supplier modules display outstanding balances and due dates and allow part payments. The cash module combines Cash and Mobile Money balances and presents amounts expected from customers and amounts due to suppliers over the next seven days.

### 4.7.5 Dashboard and Reports
The dashboard shows working capital, stock value, receivables, payables, current sales, profit and alerts. Animated charts present recent sales and expenses and the composition of business value. The reporting module generates the income statement, statement of financial position, cash-flow summary and selected ratios.

## 4.8 Inflation-Response Decision Support
### 4.8.1 Price and Restock Planning
The system compares the latest product cost with its previous cost. It recommends a selling price that preserves the SME’s selected target margin. The restock planner considers current quantity, reorder level, recent sales velocity, latest cost, available money and near-term supplier obligations.

### 4.8.2 Replacement-Cost Outlook
The price-outlook module uses the enterprise’s own purchase-cost history to estimate a product’s cost after thirty days. The calculation derives a compound daily movement from historical observations and limits extreme assumptions. The result is labelled as an estimate rather than a guaranteed prediction.

### 4.8.3 Inflation Exposure
The exposure module identifies products with rising costs, calculates inventory value and estimates stock-cover days. This allows management attention to be directed toward items that combine high replacement-cost pressure with limited stock.

### 4.8.4 Supplier Quotations
Supplier quotations are stored by product, supplier, amount and date. The SME can compare likely replacement costs before making a purchase decision.

### 4.8.5 What-if Analysis
The scenario module allows changes to supplier costs, sales, expenses and receivable collection to be tested. The resulting projected sales, costs, profit and cash position support short-term planning under inflationary pressure.

## 4.9 Security and Validation
Security controls include password hashing, prepared SQL statements, output escaping, CSRF tokens, session regeneration and per-user filtering. Server-side validation is applied even where browser validation exists. Monetary inputs are constrained to valid ranges, dates are parsed using a fixed format and telephone numbers are normalised consistently.

## 4.10 System Testing
Testing should be reported at unit, integration, system and user-acceptance levels. Important test cases include valid registration, rejection of malformed telephone numbers, rejection of weak passwords, login, product creation, inventory changes after sales and purchases, credit balances, cash movements, suggested prices, forecasts, scenario outputs, supplier quotations and prevention of cross-user access.

### Proposed Test Summary
| Test ID | Module | Test case | Expected result | Status |
|---|---|---|---|---|
| TC01 | Registration | Valid `+233` telephone and strong password | Account created | To be tested |
| TC02 | Registration | Telephone contains letters | Submission rejected | To be tested |
| TC03 | Login | Correct telephone and password | Dashboard opens | To be tested |
| TC04 | Sales | Record cash sale | Stock reduces and cash increases | To be tested |
| TC05 | Purchases | Record purchase | Stock and cost history update | To be tested |
| TC06 | Credit sale | Part-paid sale | Receivable is created | To be tested |
| TC07 | Restock | Quantity reaches reorder level | Low-stock recommendation appears | To be tested |
| TC08 | Forecast | Product has sufficient cost history | Thirty-day outlook appears | To be tested |
| TC09 | Scenario | Increase supplier costs | Projected profit/cash recalculates | To be tested |
| TC10 | Security | User requests another user’s record | Access prevented by user filtering | To be tested |

## 4.11 Results and Discussion
The implementation demonstrates that working-capital records can be integrated into one mobile-friendly system. Transaction recording updates inventory, cash and credit balances, while reports summarise the resulting position. The inflation-response tools extend ordinary bookkeeping by connecting product-cost history, pricing, supplier information, stock velocity and cash availability. The system therefore addresses the project objective through information organisation and decision support rather than claiming to control inflation or guarantee profitability.

Actual testing data, user-acceptance observations, System Usability Scale scores and interview feedback should be inserted here after field evaluation. Results should be compared with the research objectives and Technology Acceptance Model constructs of perceived usefulness and perceived ease of use.

## 4.12 Limitations
Forecast quality depends on the accuracy and amount of recorded purchase history. Sudden supplier, currency, transport or shortage shocks may not be represented by historical trends. The what-if tool is a simplified planning model rather than a complete financial simulation. The current version supports one owner account per business and requires further evaluation with a wider range of SMEs.

## 4.13 Chapter Summary
This chapter described the implementation of ShopWise, its architecture, database, interface, transaction modules, reporting tools, security controls and inflation-response decision support. It also established the testing framework required to evaluate functionality and usability. The next chapter should present conclusions, recommendations and opportunities for further development after the final evaluation results have been analysed.
