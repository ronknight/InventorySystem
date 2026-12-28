## Completion Status

- [x] Task 1: Dockerfile
- [x] Task 2: Compose with MySQL
- [x] Task 3: Run the demo against the containers
- [x] Task 4: Build the image in CI

## Checks
- `docker compose up --build --wait` works from an empty volume, and `/health` answers on port 8081.
- `docker compose exec api sh` fails: there is no shell.
- Without `dotnet/.env`, Compose says which value is missing.

## Check your understanding
1. Why are the project files copied before the source?
2. Why does the health check use TCP and not the socket?
3. What happens to the data after `docker compose down`, and after `docker compose down --volumes`?
