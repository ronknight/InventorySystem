## Why

A test only protects the code if it runs on every change.

## What Changes

- `.github/workflows/dotnet.yml`: build and test the API on every push to `master` and every pull request, against MySQL 8.0 and 8.4.
- The PHP workflow (`tests.yml`) stays as it is; the two run side by side.

## Non-goals

- Deploying (cloud stages).
