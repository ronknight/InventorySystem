# ADR: Product vectors live in the API's memory and are updated during a search

## Date (ISO)
2026-12-27

**Context**: Semantic search (Stage 13b) needs a vector for every product. The PHP app also adds and edits products, and knows nothing about vectors. The schema can't change in Part A, so there is no column or table to store them in. The catalog is small: 500 demo products. Measured on the owner's laptop with Ollama and `nomic-embed-text`: about 3 seconds for all 500, then about 0.02 to 0.03 seconds for a search.

## Decision
1. **Keep the vectors in memory** (`ProductIndex`, one per app), next to the text each was made from.
2. **Bring them up to date in each search:** read all product texts, and ask the model only about the ones that are new or changed.
3. **Compare the question with every vector.** No approximate index.

## Consequences

**Positive**:
- No schema change, and no job to run after an edit in the PHP app.
- Results are never out of date.

**Tradeoffs**:
- The first search after a start is slow, and on a paid provider it costs one embedding of the whole catalog.
- Every search reads all product texts, and one search at a time updates and ranks. Fine for hundreds of products, not for hundreds of thousands.
- Each running copy of the API has its own vectors.

**Risks**:
- Hosts that sleep or scale to zero (App Service F1, Cloud Run, Lambda) build the index again and again → *Mitigation*: Stage 14 moves the vectors to Azure AI Search.

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/product-vectors-in-memory
