## Create order (today's rules, kept in every version)

```mermaid
sequenceDiagram
    actor U as User
    participant C as Orders controller
    participant M as Model_orders
    participant DB as MySQL
    U->>C: POST /orders/create (customer, product[], qty[], discount)
    C->>C: permission createOrder? validate product[], qty[] (whole numbers ≥ 1)
    C->>M: buildItems()
    loop each line
        M->>DB: SELECT product (price from DB, never from the browser)
        M->>M: product exists and is active? rate = price, amount = rate × qty
    end
    M->>DB: SELECT company (VAT %, service %)
    M->>M: gross, service, VAT, discount (≥ 0, capped at total), net
    M->>DB: BEGIN
    M->>DB: INSERT orders (bill_no BILPR-xxxx, paid_status 2)
    loop each line
        M->>DB: INSERT orders_item
        M->>DB: UPDATE products SET qty = qty − n WHERE id = ? AND qty ≥ n
        alt no row changed (not enough stock)
            M->>DB: ROLLBACK
            C-->>U: form again + "Not enough stock for … (k left)"
        end
    end
    M->>DB: COMMIT
    C-->>U: redirect /orders/update/{id} + "Successfully created"
```

On **update**, the old lines' quantities go back into stock first, existing lines keep the price they were sold at (even if the product was since deleted or made inactive), and new lines take the current price of an active product. The order keeps the user who created it. In Part C the `UPDATE products.qty` steps become `INSERT stock_movements` rows.

## The same order through the .NET API

```mermaid
sequenceDiagram
    participant C as API client
    participant E as OrderEndpoints
    participant S as OrderService
    participant D as MySQL `stock`
    C->>E: POST /api/orders {items: [{productId, qty}], discount}
    E->>E: validate (400 names the fields)
    E->>S: CreateAsync(draft, userId)
    S->>D: BEGIN
    S->>D: prices of the available products
    alt a product is missing or inactive
        S-->>E: ProductUnavailable
        E-->>C: 400 problem+json
    end
    S->>S: OrderCalculator.Totals (decimal)
    S->>D: INSERT orders, orders_item
    loop each product, in id order
        S->>D: UPDATE products SET qty = qty - n WHERE qty >= n
    end
    alt not enough stock
        S->>D: ROLLBACK
        S-->>E: NotEnoughStock
        E-->>C: 409 problem+json
    else
        S->>D: COMMIT
        S-->>E: Saved
        E-->>C: 201 + Location
    end
```

An edit (`PUT /api/orders/{id}`) first locks the order row with `SELECT … FOR UPDATE`, then changes each product's stock by the difference between the old and new lines.
