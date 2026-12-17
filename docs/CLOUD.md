# Cloud: Azure, Google Cloud and AWS on free tiers

**Idea:** build one container image (Stage 13) and run the same API on all three big clouds, each on its free tier, each deployed by GitHub Actions with keyless (OIDC) sign-in. That gives you hands-on time with each cloud and lets you compare them.

> **Free-tier terms change.** Limits below were checked on 2026-12-16 from the providers' free-tier pages and recent summaries (links at the bottom). Before you click Create, look at the estimated cost on the review screen. If it isn't $0, stop and ask.

## One database for all three
Only Azure gives a free managed MySQL (12 months). Google Cloud SQL is never free (about $8/month minimum), and AWS RDS only runs on your sign-up credits. So:
- **The database lives on Azure**: Azure Database for MySQL Flexible Server, Burstable **B1ms**, public access with TLS and a firewall rule per caller.
- Google Cloud Run and AWS Lambda connect to it over the internet with TLS. Fine for a demo, with a real latency and egress tradeoff to understand.
- **Fallbacks** if needed: Azure SQL Database free offer (always free, but SQL Server, so a provider switch in EF Core), or a MySQL-compatible free service such as TiDB Cloud Starter or Aiven's free plan (check their terms).

## Where the API runs

| Cloud | Service | Free allowance | What can charge you |
|---|---|---|---|
| **Azure** | App Service **F1** (Linux, container or code) | 10 apps, 1 GB, 60 CPU-min/day, sleeps when idle. Always free | Scaling the plan to B1+ |
| **Azure** | MySQL Flexible **B1ms** | 750 h/month (exactly one server), 32 GB storage, 32 GB backup, 12 months | Any other size, extra storage/IOPS, HA, a second server |
| **Azure** | Application Insights (Log Analytics) | 5 GB/month | Ingest past 5 GB. Set a 0.1 GB daily cap |
| **Google Cloud** | **Cloud Run** (request-based billing) | 2M requests, 180,000 vCPU-s, 360,000 GiB-s per month. Always free | Min instances > 0, CPU always allocated, going past the grant |
| **Google Cloud** | Artifact Registry | 0.5 GB storage | More than ~2 image versions. Add a cleanup policy keeping 1 |
| **Google Cloud** | Secret Manager | 6 secret versions | More versions |
| **AWS** | **Lambda** running ASP.NET Core (`Amazon.Lambda.AspNetCoreServer.Hosting`) + a Function URL | 1M requests, 400,000 GB-s per month. Always free | Very little at demo traffic |
| **AWS** | CloudWatch Logs | Small free allowance | Verbose logging. Keep log level at Information, 1-day retention |
| **All** | GitHub Actions + ghcr.io | Free for public repos (2,000 min/month private) | Private-repo minutes |

AI services (Azure AI Search, Azure OpenAI, Gemini, Bedrock) and their costs are in [AI_CLOUD.md](AI_CLOUD.md).

**Never create for this project:** VMs/EC2/Compute Engine, NAT gateways (AWS about $32/month), static public IPv4 addresses (AWS and GCP about $3.60/month each), load balancers, Cloud SQL, RDS outside credits, App Runner, ECS/Fargate, EKS/GKE/AKS, Azure Container Registry, and the AI cost traps listed in [AI_CLOUD.md](AI_CLOUD.md).

## Accounts and cost guards (Stage 00: do these first, about 15 minutes each)

| Cloud | Account to pick | Cost guard to set before anything else |
|---|---|---|
| **AWS** | Choose the **Free plan** at sign-up (not Paid). It runs up to 6 months or until the $100–$200 credits are used, and **never charges your card**; the account just closes and keeps data 90 days | Billing → Budgets: a **$1 cost budget** with email alerts; turn on **Cost Anomaly Detection** (free) |
| **Google Cloud** | Free trial: **$300 for 90 days**; nothing is charged unless you click Upgrade. Cloud Run's free tier continues after upgrading | Billing → Budgets & alerts: **$1 budget** with 50/90/100% emails; one project, `inventorysystem` |
| **Azure** | Free account: **$200 for 30 days**, then upgrade to pay-as-you-go to keep the 12-month MySQL offer. **After upgrading there is no hard cap** | Cost Management → Budgets: **$5/month**, alerts at 50/90/100% actual and 100% forecast; one resource group, `rg-inventory` |

Then install the CLIs: `brew install azure-cli awscli` and `brew install --cask google-cloud-sdk`.

## The cloud stages
| Stage | What you do | Topics |
|---|---|---|
| 12 | GitHub Actions: build + test on every push | CI |
| 13 | Dockerfile (multi-stage, chiseled .NET image), Compose with MySQL, image pushed to ghcr.io | Containers, registries, image size |
| 14 | **Azure** (+ AI Search, see AI_CLOUD.md): MySQL B1ms + App Service F1 from the image, app settings for config, App Insights, deploy from Actions with an OIDC federated credential | PaaS, managed DB, config/secrets, observability, keyless CD |
| 15 | **Google Cloud** (+ Gemini RAG): Cloud Run from the same image (copied to Artifact Registry), secret in Secret Manager, deploy with Workload Identity Federation | Serverless containers, scale to zero, cold starts |
| 16 | **AWS** (+ Bedrock agent): the API as a Lambda with a Function URL, deploy with a GitHub OIDC IAM role | Functions-as-a-service, IAM roles, least privilege |

Each cloud stage ends with: the `/health` URL working, the Actions run green, and a look at that cloud's billing page showing $0.

## Clean-up
- **Azure:** stop the MySQL server when not in use (it auto-starts after 30 days); `az group delete -n rg-inventory` to remove everything. Export the DB before the 12-month offer ends.
- **Google Cloud:** `gcloud projects delete inventorysystem`.
- **AWS:** delete the Lambda, its Function URL, the IAM role and the log group. The free plan account closes on its own at 6 months.

## Sources
- Azure: [free services](https://azure.microsoft.com/en-us/pricing/free-services/), [summary](https://agentdeals.dev/azure-free-tier-2026)
- AWS: [free tier summary](https://agentdeals.dev/aws-free-tier-2026), [RDS free tier](https://aws.amazon.com/rds/free/)
- Google Cloud: [free tier summary](https://fastero.com/blog/google-cloud-free-tier)
