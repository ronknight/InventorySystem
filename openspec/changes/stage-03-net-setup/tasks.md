## Completion Status

- [ ] Task 1: Install the SDK and editor
- [ ] Task 2: Create the solution and projects
- [ ] Task 3: Add the `ISystemInfo` service and `/health`
- [ ] Task 4: Write the first test
- [ ] Task 5: README, CHANGELOG, push

## Tasks

### Task 1: Install the SDK and editor
**Changes**: `brew install --cask dotnet-sdk` (or the installer from dot.net). Install VS Code with the C# Dev Kit extension, or Rider.
**Check**: `dotnet --list-sdks` shows a 10.0.x SDK.

### Task 2: Create the solution and projects
**File**: `dotnet/`
**Why**: design decisions 1 and 2.
**Changes**: `git switch -c stage-03-net-setup`. Then, in `dotnet/`: `dotnet new globaljson --sdk-version <your 10.0.x> --roll-forward latestFeature` (move `global.json` to the repo root), `dotnet new sln -n InventorySystem`, `dotnet new classlib -o src/Inventory.Core`, `dotnet new webapi -o src/Inventory.Api`, `dotnet new xunit -o tests/Inventory.Tests`, add them to the solution, and add the references from design decision 2 with `dotnet add ... reference ...`. Turn on nullable and warnings-as-errors in each `.csproj` (or once in a `Directory.Build.props`). Delete the template's WeatherForecast code.
**Check**: `dotnet build dotnet` succeeds with 0 warnings.

### Task 3: Add the `ISystemInfo` service and `/health`
**Files**: `src/Inventory.Core/ISystemInfo.cs`, `src/Inventory.Core/SystemInfo.cs`, `src/Inventory.Api/Program.cs`
**Changes**: an interface with `string Version { get; }`; an implementation that reads the entry assembly's version. Register it with `builder.Services.AddSingleton<ISystemInfo, SystemInfo>();` and map `app.MapGet("/health", (ISystemInfo info) => Results.Ok(new { status = "ok", version = info.Version }));`.
**Check**: `dotnet run --project dotnet/src/Inventory.Api`, then `curl http://localhost:<port>/health`.

### Task 4: Write the first test
**File**: `tests/Inventory.Tests/SystemInfoTests.cs`
**Changes**: one `[Fact]` asserting `Version` is not empty. Arrange, act, assert.
**Check**: `dotnet test dotnet` shows 1 passed.

### Task 5: README, CHANGELOG, push
**Changes**: a "Run the .NET API" section in `README.md`; a CHANGELOG line; `git push -u origin stage-03-net-setup`; ask for a review.

## Learn
- `dotnet` CLI: new, sln, add reference, build, run, test
- What `Program.cs` does: builder → services → app → middleware → endpoints → `Run()`
- Dependency injection: what a lifetime is (singleton / scoped / transient)
- Interfaces and why tests like them
- Nullable reference types

## Check your understanding
1. What happens between `WebApplication.CreateBuilder` and `app.Run()`?
2. Singleton vs scoped vs transient: give an example of each.
3. Why should `Core` not reference `Api`?
