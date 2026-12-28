## Why

Brands is the smallest full resource, so it sets the pattern for every write in the API: REST verbs, validation, error format and tests.

## What Changes

- `GET`, `POST`, `PUT` and `DELETE` on `/api/brands`.
- Validation from attributes on the request record (`AddValidation`), answered as a 400 that names each field.
- Every error is `application/problem+json` (`AddProblemDetails`, `UseStatusCodePages`).
- API tests with `WebApplicationFactory`.

## Capabilities

### New Capabilities
- `brands-api`: list, read, create, replace and delete brands

## Non-goals

- Sign-in and permissions (Stages 09–10).
- Categories, stores and attributes: same pattern, not in the roadmap yet.
- Blocking the delete of a brand that products still use. The PHP app allows it too.
