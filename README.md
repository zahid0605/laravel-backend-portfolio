# Laravel Backend Portfolio

Two standalone REST API demonstration applications prepared in December 2026, with AI-assisted implementation. They are portfolio exercises using fictional local data, not representations of previous client engagements or production deployments.

| Project | Focus | What to review |
| --- | --- | --- |
| [CRM Pipeline](crm-pipeline/) | CRM, lead lifecycle and authorization | [Domain service](crm-pipeline/app/Services/LeadPipeline.php), [feature tests](crm-pipeline/tests/Feature/LeadPipelineTest.php) |
| [Inventory Orders](inventory-orders/) | Inventory, order fulfillment and retry safety | [Order service](inventory-orders/app/Services/OrderService.php), [stock service](inventory-orders/app/Services/InventoryService.php), [feature tests](inventory-orders/tests/Feature/OrdersTest.php) |

Both use Laravel 12, PHP 8.2+, Eloquent, Sanctum bearer tokens, request validation, database migrations and PHPUnit. SQLite is the default; MySQL configuration is also provided.

## Run either application

Open the project's README for exact installation steps, API examples and implementation notes. Each project has its own Composer manifest, database and routes, so install and run them independently.

## Technical review

- Authentication: per-device API tokens with expiry and revocation.
- Authorization: every business query is scoped to the authenticated account.
- Business rules: explicit lifecycle transitions and atomic database writes.
- Robustness: bounded integer amounts, validation and conflict responses.
- Verification: PHPUnit feature tests and a GitHub Actions matrix for PHP 8.2/8.3.

The CI workflow installs dependencies from Composer and executes the tests. This source is a reviewable demonstration, not a production-ready service; production rollout would require an independently reviewed security configuration, distributed rate limiting, provisioning, observability, backups and concurrency tests against the chosen database.

## Additional cross-language demo

[LedgerMatch (Python / FastAPI)](python-ledgermatch/) — stateless invoice and payment CSV reconciliation, validation, exception reporting and a responsive web interface. New AI-assisted portfolio demonstration with 13 automated tests, using fictional records. This separate folder does not change the Laravel applications.

## SupportFlow (TypeScript / Node.js)

[SupportFlow](supportflow/) is a newly built support-ticket routing demo with a deterministic browser engine, optional local Ollama model integration, bounded HTTP JSON API and 13 automated tests. Model integration is tested with simulated responses; live inference requires local Ollama. [Static demo sources](docs/) include a Python WebAssembly version of LedgerMatch and TypeScript browser demo. GitHub Pages can publish the `main` branch's `/docs` directory. [Render blueprint](render.yaml) provides a free FastAPI web-service configuration; it does not itself provision a service.

## Live portfolio demonstrations

- [Engineering portfolio](https://zahid0605.github.io/laravel-backend-portfolio/)
- [LedgerMatch Python browser demo](https://zahid0605.github.io/laravel-backend-portfolio/ledgermatch/) — executes the same Python reconciliation engine using WebAssembly. First run downloads the pinned Pyodide runtime; no CSV data is sent to an API.
- [SupportFlow TypeScript browser demo](https://zahid0605.github.io/laravel-backend-portfolio/supportflow/) — deterministic classification; local Ollama adapter is separate and not invoked by the static demo.

Both live browser demonstrations have been exercised with fictional sample data. The Laravel projects and local Node API are separately runnable source examples, not hosted APIs on Pages.

### Live LedgerMatch FastAPI service

- [Live web application](https://zahid-ledgermatch-demo.onrender.com/)
- [Interactive REST API documentation](https://zahid-ledgermatch-demo.onrender.com/docs)
- [Health endpoint](https://zahid-ledgermatch-demo.onrender.com/health)

The FastAPI app is hosted on Render's Free compute plan. First request after inactivity can take longer; use only fictional or redacted data. The application performs stateless server-side reconciliation; no application database is required.
