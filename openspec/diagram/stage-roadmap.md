## 4-week roadmap (Dec 17, 2026 → Jan 13, 2027)

```mermaid
graph LR
    subgraph W1["Week 1: CI4 sprint + .NET start"]
        S01["01 CI4 day 1"] --> S02["02 CI4 day 2 + demo data"] --> S03["03 .NET setup"] --> S04["04 EF Core + products"] --> S05["05 Brands CRUD + tests"]
    end
    subgraph W2["Week 2: business logic"]
        S06["06 Order totals (TDD)"] --> S07["07 Order endpoints + stock"] --> S08["08 Paging + OpenAPI"]
    end
    subgraph W3["Week 3: security, quality, containers"]
        S09["09 JWT login"] --> S10["10 Permission policies"] --> S11["11 Errors, logging, config"] --> S12["12 GitHub Actions CI"] --> S13["13 Docker + local AI search"]
    end
    subgraph W4["Week 4: 3 clouds + AI, MCP"]
        S14["14 Azure + AI Search"] --> S15["15 Google Cloud + Gemini RAG"] --> S16["16 AWS + Bedrock agent"] --> S17["17 MCP server"] --> S18["18 Review and demo"]
    end
    S05 --> S06
    S08 --> S09
    S13 --> S14
    S13 -.-> S13c["13c Local stock agent (stretch)"]
    S13c -.-> S16
    S00["00 Anytime: 3 cloud accounts + budget alerts"] -.-> S14
    Later["After Jan 13: stock ledger, gap-analysis features, MVC pages, order-entry assistant"]
    S18 -.-> Later
```

## Each stage

```mermaid
graph TD
    P["Read proposal.md + tasks.md"] --> B["Branch stage-NN-name"]
    B --> T["Ron codes the tasks<br/>(hints on request)"]
    T --> Push["Push branch"]
    Push --> R{"Review<br/>against tasks + checks"}
    R -->|changes| T
    R -->|ok| D["Update docs, diagrams, ADR, CHANGELOG"]
    D --> M["Merge"] --> N["Next stage spec"]
```
