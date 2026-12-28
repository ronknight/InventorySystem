## Completion Status

- [x] Task 1: Request and response records
- [x] Task 2: The five endpoints
- [x] Task 3: Validation and problem details
- [x] Task 4: API tests

## Checks
- `POST` answers 201 with a `Location` header; `DELETE` answers 204; an unknown id is a 404.
- A missing or blank name, a name over 255 characters, or a missing `active` is a 400, and nothing is saved.
- `active` is stored as 1 or 2, as the PHP app expects.

## Check your understanding
1. Why is `Active` a `bool?` in the request but a `bool` in the response?
2. When should a write answer 200, 201 or 204?
3. What does `WebApplicationFactory` test that a unit test of the endpoint method would not?
