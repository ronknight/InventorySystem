# Two-week roadmap (Dec 17 → Dec 30, 2026)

A condensed version of [ROADMAP.md](ROADMAP.md). Stage numbers match the full plan, so the OpenSpec changes and ADRs still apply. Core stages are the ones to finish; stretch lines are picked up only after the core is done.

**Rhythm:** one core stage a day, about 1 to 2 hours. Dec 24 is a half day, Dec 25 is off, Dec 31 is buffer.

## Core

**Status (Dec 27, 2026):** Stages 01 and 02 are **done** and released as **v2.0.0** (PR #70). Stages 03–10, 12 and 13 are **built and tested** on local `stage-*` branches (🔎), waiting for the owner's review, a push and a first run on GitHub. For Stage 18 the walkthrough is ready ([DEMO.md](DEMO.md)); the review and the demo itself are left.

| # | Day | Stage | Topics |
|---|---|---|---|
| 01 ✅ | Dec 17 | **CI4 port, day 1:** setup next to CI3, layout, login and permission filters, Brands as the pattern, then Categories, Stores, Attributes | namespaces, query builder, routes, filters, CSRF |
| 02 ✅ | Dec 18 | **CI4 port, day 2:** Products (upload), Orders, Reports, Users, Groups, Company; demo data seeder; remove CI3 | uploads, transactions, seeders |
| 03 🔎 | Dec 19 | .NET 10 solution (`Core`, `Api`, `Tests`), `/health` | `Program.cs`, DI lifetimes |
| 04 🔎 | Dec 20 | EF Core on the `stock` DB, `GET /api/products` | DbContext, value converters, LINQ, DTOs |
| 05 🔎 | Dec 21 | Brands CRUD + first tests | REST design, validation, xUnit |
| 06 🔎 | Dec 22 | Order totals service, test-first | TDD, decimal money math |
| 07 🔎 | Dec 23 | Create/update order endpoints with stock changes | transactions |
| 08 🔎 | Dec 24 (half day) | Paging, filtering, OpenAPI | API design, OpenAPI |
| 09 🔎 | Dec 26 | Login with JWT against the `users` table | authentication, claims |
| 10 🔎 | Dec 27 | Permission policies from group keys | authorization policies |
| 12 🔎 | Dec 28 | GitHub Actions CI: build + test on push | CI |
| 13 🔎 | Dec 29 | Dockerfile + Compose (API + MySQL) | containers |
| 18 | Dec 30 | Review and demo: walk through the ADRs, the architecture and a live run | communicating design decisions |

## Stretch (one line each, after the core)
- **11:** error handling, logging and health checks; options pattern for config
- **13b:** semantic product search locally with `Microsoft.Extensions.AI` + Ollama ([AI_CLOUD.md](AI_CLOUD.md))
- **13c:** local stock agent: read-only `IInventoryTools` in `Core` + `POST /api/agent/ask` using `IChatClient` function calling on Ollama ([AI_CLOUD.md](AI_CLOUD.md#agents))
- **14:** Azure: App Service F1 + MySQL B1ms + Azure AI Search Free ([CLOUD.md](CLOUD.md)); the 13c agent on Azure OpenAI, optionally one Foundry prompt agent over the OpenAPI spec
- **15:** Google Cloud: Cloud Run + Gemini RAG over the catalog
- **16:** AWS: Lambda + Bedrock restock agent reusing `IInventoryTools` + a tested `SuggestReorderQty` (watch for Bedrock costs)
- **17:** MCP server over the same `IInventoryTools`
- **After Jan 13:** stock ledger, other [GAP_ANALYSIS.md](GAP_ANALYSIS.md) features, MVC pages, order-entry assistant (draft, then a person confirms)

**Cloud accounts (Stage 00):** create the AWS, Google Cloud and Azure accounts with budget alerts before any cloud stretch stage. About 15 minutes each.

## If a day slips
Use the buffer on Dec 31 before cutting anything. Then drop stage 08 to OpenAPI only, and move stage 12 (CI) to after Dec 30. Stages 01–07, 09, 10 and 13 are the minimum.
