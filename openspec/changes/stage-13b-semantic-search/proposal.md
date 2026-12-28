## Why

`GET /api/products?search=` only finds text that is in the name or SKU. People search for what they need: "present for a baby", "hang coats on the wall".

## What Changes

- `GET /api/products/search?q=&limit=`: products by meaning, best match first, with a score.
- `Inventory.Core/Search`: the product text, an in-memory index of vectors, and the search. It only knows `Microsoft.Extensions.AI`, not Ollama.
- `Inventory.Api/Ai`: picks the provider from the `Ai` settings, and limits AI requests to 30 a minute per user.

## Design

- **Kept up to date by comparing texts:** each search reads the product texts and asks the model only about new and changed ones, so edits in the PHP app show up at once. See the ADR `20261227-product-vectors-in-memory.md`.
- **No minimum score.** With `nomic-embed-text` a question about nothing in the shop ("car engine oil") still scores about 0.5, and good matches start around 0.57. A cutoff would hide good results, so the score is returned and the reader decides.
- **The model is optional.** Without a provider, or when it doesn't answer, this endpoint is a 503 and everything else works.
- **Tests use a fake model** with fixed answers. CI needs no Ollama.

## Non-goals

- Ollama in Compose, and a chat model or agent (13c).
- Hosted providers (Stages 14–16).
