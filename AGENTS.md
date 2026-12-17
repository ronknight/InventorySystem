# AGENTS.md: InventorySystem

## Working mode: the owner codes, the agent coaches
This repo is a learning project. Unless the owner asks otherwise:
- Explain the concept, then give a starter, checklist or hint. Don't write the whole feature.
- Review the owner's branch against the stage's `openspec/changes/<stage>/tasks.md`.
- Keep answers short and point to the docs in this repo.

## With every change
1. **Code**: only what the stage's tasks ask for.
2. **Tests**: add or update tests where the stage has them.
3. **Docs**: update affected files under `docs/`.
4. **Diagrams**: if data flow, control flow or the user experience changed, update the matching `openspec/diagram/*.md` (mermaid).
5. **ADR**: for an architectural decision, add `docs/adr/YYYYMMDD-<kebab-title>.md` using the template in `docs/adr/`.
6. **Changelog**: add a line to `CHANGELOG.md`.

## Where things live
- Requirements → `PRD.md` · Stages → `docs/ROADMAP.md`
- Docs → `docs/` · Decisions → `docs/adr/`
- Specs → `openspec/specs/` · Planned changes (one per stage) → `openspec/changes/` · Diagrams → `openspec/diagram/`

## Rules that carry across every stage
- Never change the database schema in Part A.
- `groups` is a reserved word in MySQL 8: always quote it (`` `groups` ``).
- Explicit routes only; no auto routing.
- CSRF on every POST; passwords only through `password_hash` / `password_verify`.
