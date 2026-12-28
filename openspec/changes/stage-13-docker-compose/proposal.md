## Why

One container image that runs the same on a laptop, in CI and on each cloud (Stages 14–16).

## What Changes

- `dotnet/Dockerfile`: multi-stage build, chiseled runtime image.
- `dotnet/compose.yaml`: the API and its own MySQL, loaded from `stock.sql` on the first start.
- CI also builds the image.

## Design

- **Chiseled image:** no shell or package manager, and not root. There is less to attack and less to patch.
- **Secrets come from `dotnet/.env`**, which git ignores. Compose stops with a message when one is missing.
- **The database isn't reachable from outside** the Compose network, and the API uses its own MySQL user, not root.
- **The Compose file is in `dotnet/`**, because Compose would read the PHP app's `.env` in the repo root and fail on its format.
- **`/health` doesn't check the database.** Checks for that are Stage 11 (stretch).

## Non-goals

- Pushing the image to a registry (cloud stages), and local AI search (13b, 13c: stretch).
