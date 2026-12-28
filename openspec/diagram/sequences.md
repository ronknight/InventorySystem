# Sequence diagrams

Step-by-step message flows for the main interactions. Creating an order is in [order-flow.md](order-flow.md).

## Sign in

```mermaid
sequenceDiagram
    actor U as User
    participant F as Filters (csrf)
    participant A as Auth controller
    participant T as Throttler
    participant M as Model_auth
    participant DB as MySQL
    U->>F: POST /auth/login (email, password, csrf token)
    F->>A: token ok
    A->>T: check(ip, 10 per minute)
    alt too many attempts
        A-->>U: "Too many sign-in attempts"
    else allowed
        A->>M: check_email(email)
        M->>DB: SELECT id FROM users WHERE email = ?
        alt email exists
            A->>M: login(email, password)
            M->>DB: SELECT * FROM users WHERE email = ?
            M->>M: password_verify(password, hash)
        else unknown email
            A->>A: password_verify(password, dummy hash)<br/>same time as a wrong password
        end
        alt match
            A->>A: session()->regenerate(true)<br/>set id, logged_in
            A-->>U: redirect /dashboard
        else no match
            A-->>U: "Incorrect username/password combination"
        end
    end
```

## Sign out

```mermaid
sequenceDiagram
    actor U as User
    participant P as Page (sidebar)
    participant F as Filters (csrf)
    participant A as Auth controller
    U->>P: click Logout
    P->>F: POST /auth/logout (hidden form with csrf token)
    F->>A: token ok
    A->>A: session()->destroy()
    A-->>U: redirect /auth/login
    Note over U,A: A GET to /auth/logout is a 404,<br/>so another site can't sign you out.
```

## Report and CSV export

```mermaid
sequenceDiagram
    actor U as Owner
    participant F as Filters (auth, permission:viewReports)
    participant R as Reports controller
    participant M as Model_reports
    participant DB as MySQL
    U->>F: POST /reports (select_year=2011)
    F->>R: index()
    R->>M: getOrderYear()
    M->>DB: SELECT date_time, gross_amount FROM orders WHERE paid_status = 1
    R->>R: year must be one of the offered years
    R->>M: getOrderData(2011)
    M-->>R: 12 monthly totals, rounded to cents
    R-->>U: chart + table + Print / Download CSV
    U->>F: GET /reports/export?year=2011
    F->>R: export()
    R-->>U: paid-sales-2011.csv (text/csv, attachment)
```

## AJAX list (DataTables) with a permission check

```mermaid
sequenceDiagram
    actor U as User
    participant B as Browser (DataTables)
    participant F as Filters
    participant C as Products controller
    participant M as Model_products
    U->>B: open /products
    B->>F: GET /products/fetchProductData (X-Requested-With)
    alt missing viewProduct
        F-->>B: 403 {"success": false, "messages": "..."}
    else allowed
        F->>C: fetchProductData()
        C->>M: getProductData()
        C->>C: esc() every cell, buttons only if can(update or delete)
        C-->>B: {"data": [...]} JSON_HEX_* encoded, nosniff
    end
    B-->>U: table with search, sort, paging
```

## API sign-in and an authorized request (.NET)

```mermaid
sequenceDiagram
    participant C as API client
    participant A as Inventory.Api
    participant D as MySQL `stock`
    C->>A: POST /api/auth/login {email, password}
    A->>A: more than 10 attempts a minute from this IP? 429
    A->>D: user by email
    A->>A: bcrypt check (a dummy hash if the email is unknown)
    alt no match
        A-->>C: 401 "Incorrect username/password combination"
    else match
        A-->>C: 200 {accessToken, expiresAt}
    end
    C->>A: GET /api/brands, Authorization: Bearer <token>
    A->>A: signature, issuer, audience, expiry (401)
    A->>D: permission keys of the user's group
    alt viewBrand is not one of them
        A-->>C: 403
    else
        A->>D: SELECT brands
        A-->>C: 200
    end
```

## Product search by meaning (.NET)

```mermaid
sequenceDiagram
    participant C as API client
    participant A as Inventory.Api
    participant I as ProductIndex (memory)
    participant D as MySQL `stock`
    participant M as Embedding model (Ollama)
    C->>A: GET /api/products/search?q=present for a baby
    A->>A: signed in (401), viewProduct (403), 30 a minute per user (429)
    A->>D: name, description and categories of every product
    A->>I: rank these texts for this question
    I->>M: the question
    opt new or changed texts (all of them after a start)
        I->>M: those texts, 100 at a time
    end
    alt no provider, or no answer
        A-->>C: 503, the rest of the API still works
    else
        I-->>A: closest ids and scores
        A->>D: those products
        A-->>C: 200, best match first
    end
```
