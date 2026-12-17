## Why

Every later stage needs a .NET solution that builds, runs and has a place for tests. This stage is also the first contact with C#, `Program.cs` and dependency injection, the basics everything else builds on.

## What Changes

- Install the .NET 10 SDK on macOS and pick an editor (VS Code + C# Dev Kit, or JetBrains Rider).
- Create a solution under `dotnet/` with three projects: `Inventory.Core` (class library), `Inventory.Api` (ASP.NET Core Web API), `Inventory.Tests` (xUnit).
- Add `GET /health` returning `{ "status": "ok", "version": "<assembly version>" }`, using a small service registered in DI.
- One unit test for that service.

## Capabilities

### New Capabilities
- `dotnet-skeleton`: a .NET 10 solution that builds, runs and tests with `dotnet build`, `dotnet run`, `dotnet test`

### Modified Capabilities
- None. The PHP app is untouched.

## Non-goals

- Database access (Stage 04).
- Docker, CI or cloud (Stages 12–16).

## Impact

- **New files**: `dotnet/InventorySystem.sln` (or `.slnx`), `dotnet/src/Inventory.Core/**`, `dotnet/src/Inventory.Api/**`, `dotnet/tests/Inventory.Tests/**`, `dotnet/.gitignore`, `global.json`
- **Modified files**: `README.md` (how to run the .NET API), `CHANGELOG.md`
- **Breaking changes**: none
