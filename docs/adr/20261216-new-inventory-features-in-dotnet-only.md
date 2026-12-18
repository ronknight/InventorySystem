# ADR: New inventory features are built in the .NET app only; the CodeIgniter 4 port stays a like-for-like upgrade

## Date (ISO)
2026-12-16

**Context**: The owner wants InventorySystem to become a comprehensive inventory system. `docs/GAP_ANALYSIS.md` lists what is missing: stock per location, a stock movement ledger, suppliers and purchase orders, receiving, adjustments, transfers, cycle counts, reorder points, variants, barcodes, returns, valuation and an audit log, among others. Most of these need new tables, and the stock ledger changes how quantity works. Part A (CI4 port) promises no schema changes; Part B rebuilds the app in ASP.NET Core with the API and MCP server first.

## Decision
1. **Part A stays like-for-like.** The CI4 port adds no new inventory features, so its stages stay small and comparable with the CI3 version.
2. **New features go into the .NET app**, after the core API exists. The ledger and the rest of `docs/GAP_ANALYSIS.md` wait until after Jan 13, 2027. Each chosen feature becomes its own stage with an OpenSpec change, built API first, then MCP tools, then pages.
3. **The stock movement ledger comes first.** It replaces "overwrite `products.qty`" with "append a movement; on-hand = sum of movements per location". Most other features (receiving, adjustments, transfers, counts, valuation) write to it.
4. New tables are added with **EF Core migrations** on the shared `stock` database. Each schema change gets an ADR. Once the ledger exists, the PHP app becomes read-only for stock (or is retired), so the two apps never update stock in different ways.

## Consequences

**Positive**:
- Part A stays finishable.
- The ledger gives history, audit and valuation for every later feature.

**Tradeoffs**:
- New features don't appear in the PHP app.
- The PHP app has to stop writing stock once the ledger lands.

**Risks**:
- Scope grows without end → *Mitigation*: the owner picks the features from `docs/GAP_ANALYSIS.md`; anything not picked stays listed but unplanned.

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/new-inventory-features-in-dotnet-only
