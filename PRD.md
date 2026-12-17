# Product Requirements Document (PRD): InventorySystem modernization

## 1. Executive Summary
InventorySystem is a small inventory, ordering and reporting web app for a single company with one or more stores. It runs on **CodeIgniter 4.7** (PHP 8.2+) with MySQL and an AdminLTE 2 interface. It was ported from CodeIgniter 3.1.13 in Stages 01–02 (Dec 2026, release v2.0.0).

This project modernizes it in **small stages**, and each stage is also a programming exercise for the owner. **Timeline: 4 weeks, Dec 17, 2026 to Jan 13, 2027.** The plan runs: CI4 upgrade (weeks 1–2), ASP.NET Core API (week 3), Docker plus Azure, Google Cloud and AWS with an AI service each (week 4). See [docs/ROADMAP.md](docs/ROADMAP.md).

The three parts:

1. **Part A (weeks 1–2):** upgrade the PHP app to **CodeIgniter 4.7** while keeping the same screens, URLs and database.
2. **Part B:** rebuild it in **C# / ASP.NET Core**, starting with a **Web API and an MCP server** and adding **MVC pages** after.
3. **Part C:** grow it into a **comprehensive inventory system** (stock per location, movement ledger, purchasing, receiving, adjustments, transfers, counts, reorder alerts and more), built in the .NET app. See [docs/GAP_ANALYSIS.md](docs/GAP_ANALYSIS.md).

## 2. Problem Statement
- CodeIgniter 3 is in maintenance mode, and its PHP 5-era patterns (global `$this->load`, `redirect()` that calls `exit`, models without namespaces) make the code hard to test and extend.
- The app has no API, so other tools, including AI agents, can't read stock or create orders.
- The owner wants to practice modern PHP and C# on a codebase they already understand.

## 3. Current Features (must be kept)
| Area | What it does | Permission keys |
|---|---|---|
| Auth | Email + password login, session, logout | none |
| Users | CRUD, assign one group, profile, own settings | `createUser` `updateUser` `viewUser` `deleteUser` `viewProfile` `updateSetting` |
| Groups | CRUD with a list of permission keys | `createGroup` `updateGroup` `viewGroup` `deleteGroup` |
| Brands, Categories, Stores | CRUD with active flag, AJAX tables and modals | `*Brand` `*Category` `*Store` |
| Attributes | CRUD for attributes and their values | `*Attribute` |
| Products | CRUD, image upload, brand, category, attributes, store, stock qty | `*Product` |
| Orders | Create and edit orders, server-side totals, stock decrement, print invoice | `*Order` |
| Reports | Paid order totals per month for a chosen year | `viewReports` |
| Company | Name, address, VAT and service charge rates, currency | `updateCompany` |

Group 1 is the built-in administrator group. Only its members can change administrator accounts.

## 4. Requirements by part

### 4.1 Part A: CodeIgniter 4
- Same database (`stock.sql`) with no schema changes in Part A.
- Same URLs, screens and permission keys.
- Runs on PHP 8.2+ and starts locally with `php spark serve` on macOS.
- CSRF on every POST, passwords stay `password_hash`, only explicit routes (no auto routing).

### 4.2 Part B: ASP.NET Core
- **Web API first:** REST endpoints for every feature in section 3, documented with OpenAPI.
- **MCP server second:** read tools (stock, products, orders, reports) and a guarded create-order tool, built on the official C# MCP SDK, calling the same service layer as the API.
- **MVC pages last:** server-rendered pages for the screens in section 3, calling the same services.
- Reads and writes the same MySQL database as the PHP app, so both can run side by side during the move.
- Ships as one container image, tested in GitHub Actions, and deployed on free tiers to Azure, Google Cloud and AWS ([docs/CLOUD.md](docs/CLOUD.md)).
- Demo data comes from openly licensed datasets ([docs/DEMO_DATA.md](docs/DEMO_DATA.md)); no real customer data in any environment.

### 4.3 Part C: comprehensive inventory (.NET only)
- Features come from [docs/GAP_ANALYSIS.md](docs/GAP_ANALYSIS.md); the owner picks which ones.
- The **stock movement ledger** comes first: on-hand quantity is the sum of movements per location, never an overwritten number.
- Each feature is built API first, then MCP tools, then pages, with an EF Core migration and an ADR for each schema change.

## 5. Non-Goals
- New inventory features in the PHP app (see ADR `20261216-new-inventory-features-in-dotnet-only.md`).
- Multi-company or multi-tenant support.
- A JavaScript SPA front end.

## 6. Working agreement
The owner writes the code. Specs, diagrams and ADRs are written ahead of each stage, and each stage's branch is reviewed before merging. See [docs/ROADMAP.md](docs/ROADMAP.md).
