## Context

The repo is a PHP app at the root. The .NET code goes in `dotnet/` so the two never mix, and so CI can build each separately.

## Goals / Non-Goals

**Goals:**
- `dotnet run --project dotnet/src/Inventory.Api` serves `/health`
- `dotnet test dotnet` passes
- The owner can explain: what `Program.cs` does, what `builder.Services.Add...` means, and why `Core` doesn't reference `Api`

**Non-Goals:**
- Controllers vs minimal APIs debate: use **minimal APIs** now (less ceremony); controllers appear with the MVC pages after Jan 13

## Decisions

1. **.NET 10 (LTS)**, pinned with `global.json` so every machine and CI use the same SDK.
2. **Project references point inward:** `Api → Core`, `Tests → Core` and `Tests → Api`. `Core` references nothing of ours. This is the start of a clean / onion layout.
3. **The health check is a service**, `ISystemInfo` in Core with an implementation, registered as a singleton, so the stage practises DI and makes the endpoint testable.
4. **Nullable reference types and warnings as errors** on from day one (`<Nullable>enable</Nullable>`, `<TreatWarningsAsErrors>true</TreatWarningsAsErrors>`).

## Request flow

```mermaid
sequenceDiagram
    participant C as curl / browser
    participant K as Kestrel
    participant P as Middleware pipeline
    participant E as GET /health endpoint
    participant S as ISystemInfo (DI singleton)
    C->>K: GET /health
    K->>P: HttpContext
    P->>E: route match
    E->>S: injected by DI
    S-->>E: version
    E-->>C: 200 {"status":"ok","version":"1.0.0"}
```
