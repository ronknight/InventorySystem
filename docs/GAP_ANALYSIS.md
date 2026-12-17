# Gap analysis: today's InventorySystem vs a comprehensive inventory system

**Status:** draft. The owner picks which gaps matter; picked items become stages in Part B (see ADR `20261216-new-inventory-features-in-dotnet-only.md`), after Jan 13.

Legend: ✅ has it · 🟡 partial · ❌ missing

## 1. Catalog
| Capability | Today | Notes |
|---|---|---|
| Products with SKU, price, image, description | ✅ | |
| Brands, categories | ✅ | Stored as JSON id lists in text |
| Attributes (Size, Color) | 🟡 | Values are tagged on a product, but there are **no variants**: one SKU and one stock qty per product, not per Size/Color |
| Product variants with their own SKU, price and stock | ❌ | |
| Units of measure and pack sizes (each, case of 12) | ❌ | |
| Barcodes / UPC / GTIN, label printing, scanning | ❌ | |
| Cost price (vs sale price) | ❌ | Only one `price` column, so no margin or valuation |
| Kits / bundles (one SKU made of others) | ❌ | |

## 2. Locations and stock
| Capability | Today | Notes |
|---|---|---|
| Stores | 🟡 | A product belongs to **one** store, with one qty. No per-location stock |
| Stock per location (warehouse, store, bin) | ❌ | |
| Stock movement ledger (every +/- with reason, user, time) | ❌ | `qty` is overwritten in place, so there is no history |
| Manual adjustments with reason codes (damage, loss, found) | ❌ | Editing a product just overwrites qty |
| Transfers between locations | ❌ | |
| Reserved vs available stock | ❌ | Orders decrement stock immediately |
| Reorder point, min/max, low-stock alerts | 🟡 | Fixed "Low !" label at qty ≤ 10 in the products list only |
| Cycle counts / stocktakes | ❌ | |
| Lot / batch and expiry dates | ❌ | |
| Serial numbers | ❌ | |

## 3. Buying (inbound)
| Capability | Today | Notes |
|---|---|---|
| Suppliers / vendors | ❌ | |
| Purchase orders | ❌ | |
| Receiving against a PO (partial receipts) | ❌ | Stock only goes up by editing qty |
| Supplier price lists, lead times | ❌ | |
| Landed cost (freight, duty) | ❌ | |

## 4. Selling (outbound)
| Capability | Today | Notes |
|---|---|---|
| Sales orders with lines, VAT, service charge, discount | ✅ | Totals computed on the server |
| Print invoice | ✅ | |
| Customers as records | ❌ | Name/phone/address typed on each order |
| Order statuses (draft, confirmed, picked, shipped) | 🟡 | Only paid / unpaid |
| Pick, pack, ship; shipping carriers and tracking | ❌ | |
| Returns / RMAs, restock or write off | ❌ | |
| Payments recorded (amount, method, partial) | ❌ | Just a paid flag |
| Quotes / estimates | ❌ | |

## 5. Money and reporting
| Capability | Today | Notes |
|---|---|---|
| Sales per month for a year | ✅ | Paid orders only |
| Inventory valuation (FIFO / weighted average) | ❌ | Needs cost price and the movement ledger |
| Stock on hand / aging / slow movers / dead stock | ❌ | |
| Margin and COGS | ❌ | |
| Export to CSV / Excel | ❌ | |
| Multi-currency | 🟡 | One display currency symbol |
| Accounting integration (QuickBooks, Xero) | ❌ | |

## 6. Platform
| Capability | Today | Notes |
|---|---|---|
| Users, groups, per-action permissions | ✅ | Permissions serialized in one text column |
| Audit log (who changed what, when) | ❌ | |
| REST API | ❌ | Planned: Stages 03–12 |
| MCP server for AI agents | ❌ | Planned: Stage 17 |
| Integrations (e-commerce, marketplaces) | ❌ | |
| Notifications (email on low stock, PO received) | ❌ | |
| Import / bulk update from CSV | ❌ | |
| Multi-company / tenants | ❌ | Non-goal for now |

## Suggested core set (if the owner agrees)
The pieces most other features depend on, in build order:
1. **Stock movement ledger + stock per location** (replaces overwriting `qty`)
2. **Cost price + suppliers + purchase orders + receiving**
3. **Adjustments, transfers and cycle counts** (all write ledger rows)
4. **Reorder points and low-stock alerts**
5. **Variants and barcodes**
6. **Customers, returns, payments**
7. **Valuation, margin and stock reports; audit log**

Lot/serial tracking, kits, landed cost, shipping and accounting integration are left for later unless the owner needs them.
