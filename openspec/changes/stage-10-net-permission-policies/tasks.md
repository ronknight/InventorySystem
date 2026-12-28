## Completion Status

- [x] Task 1: Choose between a reader and a JSON migration (ADR)
- [x] Task 2: `PhpStringArray` and its tests
- [x] Task 3: `PermissionHandler` and one policy per key
- [x] Task 4: A key on every endpoint, and a test for it

## Checks
- A user with only `viewBrand` can list brands, and gets a 403 for everything else.
- Taking a key away works on the next request, with the same token.
- A deleted user's token gets a 403.

## Check your understanding
1. What is the difference between a 401 and a 403?
2. Why does damaged permission data have to mean "nothing allowed"?
3. What are a requirement, a handler and a policy?
