## Why

Order totals are the rule that must never differ between the PHP and .NET apps. As a pure function they can be tested without a database.

## What Changes

- `OrderCalculator` in `Inventory.Core`: line amounts, service charge, VAT, capped discount and net, all in `decimal`.
- Unit tests that repeat the cases in the PHP app's `tests/unit/OrderTotalsTest.php`, plus rounding.

## Design

- **`decimal`, never `double`:** 0.1 has no exact `double` value.
- **Halves round away from zero**, as PHP's `round()` does. `Math.Round` alone rounds halves to even. PHP's floats can still drift a cent on exact halves: see ADR `20261227-order-money-in-decimal.md`.
- **Static and pure:** no interface or DI registration, because there is nothing to swap out in a test.

## Non-goals

- Saving orders (Stage 07).
