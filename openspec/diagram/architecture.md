## Current architecture (CodeIgniter 3.1.13)

```mermaid
graph TD
    Browser["Browser<br/>AdminLTE 2 + jQuery + DataTables"] -->|"page GET / form POST<br/>AJAX fetch*Data, create, update, remove"| Index["index.php<br/>(repo root)"]
    Index --> Router["CI3 auto routing<br/>/controller/method/arg"]
    Router --> Ctrl["Controllers<br/>extend Admin_Controller"]
    Ctrl -->|"constructor: load group permissions,<br/>not_logged_in() → redirect + exit"| Session[("PHP session<br/>files")]
    Ctrl --> Models["Model_* classes<br/>SQL via $this->db"]
    Models --> DB[("MySQL `stock`")]
    Ctrl -->|"render_template()"| Views["Views<br/>header, menu, sidebar, page, footer"]
    Ctrl -->|"upload_image()"| Files["assets/images/product_image/"]
```

## Part A target (CodeIgniter 4.7)

```mermaid
graph TD
    Browser["Browser<br/>same AdminLTE pages"] --> Public["public/index.php<br/>(web root)"]
    Public --> Routes["app/Config/Routes.php<br/>explicit routes only;<br/>each route names its filters"]
    Routes --> Filters{"Filters<br/>csrf → auth → permission:key"}
    Filters -->|"not signed in"| Login["redirect /auth/login"]
    Filters -->|"no permission"| Dash["redirect /dashboard<br/>(JSON 403 for AJAX)"]
    Filters -->|ok| Base["BaseController::initController<br/>loads the user's permission keys<br/>(Model_groups, every request)"]
    Base --> Ctrl["App\\Controllers\\*<br/>return responses"]
    Ctrl --> Models["App\\Models\\*<br/>query builder"]
    Models --> DB[("MySQL `stock`<br/>unchanged")]
    Ctrl -->|"render(): adds user_permission"| Views["app/Views/*<br/>layouts/main + sections;<br/>sidebar shows allowed menus"]
    Ctrl --> Files["public/assets/images/product_image/"]
```

## Part B/C target (ASP.NET Core)

```mermaid
graph LR
    subgraph Clients
        Agent["AI agents<br/>(any MCP client)"]
        Tools["Scripts, other apps"]
        User["Browser"]
    end
    Agent -->|"MCP (stdio / HTTP)"| Mcp["Inventory.Mcp<br/>C# MCP SDK<br/>read tools; write tool off by default"]
    Tools -->|"REST + OpenAPI"| Api["Inventory.Api"]
    User -->|"HTML"| Web["Inventory.Web<br/>MVC (last)"]
    Mcp --> Core
    Api --> Core
    Web --> Core
    Core["Inventory.Core<br/>entities, services, rules<br/>(orders, stock ledger, purchasing, reports)"] -->|"EF Core + converters + migrations"| DB[("MySQL `stock`")]
    PHP["CI4 app<br/>(during the move)"] -.->|"same tables;<br/>read-only for stock once the ledger lands"| DB
```

## Cloud deployment (Stages 13–16, free tiers)

```mermaid
graph TD
    Dev["Ron's MacBook<br/>git push"] --> GH["GitHub Actions<br/>build + test + docker build"]
    GH -->|push image| GHCR[("ghcr.io<br/>inventory-api image")]
    GH -->|"OIDC federated credential"| AZ["Azure App Service F1<br/>container from ghcr.io"]
    GH -->|"Workload Identity Federation"| GCR["Google Cloud Run<br/>image copied to Artifact Registry"]
    GH -->|"OIDC IAM role"| AWS["AWS Lambda + Function URL<br/>ASP.NET Core via Lambda hosting"]
    AZ -->|TLS| DB[("Azure MySQL Flexible B1ms<br/>demo data only")]
    GCR -->|"TLS over internet"| DB
    AWS -->|"TLS over internet"| DB
    AZ --> AI["Application Insights<br/>0.1 GB/day cap"]
    GCR --> GLog["Cloud Logging"]
    AWS --> CW["CloudWatch Logs<br/>1-day retention"]
```

## AI features (Stages 13–17)

```mermaid
graph LR
    Q["User or agent question"] --> API["Inventory.Api<br/>/api/products/search, /api/ask"]
    API --> Feat["Inventory.Core AI features<br/>search, RAG, restock agent"]
    Feat -->|IEmbeddingGenerator / IChatClient| MEAI{"Microsoft.Extensions.AI<br/>provider from config"}
    MEAI --> Ollama["Local: Ollama"]
    MEAI --> AOAI["Azure OpenAI (Foundry)"]
    MEAI --> Gem["Gemini API free tier"]
    MEAI --> Bed["Amazon Bedrock"]
    Feat --> VS{"Vector store"}
    VS --> Mem["In-memory / MySQL"]
    VS --> AIS["Azure AI Search Free"]
    Feat -->|"read-only tools"| Svc["Core services<br/>products, stock, sales"]
    Svc --> DB[("MySQL stock")]
    MCP["Inventory.Mcp"] -->|same tools| Svc
```
