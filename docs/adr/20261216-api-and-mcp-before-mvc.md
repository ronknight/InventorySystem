# ADR: In the .NET rebuild, build the Web API and MCP server before the MVC pages

## Date (ISO)
2026-12-16

**Context**: The goal of Part B is an ASP.NET Core version of InventorySystem. The owner wants other tools, including AI agents, to read stock and create orders. The owner's other projects already have agents that read live data through MCP servers. A UI-first port would leave the business rules locked inside page controllers again.

## Decision
1. **Order of work:** shared core (`Inventory.Core`) → **Web API** (`Inventory.Api`, Stages 03–12) → **MCP server** (`Inventory.Mcp`, Stage 17, over the same read-only tools the Stage 16 agent uses) → **MVC pages** (`Inventory.Web`, after that).
2. **All business rules live in services in `Inventory.Core`** (order totals, stock changes, permissions). The API, MCP server and MVC pages are thin front doors over the same services.
3. **The MCP server uses the official C# MCP SDK** (`ModelContextProtocol` / `ModelContextProtocol.AspNetCore` NuGet packages, 2.x). Its first tools are read-only (products, stock levels, orders, monthly sales). Creating an order is a separate tool that is off by default and needs an explicit setting to enable.
4. The API is documented with OpenAPI, so the MCP tools and the MVC pages can be checked against one contract.

## Consequences

**Positive**:
- The business rules are written once and tested once.
- AI agents get useful access before any page exists.
- The owner learns API design before UI work.

**Tradeoffs**:
- No clickable .NET UI until the last stage; the PHP app stays the UI meanwhile.

**Risks**:
- MCP tools allowing writes to live stock → *Mitigation*: read-only by default; the write tool is off unless enabled, and goes through the same validation as the API.

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/api-and-mcp-before-mvc
