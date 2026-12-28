## Completion Status

- [x] Task 1: Check PHP password hashes
- [x] Task 2: Issue and validate tokens
- [x] Task 3: Require sign-in by default
- [x] Task 4: Limit sign-in attempts
- [x] Task 5: Tests, ADR, README

## Checks
- `admin@admin.com` signs in with the password from the PHP app.
- An unknown email and a wrong password get the same answer.
- A token that is expired, signed with another key or meant for another audience is a 401.
- With `Jwt:Key` missing or short, the app doesn't start.

## Check your understanding
1. Anyone can read the contents of a JWT. Why is it still safe to trust them?
2. Why are permissions not in the token?
3. Why is a password checked even when the email is unknown?
