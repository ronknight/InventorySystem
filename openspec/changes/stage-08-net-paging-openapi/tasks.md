## Completion Status

- [x] Task 1: `PagedResult<T>` and `ToPageAsync`
- [x] Task 2: Product filters
- [x] Task 3: Order list
- [x] Task 4: OpenAPI document and a test that builds it

## Checks
- `page=0`, `pageSize=101` and `page=abc` are a 400.
- `search=%25` finds only names with a real `%` in them.
- `brandId=4` doesn't match a product with brand 14.

## Check your understanding
1. When does an `IQueryable` actually run its SQL?
2. Why return `total` with every page, and what does it cost?
3. What goes wrong with page numbers when new orders arrive while someone is paging?
