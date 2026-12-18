# ADR: The .NET app reads and writes the existing MySQL `stock` schema

## Date (ISO)
2026-12-16

**Context**: Part A keeps the schema unchanged. For Part B there are two options: design a new, clean schema and migrate data, or map EF Core onto the existing tables. The existing schema stores numbers as `varchar`, product brand/category/attribute ids as JSON text, order dates as Unix timestamps in text, and group permissions as PHP `serialize()` output. It has no foreign keys. `groups` is a reserved word in MySQL 8.

## Decision
1. **Map EF Core onto the existing tables** (database-first scaffold, then hand-tuned), so the PHP and .NET apps can run on the same data during the move.
2. **Provider: `MySql.EntityFrameworkCore` (Oracle) 10.x on .NET 10 / EF Core 10.** Pomelo, the more common provider, has only reached 9.0 and conflicts with EF Core 10 packages. If Pomelo ships a 10.x, switching is a one-line change in `Program.cs` plus the package reference.
3. Use EF Core **value converters** for text-stored numbers, JSON id lists and Unix timestamps, and quote `groups` through the provider.
4. **Permissions:** decide in Stage 10 (permission policies) between a small reader for PHP-serialized string arrays and a one-time migration of the column to JSON (the PHP app would then need a matching change). That choice gets its own ADR.
5. Any schema clean-up (real decimals, foreign keys, join tables) is a later, separate change with its own ADR and migration.

## Consequences

**Positive**:
- No data migration before the .NET app is useful.
- Both apps can be compared against the same rows.

**Tradeoffs**:
- The C# entities carry converters and quirks instead of clean types.

**Risks**:
- Converters hide bad data (for example a non-numeric `qty`) → *Mitigation*: converters throw on bad values, and Stage 04 starts with a data check query.

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/dotnet-shares-the-existing-mysql-schema
