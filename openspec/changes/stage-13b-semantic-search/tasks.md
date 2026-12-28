## Completion Status

- [x] Task 1: Product text, vector index and search in `Inventory.Core`
- [x] Task 2: Provider from config, and the endpoint
- [x] Task 3: Limit per user
- [x] Task 4: Tests with a fake model
- [x] Task 5: Try it with Ollama and the demo data

## Checks
- With Ollama running, "present for a baby" returns baby gift sets first.
- With Ollama stopped, the search is a 503 and `GET /api/products` still works.
- Rename a product in the PHP app: the next search uses the new name.

## Check your understanding
1. Why does the same model have to make the product vectors and the question's vector?
2. What does the first search do that later ones don't? What happens after a restart?
3. Which files change to use Azure OpenAI instead of Ollama, and which don't?
