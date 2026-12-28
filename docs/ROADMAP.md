# Roadmap: 4 weeks (Dec 17, 2026 → Jan 13, 2027)

18 stages (a two-week version is in [ROADMAP-2-WEEK.md](ROADMAP-2-WEEK.md)). The project owner writes the code; each stage has an OpenSpec change folder in `openspec/changes/stage-NN-*` and ends with a push and a review. Specs are written one or two stages ahead.

**Owner's choices (Dec 16):** CI4 port first, done in two days; then .NET; week 4 pairs each cloud with an AI service. See ADR `20261216-four-week-timeline.md`.

**Status (Dec 27, 2026):** Stages 01 and 02 are **done** and released as **v2.0.0** (PR #70). Stages 03–10, 12 and the container part of 13 are **built and tested** on local `stage-*` branches (🔎), waiting for the owner's review, a push and a first run on GitHub. For Stage 18 the walkthrough is ready ([DEMO.md](DEMO.md)); the review and the demo itself are left.

**Stage loop:** read `proposal.md` + `tasks.md` → branch `stage-NN-<name>` → code → push → review → update docs, diagrams, ADR, CHANGELOG → merge.

## Week 1 (Dec 17–23): CodeIgniter 4 sprint, then .NET foundations
| # | When | Stage | Topics |
|---|---|---|---|
| 01 ✅ | Dec 17 | **CI4 port, day 1:** setup next to CI3, Brands as the pattern, login + permission filters, Categories, Stores, Attributes | Composer, `.env`, `public/`, namespaces, query builder, routes, filters, CSRF |
| 02 ✅ | Dec 18 | **CI4 port, day 2:** Products (upload), Orders + invoice + Reports, Users, Groups, Company, **demo data seeder** ([DEMO_DATA.md](DEMO_DATA.md)), delete CI3 | Uploads, transactions, seeders, Faker, data licensing |
| 03 🔎 | Dec 19 | .NET 10 solution (`Core`, `Api`, `Tests`), `GET /health` | `Program.cs`, middleware, DI lifetimes |
| 04 🔎 | Dec 20 | EF Core on the `stock` DB, `GET /api/products` | DbContext, value converters, LINQ, async, DTOs |
| 05 🔎 | Dec 21–22 | Brands CRUD + first tests | REST design, validation, ProblemDetails, xUnit, `WebApplicationFactory` |

## Week 2 (Dec 24–30, holiday week): business logic
| # | Stage | Topics |
|---|---|---|
| 06 🔎 | Order totals service, test-first | Services, TDD, decimal money math |
| 07 🔎 | Create/update order endpoints with stock changes | Transactions, concurrency, idempotency |
| 08 🔎 | Paging, filtering, OpenAPI docs | API design, `IQueryable`, OpenAPI |

## Week 3 (Dec 31–Jan 6): security, quality, containers
| # | Stage | Topics |
|---|---|---|
| 09 🔎 | Login with JWT against the `users` table | Authentication, bcrypt hashes, claims |
| 10 🔎 | Permission policies from group keys | Authorization policies and handlers |
| 11 | Error handling, logging, health checks, config | Middleware, `ILogger`, options pattern, 12-factor config |
| 12 🔎 | GitHub Actions CI (build + test) | CI |
| 13 | Dockerfile + Compose; **local AI**: semantic product search with `Microsoft.Extensions.AI` + Ollama ([AI_CLOUD.md](AI_CLOUD.md)). If time: **13c local stock agent** over read-only `IInventoryTools` | Containers, embeddings, provider abstraction, function calling |

## Week 4 (Jan 7–13): three clouds with AI, MCP, practice (longer evenings)
| # | Stage | Topics |
|---|---|---|
| 14 | **Azure**: App Service F1 + MySQL B1ms + Azure OpenAI embeddings + **Azure AI Search Free** hybrid search | PaaS, managed DB, vector search, keyless CD |
| 15 | **Google Cloud**: Cloud Run + **"Ask the inventory" RAG** with the Gemini free tier | RAG, grounding, serverless containers |
| 16 | **AWS**: Lambda + Function URL + **restock agent** with Bedrock tool use, reusing `IInventoryTools` + `SuggestReorderQty` | Agents, tool calling, IAM |
| 17 | **MCP server** exposing the same read-only tools | MCP, tool design |
| 18 | Review and demo | Explain each ADR, walk through the architecture, clouds and AI end to end |

**Stage 00, any evening before week 4:** create the AWS, Google Cloud and Azure accounts and their budget alerts ([CLOUD.md](CLOUD.md)). About 15 minutes each.

## After Jan 13
- Locations + stock movement ledger, then the other [GAP_ANALYSIS.md](GAP_ANALYSIS.md) features
- MVC pages
- Order-entry assistant: free text becomes a draft order that a person confirms ([AI_CLOUD.md](AI_CLOUD.md#agents))
- More cloud (Azure Container Apps, AWS RDS on credits, Open Food Facts barcodes)

**If a stage slips:** the CI4 port may take a third day. After that, merge Stages 08 and 11 into one evening, then move Stage 17 (MCP) past Jan 13. Stages 03–16 and 18 are the core.
