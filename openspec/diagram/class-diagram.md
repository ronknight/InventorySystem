# Class diagram (CodeIgniter 4 app)

The main classes in `app/` and how they depend on each other. Controllers handle a request; models talk to the database. Every controller extends `BaseController`, and the two filters run before a controller is reached. The tables behind the models are in [data-model.md](data-model.md).

## Controllers and filters

```mermaid
classDiagram
    direction LR
    class BaseController {
        #array permissions
        #render(view, data)
        #can(key) bool
        #canGrant(keys) bool
        #isSuperAdmin() bool
        #groupPermissions(groupId) array
        #ownGroupId() int
        #fieldErrors(rules) array
    }
    class AuthFilter {
        +before(request) redirect to login if signed out
    }
    class PermissionFilter {
        +before(request, keys) redirect or 403 JSON
    }
    class Auth { +login() +logout() }
    class Dashboard { +index() }
    class Products { +index() +fetchProductData() +create() +update(id) +remove() }
    class Orders { +index() +fetchOrdersData() +create() +update(id) +getProductValueById() +getTableProductRow() +remove() +printDiv(id) }
    class Reports { +index() +export() }
    class Groups { +index() +create() +edit(id) +delete(id) }
    class Users { +index() +create() +edit(id) +delete(id) +profile() +setting() }
    class Company { +index() }
    class Catalog["Brands / Category / Stores / Attributes"] { +index() +fetch*Data() +create() +update(id) +remove() }

    BaseController <|-- Dashboard
    BaseController <|-- Products
    BaseController <|-- Orders
    BaseController <|-- Reports
    BaseController <|-- Groups
    BaseController <|-- Users
    BaseController <|-- Company
    BaseController <|-- Catalog
    BaseController <|-- Auth
    AuthFilter ..> Auth : redirects to
    PermissionFilter ..> BaseController : guards
```

## Models

```mermaid
classDiagram
    direction LR
    class Model_orders {
        +string error
        +getOrdersData(id)
        +getOrdersItemData(orderId)
        +buildItems(productIds, qtys, keepRates) array|null
        +calculateTotals(items, discount, company) array|null
        +create(order, items, totals) int
        +update(id, order, items, totals) bool
        +remove(id) bool
        +keepRates(orderId) array
        +countTotalPaidOrders() int
        -changeStock(productId, delta) bool
        -newBillNo() string
    }
    class Model_products {
        +getProductData(id)
        +getActiveProductData()
        +create(data) +update(data, id) +remove(id)
        +countTotalProducts() int
    }
    class Model_groups {
        +PERMISSION_TABLE$
        +allPermissionKeys()$ array
        +cleanPermissions(posted)$ array
        +decodePermissions(serialized)$ array
        +getGroupData(id)
        +getUserGroupByUserId(userId)
        +getUserPermissions(userId) array
        +create(data) +edit(data, id) +delete(id)
        +existInUserGroup(id) bool
    }
    class Model_users {
        +getUserData(id) +getUserGroup(userId)
        +create(data, groupId) int
        +edit(data, id, groupId) bool
        +delete(id) bool
        +countTotalUsers() int
    }
    class Model_company { +CURRENCY_SYMBOLS$ +getCompanyData(id) +update(data, id) +companyCurrency() string }
    class Model_reports { +getOrderYear() array +getOrderData(year) array }
    class Model_auth { +check_email(email) bool +login(email, password) }
    class Model_catalog["Model_brands / category / stores / attributes"] { +get*Data() +getActive*() +create() +update() +remove() }

    Model_orders ..> Model_products : prices and stock
    Model_reports ..> Model_orders : reads paid orders
    Model_users ..> Model_groups : user_group link
    Model_products ..> Model_catalog : brand, category, store ids
```

`Orders` uses `Model_orders`, `Model_products` and `Model_company`; `Users` and `Groups` use `Model_users` and `Model_groups`; `BaseController` uses `Model_groups` (permissions) and `Model_company` (footer, currency).
