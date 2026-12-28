# ADR: The .NET app works out order money in `decimal`, even where PHP's floats differ by a cent

## Date (ISO)
2026-12-27

**Context**: The order rules must be the same in both apps. The PHP app calculates service charge and VAT with floats, so an exact half cent (10% of 147.15 is 14.715) can land just below the half and round down. Recalculating the 2,000 demo orders against exact cents (13% service, 10% VAT) gave:

| Calculation | Orders one cent off |
|---|---|
| `OrderCalculator` (.NET, `decimal`) | 0 |
| `Model_orders::calculateTotals` formula on PHP 8.2.37 | 0 |
| The same formula on PHP 8.4.29 | 74 |
| Totals stored by `DemoSeeder` (its own formula, run on PHP 8.4) | 40 |

All 26,196 line amounts matched.

**Update (2026-12-27, same day):** the PHP app and the seeder now calculate in whole numbers too (`app/Libraries/Money.php`). The table shows them before that fix.

## Decision
1. `OrderCalculator` uses `decimal` and rounds each step to cents, halves away from zero. It does not copy the float behaviour.
2. Totals already stored are shown as they are. An order is only recalculated when it is edited.

## Consequences

**Positive**:
- The result is exact and doesn't depend on the runtime version.

**Tradeoffs**:
- Orders saved by the PHP app before its fix can be a cent off, and stay so (decision 2).

**Risks**:
- Editing one of those orders can change its total by a cent → *Mitigation*: the edited total is the right one.

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/order-money-in-decimal
