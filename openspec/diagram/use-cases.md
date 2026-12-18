# Use cases

Who can do what. Mermaid has no UML use-case shape, so actors are drawn as rounded nodes and use cases as stadium shapes, grouped by the system boundary. What a real user can do depends on the permissions ticked for their group; the three actors below match the demo data (Administrator, `Demo Staff`, `Demo Viewer`).

```mermaid
flowchart LR
    Admin(["👤 Administrator"])
    Staff(["👤 Staff"])
    Viewer(["👤 Viewer"])

    subgraph sys["InventorySystem"]
        direction TB
        UC1(["Sign in / sign out"])
        UC2(["View dashboard"])
        UC3(["Manage products<br/>with images"])
        UC4(["Manage brands, categories,<br/>stores, attributes"])
        UC5(["Create and edit orders"])
        UC6(["Print invoice"])
        UC7(["Mark order paid"])
        UC8(["View sales report"])
        UC9(["Export report:<br/>print, PDF, CSV"])
        UC10(["Manage users"])
        UC11(["Manage groups<br/>and permissions"])
        UC12(["Company settings:<br/>currency, VAT, service"])
        UC13(["Edit own profile<br/>and password"])
    end

    Viewer --- UC1 & UC2 & UC8 & UC13
    Staff --- UC1 & UC2 & UC3 & UC5 & UC6 & UC7 & UC8 & UC13
    Staff -. view only .- UC4
    Admin --- UC1 & UC2 & UC3 & UC4 & UC5 & UC6 & UC7 & UC8 & UC9 & UC10 & UC11 & UC12 & UC13

    UC5 -. includes .-> UC6
    UC8 -. extends .-> UC9
```

| Use case | Permission keys | Notes |
|---|---|---|
| Manage products | `createProduct`, `updateProduct`, `viewProduct`, `deleteProduct` | Images are checked by content and renamed |
| Create and edit orders | `createOrder`, `updateOrder` | Stock must be available; prices come from the database |
| View / export report | `viewReports` | Paid orders only |
| Manage users and groups | `*User`, `*Group` | You can only grant rights you hold yourself |
| Company settings | `updateCompany` | One company row |
| Own profile and password | `viewProfile`, `updateSetting` | Your group can't be changed here |
