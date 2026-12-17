# ADR: Load the user's permissions on every request, not once at login

## Date (ISO)
2026-12-17

**Context**: In the CI4 port (Stage 01, task 5), two things need the signed-in user's permission keys (`viewBrand`, `createOrder`, ...): `PermissionFilter`, which allows or blocks a route, and the sidebar in `layouts/main`, which shows only the menus the user may open. A filter can stop a request but can't easily hand data to the controller. The keys live as a PHP-serialized array in `` `groups`.permission ``. CI3's `Admin_Controller` read them from the database in its constructor on every request.

Two options:
- **(a)** Read them once at login and keep them in the session.
- **(b)** Read them on every request: in `PermissionFilter` for the check, and in `BaseController::initController()` for the views.

## Decision
Use **(b)**. `Model_groups::getUserPermissions()` is the single place that reads and unserializes the keys (with `allowed_classes => false`). `PermissionFilter` calls it for the route check. `BaseController` calls it into `$this->permissions` when a user is signed in, and `BaseController::render()` passes it to every view as `user_permission`.

## Consequences

**Positive**:
- A change to a group, or a user moved to another group, applies on the next page load, as in CI3. Nobody keeps old rights until they sign out.
- No permission data in the session, so nothing in it can grow stale.
- One method reads the serialized column, so the safety rules for `unserialize` live in one place.

**Tradeoffs**:
- Up to two small indexed queries per page (filter and BaseController). Fine for this app's traffic.

**Risks**:
- A controller calls `view()` directly and forgets `user_permission`, so the sidebar shows only Dashboard and Logout → *Mitigation*: pages use `$this->render()`; the layout defaults `user_permission` to `[]`, so it never errors.

## Decision Owner
Project owner

## Implemented By
Claude Code, at the owner's request

## Git Tag
adr/load-permissions-per-request
