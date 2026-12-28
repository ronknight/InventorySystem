## Completion Status

- [x] Task 1: Map `orders`, `orders_item` and `company`
- [x] Task 2: `OrderService.CreateAsync`
- [x] Task 3: `OrderService.UpdateAsync`
- [x] Task 4: Endpoints and error answers
- [x] Task 5: Tests, including requests at the same moment
- [x] Task 6: Compare totals with 2,000 orders written by the PHP seeder (ADR `20261227-order-money-in-decimal.md`)

## Checks
- An order for more than the stock is a 409; no order, line or stock change is saved.
- Eight orders at once for three items: three succeed, five get a 409, stock is 0.
- Six edits at once of one order leave the stock right and one set of lines.

## Check your understanding
1. What goes wrong if stock is read, reduced in C#, and written back?
2. Why does the edit lock the order, when the stock statement is already safe?
3. Why is "not enough stock" a 409 and not a 400?
