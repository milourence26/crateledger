# CrateLedger — Inventory Management System

**CrateLedger** is a modern, portfolio-ready Inventory Management System built strictly with **PHP, MySQL, Vanilla JavaScript, HTML5, CSS3, and Bootstrap 5.3** — zero frameworks, zero build steps, and full mobile/tablet/desktop responsiveness.

## System Operations Flow

```mermaid
flowchart LR
    A["1. Organize Categories<br/>categories.php"] --> B["2. Manage Products<br/>products.php"]
    B --> C["3. Stock In &amp; Out<br/>stock.php (PDO FOR UPDATE)"]
    C --> D["4. Low-Stock Alerts<br/>Header Drawer &amp; Dashboard"]
    D -- "1-Click Restock" --> C
    C --> E["5. Sales Reports &amp; CSV<br/>reports.php (Inline SVG)"]
    B -. "Product History" .-> C
```

## Key Features

- **Product & Category CRUD:** Search, filter (including category drill-downs and **Archived** product view with 1-click **Restore**), sort, paginate, create, edit, and delete with dual client + server validation, optional MIME-validated photo uploads, live unit margin preview, guarded category deletion, **Inventory Stock Sheet CSV export**, and a slide-over **Product Movement History** drawer.
- **Transactional Stock-In & Stock-Out Ledger:** Atomic MySQL transactions (`FOR UPDATE`) prevent race conditions and negative stock balances, paired with live projected-balance previews, full audit trails, and **1-click accounting reversal** entries (`REV-#`) for safely undoing typos.
- **Live Low-Stock Notifications:** Header alert drawer and filterable Dashboard alert card (`All` / `Low` / `Out`) with 1-click **Restock** shortcuts pre-filling the exact SKU and suggested quantity.
- **Interactive Dashboard & Sales Reports:** Unified 5-metric KPI strip, Stock Overview Heatmap/List toggle, dual-bar Stock-In/Out + Net Stock SVG chart, Sales Reports with date/category filters, print layout, and formula-injection-safe CSV export.
- **Interactive Operations Flow, Multi-Currency & Light/Dark Theme:** One-click topbar **Operations Flow** pipeline viewer, live **Multi-Currency switcher** (`USD $`, `PHP ₱`, `EUR €`, `GBP £`, `JPY ¥`, `SGD S$`) with base-USD storage, and a persistent Light/Dark mode toggle with WCAG 2.2 AA contrast.
- **Non-Blocking Demo Login + Optional Strict Auth/RBAC:** Opens into Guest Preview by default so reviewers are never blocked, with 1-click **Demo Login**, sliding-window login rate limiting, CSRF protection, and an optional `APP_REQUIRE_AUTH=true` flag for strict login & Admin/Staff RBAC enforcement.

## Tech Stack

- **Backend:** PHP 8.2+ (Native PDO / `pdo_mysql`, Sessions, CSRF, `password_hash`)
- **Database:** MySQL 8.0+ / MariaDB 10.4+ (InnoDB, `utf8mb4`)
- **Frontend:** Vanilla JavaScript (ES6+), Semantic HTML5, Custom CSS3 (`Manrope` + `IBM Plex Mono`), Bootstrap 5.3
- **CI:** GitHub Actions (`.github/workflows/ci.yml`)

## Quick Start (3 Steps)

### 1. Configure Environment
Copy `.env.example` to `.env` and update MySQL credentials if needed (defaults work out-of-the-box with local XAMPP/Laragon MySQL). Set `APP_REQUIRE_AUTH=true` for production strict-auth mode.

```bash
cp .env.example .env
```

### 2. Initialize & Seed Database
Run the portable PHP PDO setup script (no `mysql` CLI required):

```bash
php setup.php
```

> Pass `php setup.php --reset` anytime to reset back to fresh seeded demo data.

### 3. Start Local Server

```bash
php -S 127.0.0.1:8000
```

Open `http://127.0.0.1:8000` in your browser.

### Optional Demo Credentials
- **1-Click Demo Login:** Click **Demo Login** in the top bar, sidebar, or `/login.php`.
- **Admin:** `maya.chen@crateledger.local` / `DemoPass123!`
- **Staff (RBAC-restricted deletes):** `devon.brooks@crateledger.local` / `StaffPass123!`

## Running Tests

```bash
php tests/run_tests.php
```

## Project Structure

```text
crateledger/
├── .github/workflows/ci.yml   # PHP lint + MySQL 8 integration CI
├── index.php                  # Dashboard (KPIs, Heatmap/List, Alerts, Movement SVG)
├── products.php               # Product Catalog CRUD & Movement History Drawer
├── categories.php             # Category Management CRUD & Drill-Downs
├── stock.php                  # Atomic Stock-In & Stock-Out Ledger
├── reports.php                # Sales Reports, SVG Charts & CSV Export
├── login.php                  # Optional Sign In & 1-Click Demo Login
├── setup.php                  # CLI & First-Run MySQL Initializer/Seeder
├── api/                       # JSON REST Endpoints (auth, products, categories, stock, reports)
├── config/                    # Environment & PDO MySQL Configuration
├── includes/                  # Auth/RBAC, Rate Limiter, Validation, Helpers & App Shell
├── database/                  # schema.sql & seed.sql
├── assets/                    # Custom SVG Brand Mark, Light/Dark CSS & Vanilla JS
└── tests/                     # Native PHP Unit & Integration Test Suite
```

## License

MIT — see [LICENSE](LICENSE).
