## Create order (today's rules, kept in every version)

```mermaid
sequenceDiagram
    actor U as User
    participant C as Orders controller
    participant M as Orders model / service
    participant DB as MySQL
    U->>C: POST /orders/create (customer, product[], qty[], discount)
    C->>C: permission createOrder? validate product[] required
    C->>M: create()
    loop each line
        M->>DB: SELECT product (price from DB, never from the browser)
        M->>M: qty is a positive whole number? rate = price, amount = rate × qty
    end
    M->>DB: SELECT company (VAT %, service %)
    M->>M: gross, service, VAT, discount (≥ 0, capped at total), net
    M->>DB: BEGIN
    M->>DB: INSERT orders (bill_no BILPR-xxxx, paid_status 2)
    loop each line
        M->>DB: INSERT orders_item
        M->>DB: UPDATE products.qty = qty − line qty
    end
    M->>DB: COMMIT
    C-->>U: redirect /orders/update/{id} + "Successfully created"
```

On **update**, the old lines' quantities go back into stock first, existing lines keep the price they were sold at, and new lines take the current price. In Part C the `UPDATE products.qty` steps become `INSERT stock_movements` rows.
