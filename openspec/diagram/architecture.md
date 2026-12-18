## Current architecture (CodeIgniter 4.7, v2.0)

```mermaid
graph TD
    Browser["Browser<br/>AdminLTE 2 + jQuery + DataTables + Chart.js"] -->|"page GET / form POST<br/>AJAX fetch*Data, create, update, remove"| Public["public/index.php<br/>(the only web root)"]
    Public --> Routes["app/Config/Routes.php<br/>explicit routes only;<br/>each route names its filters"]
    Routes --> Filters{"Filters<br/>csrf → auth → permission:key[,key]"}
    Filters -->|"not signed in"| Login["redirect /auth/login"]
    Filters -->|"no permission"| Dash["redirect /dashboard<br/>(JSON 403 for AJAX)"]
    Filters -->|ok| Base["BaseController<br/>loads the user's permission keys every request;<br/>render(), can(), canGrant()"]
    Base --> Ctrl["App\\Controllers\\*<br/>return responses (HTML, JSON, CSV)"]
    Ctrl --> Models["App\\Models\\Model_*<br/>query builder, transactions"]
    Models --> DB[("MySQL / MariaDB `stock`<br/>schema unchanged since v1")]
    Ctrl -->|"render(): adds user_permission, company_data"| Views["app/Views/*<br/>layouts/main + sections"]
    Ctrl -->|"image upload: checked, random name"| Files["assets/images/product_image/<br/>(served through public/assets)"]
    Ctrl -.->|"after every response"| Headers["secureheaders filter<br/>nosniff, frame options"]
```

The CodeIgniter 3 version (root `index.php`, `application/`, auto routing, checks in controller constructors) was retired in v2.0; it is in the `v1` tag.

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
    Dev["Developer laptop<br/>git push"] --> GH["GitHub Actions<br/>build + test + docker build"]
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
