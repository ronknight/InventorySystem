# ADR: Deploy one container image to Azure, Google Cloud and AWS on free tiers, with a single MySQL on Azure

## Date (ISO)
2026-12-16

**Context**: The owner wants hands-on cloud experience across Azure, Google Cloud and AWS, in steps they can do alone, staying on free tiers. Checked 2026-12-16: Azure has an always-free App Service F1 and a 12-month free MySQL Flexible B1ms; Google Cloud Run and AWS Lambda have always-free request and compute grants; Google Cloud SQL is never free and AWS RDS only runs on sign-up credits. AWS's Free plan never charges the card; Google's trial charges nothing until upgrade; Azure pay-as-you-go (needed after 30 days to keep the MySQL offer) has no hard cap.

## Decision
1. **One image, three clouds.** The API is packaged once (Stage 13) and runs on **Azure App Service F1** (Stage 14), **Google Cloud Run** (Stage 15) and **AWS Lambda** with a Function URL (Stage 16, using `Amazon.Lambda.AspNetCoreServer.Hosting` so the same ASP.NET Core app runs there).
2. **One database: Azure MySQL Flexible B1ms**, TLS required, firewall rules per caller. Fallback: Azure SQL free offer or a free MySQL-compatible service.
3. **Keyless deploys everywhere.** GitHub Actions signs in with OIDC (Azure federated credential, Google Workload Identity Federation, AWS IAM role). No cloud passwords or keys are stored in GitHub.
4. **Cost guards first** (`docs/CLOUD.md`, Stage 00): AWS Free plan + $1 budget, Google $1 budget, Azure $5 budget with forecast alerts, one project/resource group per cloud, and a "never create" list.
5. **Config through environment variables** only (`ConnectionStrings__Default`, etc.), so the same image needs no changes per cloud.

## Consequences

**Positive**:
- Concrete experience on all three clouds for $0, comparable side by side.
- Teaches portable app design (12-factor config, containers, OIDC).

**Tradeoffs**:
- Cross-cloud DB calls add latency and a little egress; acceptable for a demo.
- Lambda runs the API differently (no long-lived process), so cold starts are visible.

**Risks**:
- Charges after Azure's upgrade to pay-as-you-go → *Mitigation*: budgets with forecast alerts, weekly billing check in each cloud stage.
- Exposing MySQL publicly → *Mitigation*: TLS only, strong password, firewall rules limited to known ranges, demo data only (never real data).
- Free-tier terms change → *Mitigation*: check the estimated cost on every create screen.

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/multi-cloud-free-tier-deployment
