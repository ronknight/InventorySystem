# ADR: AI features use Microsoft.Extensions.AI so Ollama, Azure OpenAI, Gemini and Bedrock are interchangeable

## Date (ISO)
2026-12-16

**Context**: The owner wants hands-on experience with AI cloud services (RAG, semantic search, agents, hosted models) on Azure, Google Cloud and AWS, on free tiers or credits, tied to the inventory app. Each cloud has its own SDK and model catalog. Free terms differ (checked 2026-12-16): Azure AI Search has a Free tier but Foundry models are pay-per-token; the Gemini Developer API has a rate-limited free tier whose prompts may be used by Google; Bedrock has no free tier and bills from credits. Ollama runs models locally for free.

## Decision
1. **Code against `Microsoft.Extensions.AI` abstractions** (`IChatClient`, `IEmbeddingGenerator`) in `Inventory.Core`. Providers are registered in `Program.cs` from config: Ollama (local), Azure OpenAI, Gemini, Bedrock.
2. **Build locally first with Ollama** (free, offline), then swap providers per cloud stage without changing feature code.
3. **Vector store:** start in memory, then Azure AI Search Free on Azure. No paid vector services (OpenSearch Serverless, AI Search Basic+, Vertex Search) in this project.
4. **Agents get read-only tools** that call the same services as the API. Write tools are separate and off by default (same rule as the MCP server ADR).
5. **Only demo data** (see `docs/DEMO_DATA.md`) is ever sent to a hosted model, because free tiers may use prompts for training or review.

## Consequences

**Positive**:
- One feature, four providers: a clear comparison of abstraction, cost and vendor lock-in.
- Most development is free and offline.

**Tradeoffs**:
- Provider-specific extras (Bedrock Guardrails, AI Search semantic ranker) are used only where they map cleanly.
- The abstraction lags some brand-new provider features.

**Risks**:
- Token charges on Azure/AWS → *Mitigation*: small models, short prompts, per-user rate limits, budgets from `docs/CLOUD.md`, delete deployments after each stage.
- Model retirements break a stage → *Mitigation*: model ids live in config, not code.

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/ai-features-behind-microsoft-extensions-ai
