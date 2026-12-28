# AI on the clouds: semantic search, RAG and agents over the inventory

**Scope (owner's choice, Dec 16):** all three clouds with one AI service each, in week 4.

## What we build, in inventory terms
| Feature | Example | Pattern |
|---|---|---|
| **Semantic product search** | "present for a baby" finds *Circus Parade Baby Gift Set* and "write a letter" finds *Polkadot Pen*, with few or no shared words | Embeddings + vector search |
| **Ask the inventory (RAG)** | "Which kitchen items are low on stock and sold well last December?" | Retrieve rows and products → give them to a model → grounded answer with product ids |
| **Stock agent** | "Draft a restock list for items under 10 and explain why" | A model that calls our API (or MCP tools) in a loop: list low stock → sales history → propose quantities. Read-only |

## One interface, many providers
The app codes against **`Microsoft.Extensions.AI`** (`IEmbeddingGenerator<string, Embedding<float>>`, `IChatClient`). Each provider is one registration in `Program.cs`, selected by config, so the same feature runs on:

| Where | Model host ("contained model") | Vector store | Cost |
|---|---|---|---|
| **Local (laptop)** | **Ollama** in a container or app: `nomic-embed-text` for embeddings, a small chat model (e.g. Llama or Gemma, 3–8B) | In-memory, then MySQL table of float arrays | Free |
| **Azure** | **Azure OpenAI in Azure AI Foundry**: `text-embedding-3-small` + a small GPT model, Standard (pay-per-token) deployment | **Azure AI Search, Free tier** (1 per subscription, 50 MB, 3 indexes; vector fields work, semantic ranker isn't on Free) | AI Search free. **Foundry models have no free tier**: tokens are paid, covered by the $200 / 30-day credit. 500 products ≈ well under $0.10 to embed |
| **Google Cloud** | **Gemini Developer API** (AI Studio key): Gemini embedding + a Flash / Flash-Lite model | Vectors in the API process (small catalog) or MySQL | **Free tier**, rate-limited (tens to hundreds of requests/day per model). Free-tier prompts may be used by Google and reviewed by humans: **demo data only**. Vertex AI is the paid/enterprise path on the $300 credit |
| **AWS** | **Amazon Bedrock** Converse API with tool use (e.g. a Llama or Nova model) | Not needed for the agent | **No free tier.** Pay per token from the Free plan credits, if Bedrock is enabled on your plan (check the console; otherwise it needs the Paid plan) |

## Cost traps (do not create)
- **Bedrock Knowledge Bases with OpenSearch Serverless**: OpenSearch Serverless bills a minimum number of capacity units around the clock, which comes to hundreds of dollars a month. If you try Knowledge Bases later, use the **S3 Vectors** store.
- **Azure AI Search Basic or higher** (billed hourly), the **semantic ranker** on paid tiers, **Provisioned (PTU)** model deployments in Foundry.
- **Vertex AI Search / Agent Builder** data stores and **Vertex endpoints with dedicated machines** (billed per node-hour).
- **Bedrock AgentCore Runtime and Memory** (billed per vCPU-hour, GB-hour and stored record), **Vertex AI Agent Runtime** (formerly Agent Engine, pay-as-you-go), **Foundry hosted agents** (billed per vCPU and memory hour). Run agent loops inside our own API or Lambda instead.
- **GPUs** anywhere. "Contained models" in the cloud means hosted APIs here; self-hosting Ollama on a GPU VM is not free.
- Leaving any chat endpoint public: put the AI endpoints behind the Stage 09–10 auth, and cap requests per user.

## Stages (Stage 13 local, then one cloud + one AI service per evening in week 4)
| # | Stage | Topics |
|---|---|---|
| 13 ✅ | Docker + **local AI**: `Microsoft.Extensions.AI` + Ollama; embed product names/descriptions; `GET /api/products/search?q=` ranks by cosine similarity | Embeddings, vector similarity, provider abstraction |
| 13c | **Local stock agent** (stretch): `IInventoryTools` in `Core`; `POST /api/agent/ask` with `IChatClient` + `UseFunctionInvocation()` on a tool-capable Ollama model; log each tool call | Agent loop, function calling, tool design |
| 14 | **Azure**: deploy; swap to Azure OpenAI embeddings; push vectors to an Azure AI Search Free index; hybrid (keyword + vector) query | Managed vector search, hybrid search, Foundry deployments |
| 15 | **Google Cloud**: deploy to Cloud Run; "Ask the inventory" RAG endpoint with the Gemini free tier, answers cite product ids | RAG, grounding, prompt design, serverless containers |
| 16 | **AWS**: deploy to Lambda; restock agent with Bedrock Converse tool use calling our read-only services | Agents, tool calling, IAM, guardrails |
| 17 | **MCP server**: the same tools over MCP, driven from any MCP client or the AWS agent | MCP, tool design |

## Agents
One read-only tool set, **`IInventoryTools`** in `Inventory.Core`, is shared by every agent, every provider and the MCP server (see [ADR](adr/20261217-agents-share-one-read-only-tool-set.md)).

| Agent | Example | Tools | Writes? | When |
|---|---|---|---|---|
| **Stock Q&A** | "Which mugs are under 10 and sold well last December?" | `SearchProducts`, `GetProduct`, `GetLowStock`, `GetSalesHistory` | No | 13c, then 14 |
| **Restock suggestions** | "Draft a restock list for items under 10 and explain why" | Same + `SuggestReorderQty` | No | 16 |
| **Order-entry assistant** | "12 tea cosies and 6 teapots for Store 2" → draft order | `SearchProducts`, `GetStores`, `DraftOrder` | Only after a person confirms | After Jan 13 |
| Data-quality check (optional) | Products with no category, zero price or duplicate names | `ListProducts` | No | After Jan 13 |

- **Math stays in C#.** `SuggestReorderQty` computes quantities from sales velocity and lead time in tested code; the model picks which items to look at and explains the result.
- **Writes are never automatic.** `DraftOrder` returns a draft; the Stage 07 endpoint creates the order only after a person confirms.
- **Loop limits:** at most about 5 tool calls per question; agent endpoints sit behind the Stage 09–10 auth with per-user rate limits.

| Where | Agent option | Cost (checked 2026-12-17) |
|---|---|---|
| Local | `Microsoft.Extensions.AI` function calling + Ollama | Free |
| Azure | Same endpoint on Azure OpenAI; optionally a **Foundry prompt agent** calling the API's OpenAPI spec | Prompt-agent orchestration has no extra charge; model tokens are paid (credit) |
| AWS | Bedrock Converse tool use inside Lambda | Tokens paid from credits; no AgentCore |
| Google | Gemini API function calling (optionally the Agent Development Kit) on Cloud Run | Gemini free tier (demo data only); no Agent Runtime |

## Guardrails
- Tools are read-only; any write (e.g. creating a purchase order) is a separate, off-by-default tool.
- Answers must cite product ids from retrieved rows; if nothing is retrieved, the endpoint says so instead of guessing.
- Log prompts and tool calls (without secrets) so the behaviour can be shown in a demo.
