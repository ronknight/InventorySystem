## Data model today (`stock.sql`)

No foreign keys exist in the database; the lines show the relationships the code relies on. Dashed lines are ids stored as JSON text in `products`.

```mermaid
erDiagram
    users ||--|| user_group : "has one"
    groups ||--o{ user_group : "assigned to"
    stores ||--o{ products : "store_id"
    brands }o..o{ products : "brand_id (JSON text)"
    categories }o..o{ products : "category_id (JSON text)"
    attributes ||--o{ attribute_value : "attribute_parent_id"
    attribute_value }o..o{ products : "attribute_value_id (JSON text)"
    orders ||--|{ orders_item : "order_id"
    products ||--o{ orders_item : "product_id"
    users ||--o{ orders : "user_id"

    users {
        int id PK
        varchar username
        varchar email
        varchar password "password_hash"
    }
    groups {
        int id PK
        varchar group_name
        text permission "PHP serialize()"
    }
    products {
        int id PK
        varchar sku
        varchar price "text number"
        varchar qty "overwritten in place"
        int store_id
        int availability
    }
    orders {
        int id PK
        varchar bill_no
        varchar date_time "unix time as text"
        varchar net_amount
        int paid_status "1 paid, 2 unpaid"
    }
    orders_item {
        int id PK
        int order_id
        int product_id
        varchar qty
        varchar rate "price at sale"
    }
    company {
        int id PK
        varchar vat_charge_value
        varchar service_charge_value
        varchar currency
    }
```

## Part C core (draft, pending the owner's feature pick)

```mermaid
erDiagram
    locations ||--o{ stock_movements : "at"
    products ||--o{ stock_movements : "of"
    suppliers ||--o{ purchase_orders : "from"
    purchase_orders ||--|{ purchase_order_lines : "has"
    purchase_order_lines ||--o{ stock_movements : "receipt"
    orders_item ||--o{ stock_movements : "sale"
    users ||--o{ stock_movements : "by"

    stock_movements {
        bigint id PK
        int product_id
        int location_id
        decimal qty "+ in, - out"
        varchar reason "receipt, sale, adjust, transfer, count, return"
        decimal unit_cost
        datetime at
        int user_id
    }
    locations {
        int id PK
        varchar name
        int parent_id "warehouse > bin"
    }
```
