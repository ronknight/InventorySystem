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
    classDef done fill:#d4edda,stroke:#28a745,color:#155724
    classDef built fill:#fff3cd,stroke:#d39e00,color:#664d03
    class S01,S02 done
    class S03,S04,S05,S06,S07,S08,S09,S10,S12,S13 built
```

Green = done (Stages 01–02, released as v2.0.0). Yellow = built and tested, in review (for 13: the containers, not the local AI search).

## Timeline (Gantt)

```mermaid
gantt
    title InventorySystem modernization, Dec 2026 to Jan 2027
    dateFormat YYYY-MM-DD
    axisFormat %b %d
    section Part A: CodeIgniter 4
    01 CI4 port day 1            :done, s01, 2026-12-17, 1d
    02 CI4 port day 2 + demo data :done, s02, 2026-12-18, 1d
    v2.0.0 release               :milestone, rel2, 2026-12-18, 0d
    section Part B: .NET API
    03 .NET setup                :s03, 2026-12-19, 1d
    04 EF Core + products        :s04, 2026-12-20, 1d
    05 Brands CRUD + tests       :s05, 2026-12-21, 2d
    06 Order totals (TDD)        :s06, 2026-12-24, 2d
    07 Order endpoints + stock   :s07, after s06, 2d
    08 Paging + OpenAPI          :s08, after s07, 2d
    section Security, quality, containers
    09 JWT login                 :s09, 2026-12-31, 1d
    10 Permission policies       :s10, after s09, 1d
    11 Errors, logging, config   :s11, after s10, 1d
    12 GitHub Actions CI         :s12, after s11, 1d
    13 Docker + local AI search  :s13, after s12, 2d
    section Clouds + AI
    14 Azure + AI Search         :s14, 2027-01-07, 1d
    15 Google Cloud + Gemini RAG :s15, after s14, 2d
    16 AWS + Bedrock agent       :s16, after s15, 2d
    17 MCP server                :s17, after s16, 1d
    18 Review and demo           :milestone, s18, 2027-01-13, 0d
```

## Each stage

```mermaid
graph TD
    P["Read proposal.md + tasks.md"] --> B["Branch stage-NN-name"]
    B --> T["Owner codes the tasks<br/>(hints on request)"]
    T --> Push["Push branch"]
    Push --> R{"Review<br/>against tasks + checks"}
    R -->|changes| T
    R -->|ok| D["Update docs, diagrams, ADR, CHANGELOG"]
    D --> M["Merge"] --> N["Next stage spec"]
```
