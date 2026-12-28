# ADR: The API uses short-lived JWTs that hold identity only

## Date (ISO)
2026-12-27

**Context**: The PHP app signs people in with a session cookie. The API is called by scripts, other apps and later AI agents, and will run in containers that share no session store. It must accept the same users and passwords.

## Decision
1. `POST /api/auth/login` checks the email and password against `users` (PHP's bcrypt hashes, read with BCrypt.Net-Next) and returns a JWT signed with HMAC-SHA256, valid for 60 minutes.
2. The token holds the user's id and name, **not** permissions. Permissions are read from the database on every request, as in ADR `20261217-load-permissions-per-request.md`.
3. The signing key comes from configuration (`Jwt:Key`: user secrets, or the `Jwt__Key` environment variable). The app doesn't start with a missing or short key.
4. Every endpoint needs a signed-in user unless it says otherwise. Only `/health`, the login and (in development) the OpenAPI document do.
5. Sign-in attempts are limited to 10 a minute per IP address, as in the PHP app.

## Consequences

**Positive**:
- No session store, and no CSRF risk, because browsers don't send the header by themselves.
- Taking a permission away works at once.

**Tradeoffs**:
- One small database query per request for the permissions.

**Risks**:
- A stolen token works until it expires, even after a password change → *Mitigation*: 60 minutes, HTTPS, and removing the user from their group blocks them at once.
- Behind a reverse proxy, all callers share the proxy's IP address, and so one login limit → *Mitigation*: configure forwarded headers when a proxy is added (cloud stages).

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/jwt-for-the-api
