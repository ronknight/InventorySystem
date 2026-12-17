# Changelog

## [Unreleased]
### Added
- Planning docs: `PRD.md`, `docs/ROADMAP.md`, `docs/ARCHITECTURE.md`, `docs/DATA_MODEL.md`, `docs/adr/`, `openspec/` specs, changes and mermaid diagrams.
- 4-week roadmap (18 stages), multi-cloud free-tier plan (`docs/CLOUD.md`), demo data plan (`docs/DEMO_DATA.md`), gap analysis (`docs/GAP_ANALYSIS.md`).
- Two-week condensed roadmap (`docs/ROADMAP-2-WEEK.md`), same stage numbers, cloud and AI as stretch lines.
- OpenSpec changes for Stage 01 (CI4 port, day 1), 03 (.NET setup) and 04 (EF Core products).
- ADRs: CI4 in place, staged learning, API and MCP before MVC, shared MySQL schema, new features in .NET only, four-week timeline, multi-cloud free-tier deployment.
- AI on the clouds plan (`docs/AI_CLOUD.md`) and ADR for Microsoft.Extensions.AI provider abstraction.
- Agents plan: shared read-only `IInventoryTools`, stretch stage 13c (local stock agent), restock and order-entry agents, agent cost traps; ADR for one shared tool set.
- Stage 01 (CI4 port): CodeIgniter 4.7 starter next to CI3 (`app/`, `public/`, `writable/`), `.env` config, global CSRF, AdminLTE layout and Dashboard.
- Stage 01 (CI4 port): login and logout, `AuthFilter`, `PermissionFilter` (`permission:<key>` on a route; redirect, or 403 JSON for AJAX), sidebar driven by the user's group; ADR for loading permissions on every request.
- Stage 01 (CI4 port): Brands screen (list, add, edit, remove) with one `permission:` filter per route; the pattern for Category, Stores and Attributes. Fixed on the way: AJAX URLs no longer depend on a trailing slash, and the edit button needs `updateBrand` instead of `viewBrand`.
- Stage 01 (CI4 port): Category, Stores and Attributes (with the values sub-page) on the Brands pattern; shared `can()` and `fieldErrors()` in `BaseController`. Fixed on the way: Attributes buttons and modals now follow the user's permissions (CI3 showed them to everyone), the Action column is only sent when its header is shown (no DataTables column warning for view-only users), labels point at their inputs, and a new attribute value must belong to an existing attribute.
