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

## Decision
1. `OrderCalculator` uses `decimal` and rounds each step to cents, halves away from zero. It does not copy the float behaviour.
2. Totals already stored are shown as they are. An order is only recalculated when it is edited.

## Consequences

**Positive**:
- The result is exact and doesn't depend on the runtime version.

**Tradeoffs**:
- On PHP 8.4, the two apps can differ by one cent on the same order until the PHP formula works in exact cents too.

**Risks**:
- Editing an old order in the API can change its total by a cent → *Mitigation*: fix the PHP formula and the seeder (separate task).

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/order-money-in-decimal
