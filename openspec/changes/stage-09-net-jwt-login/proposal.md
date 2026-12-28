## Why

The API can change stock, so it must know who is calling. The same people should sign in with the same passwords as in the PHP app.

## What Changes

- `POST /api/auth/login` returns a JWT for a user in the `users` table.
- Every other endpoint except `/health` needs that token.
- New orders belong to the user in the token.

Design: ADR `20261227-jwt-for-the-api.md`.

## Non-goals

- Permissions (Stage 10).
- Refresh tokens, sign-out and user management.
