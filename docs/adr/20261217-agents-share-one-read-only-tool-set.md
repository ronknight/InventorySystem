# ADR: Agents, providers and the MCP server share one read-only tool set

## Date (ISO)
2026-12-17

**Context**: The plan already has a restock agent on Bedrock (Stage 16) and an MCP server (Stage 17), and the AI features are coded against `Microsoft.Extensions.AI` (see `20261216-ai-features-behind-microsoft-extensions-ai.md`). More agents are useful in an inventory app: a stock Q&A agent, restock suggestions and, later, an order-entry assistant. Each cloud offers its own managed agent runtime, with different costs (checked 2026-12-17): Azure Foundry prompt agents add no orchestration charge but tokens are paid; Bedrock AgentCore Runtime and Memory bill per vCPU-hour, GB-hour and record; Vertex AI Agent Runtime is pay-as-you-go; the Gemini API has a rate-limited free tier. Writing tools separately for each cloud and for MCP would repeat work and drift.

## Decision
1. **One tool set, `IInventoryTools`, in `Inventory.Core`**: `SearchProducts`, `GetProduct`, `GetLowStock`, `GetSalesHistory`, later `SuggestReorderQty`, `GetStores`, `DraftOrder`. The tools call the same services as the API.
2. **The agent loop runs in our code** (`IChatClient` with function invocation), first locally on Ollama (stretch stage 13c), then on Azure OpenAI, Bedrock and Gemini by changing the registered client. The MCP server exposes the same tools.
3. **Managed agent runtimes are optional extras**: at most one Foundry prompt agent over the OpenAPI spec. No AgentCore Runtime or Memory, no Vertex Agent Runtime, no Foundry hosted agents.
4. **Calculations stay in tested C#** (`SuggestReorderQty`); the model chooses tools and explains results.
5. **Writes are drafts only**: `DraftOrder` returns a draft; a person confirms before the Stage 07 endpoint creates the order.

## Consequences

**Positive**:
- Tools are written and tested once; every provider and MCP client gets the same behaviour.
- Agent work is free and offline until a cloud stage.
- No stage in the core plan moves; agents sit in stretch lines and existing stages 14, 16 and 17.

**Tradeoffs**:
- Managed features of each cloud (AgentCore Memory, Foundry threads) are not used, so the comparison is about models and tool calling, not runtimes.
- Small local models call tools less reliably than hosted ones.

**Risks**:
- Agent loops spend tokens quickly → *Mitigation*: cap tool calls per question (about 5), per-user rate limits, budgets from `docs/CLOUD.md`.
- A model invents products or quantities → *Mitigation*: answers must cite product ids from tool results; quantities come only from `SuggestReorderQty`.
- An agent changes data → *Mitigation*: all tools read-only except `DraftOrder`, which never commits.

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/agents-share-one-read-only-tool-set
