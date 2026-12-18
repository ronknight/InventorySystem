# ADR: Four-week timeline: two-day CodeIgniter 4 port, then the .NET API, then three clouds with AI and the MCP server

## Date (ISO)
2026-12-16

**Context**: The owner has 4 weeks (to Jan 13, 2027) and wants small stages. On Dec 16 the owner chose to do the CI4 port first and to pair each of Azure, Google Cloud and AWS with an AI service in week 4, then said the CI4 port takes them one or two days, not two weeks. That frees about a week and a half for the .NET work.

## Decision
1. **Dec 17–18: CodeIgniter 4 port** (Stages 01–02), ending with a demo data seeder and removal of the CI3 code.
2. **Dec 19 – Jan 6: ASP.NET Core API** (Stages 03–12): solution, EF Core on the shared DB, Brands CRUD with tests, orders with TDD, paging and OpenAPI, JWT, permission policies, error handling and logging, CI.
3. **Stage 13:** Docker and local AI search with Ollama.
4. **Jan 7–13: one cloud + one AI service per evening** (Stages 14–16: Azure + AI Search, Google Cloud + Gemini RAG, AWS + Bedrock agent), the **MCP server** (Stage 17), and a review and demo (Stage 18).
5. **After Jan 13:** the stock ledger and other gap-analysis features, MVC pages.
6. **Slip rule:** the CI4 port may take a third day; after that, cut Stage 08 (paging/OpenAPI) and Stage 11 (error handling) into a single evening, then move Stage 17 (MCP) past Jan 13.

## Consequences

**Positive**:
- Broad coverage: PHP 8 MVC, ASP.NET Core, EF Core, testing, auth, CI, containers, Azure/GCP/AWS, embeddings, RAG, agents, MCP.
- The demo data seeded on day 2 serves both apps and all clouds.

**Tradeoffs**:
- The CI4 port is a sprint; review happens at the end of each day rather than per feature.
- Week 4 evenings run 2–3 hours.

**Risks**:
- The port takes longer than two days → *Mitigation*: the slip rule above.
- Holiday week loses evenings → *Mitigation*: week 2 has only 3 stages.

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/four-week-timeline
