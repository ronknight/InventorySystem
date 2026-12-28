# ADR: The API reads the PHP-serialized permissions; the column stays as it is

## Date (ISO)
2026-12-27

**Context**: `groups`.`permission` holds a PHP `serialize()` list of permission keys, which .NET can't read natively. ADR `20261216-dotnet-shares-the-existing-mysql-schema.md` left two options for Stage 10: a small reader in .NET, or converting the column to JSON and changing the PHP app to match.

## Decision
1. A small reader, `PhpStringArray`, accepts only the one shape the PHP app writes: a list of strings. Anything else (objects, cut-off text, wrong lengths) reads as "no permissions".
2. The API never writes the column. Groups are managed in the PHP app.
3. Each permission key is an authorization policy with the same name, and each endpoint names the key it needs. A test fails if an endpoint has none.

## Consequences

**Positive**:
- No migration, and both apps use the same groups at the same time.
- Damaged data can only take access away, never give it.

**Tradeoffs**:
- About 90 lines of parsing code that a JSON column would not need.

**Risks**:
- The PHP app starts writing another shape → *Mitigation*: a test reads the Administrator group from `stock.sql` and expects all 36 keys.

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/read-php-permissions-in-dotnet
