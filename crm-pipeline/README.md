# CRM Pipeline API

A tenant-scoped lead pipeline for a small business. Each account sees only its own leads, with a traceable state history, validated transitions and dashboard totals.

## Architecture

- Controllers handle requests, validation and tenant filters.
- `LeadPipeline` encapsulates transitions, transactional activity writes and a compare-and-set guard.
- Eloquent models and indexed migrations handle persistence.
- Sanctum authenticates requests; account scope is enforced in business queries.

| Current stage | Allowed next stages |
| --- | --- |
| new | qualified, lost |
| qualified | proposal, lost |
| proposal | won, lost |
| won/lost | terminal |

## Setup (Linux/macOS or Git Bash)

Requirements: PHP 8.2+ with SQLite/PDO, mbstring, openssl, curl, XML and Composer 2.

```bash
composer install
cp .env.example .env
mkdir -p database
touch database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve --port=8000
```

The local seeder prints a randomly generated demo password once. Never use demo seeding in production. Set these shell variables after replacing the password:

```bash
BASE=http://127.0.0.1:8000
curl -sS -X POST "$BASE/api/login" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"demo@example.test","password":"REPLACE_WITH_SEEDED_PASSWORD"}'
# Copy token from response into TOKEN variable. Do not commit it.
TOKEN=REPLACE_WITH_RETURNED_TOKEN
```

On Windows PowerShell, create the database with `New-Item database/database.sqlite -ItemType File`, use `Copy-Item .env.example .env`, and use `curl.exe` or any API client with the documented endpoints.

Run tests with `composer test` (PHPUnit uses an in-memory SQLite database). The test suite exercises behavior independently of the demo data.

All business endpoints require `Authorization: Bearer TOKEN`. Money uses integer minor units (cents); a single currency is assumed for this demo. Error responses use JSON: 401 unauthenticated, 404 inaccessible resource, 422 invalid input/business rule, 429 rate limit. `POST /api/logout` revokes a bearer token.

## API reference

| Method | Path | Purpose |
| --- | --- | --- |
| POST | /api/login | Issue bearer token |
| GET | /api/me | Current account |
| POST | /api/logout | Revoke token |
| POST | /api/leads | Create a new lead and first activity |
| GET | /api/leads?stage=qualified&q=retail&per_page=20 | Filtered, paginated list |
| GET | /api/leads/{id} | Lead with history |
| POST | /api/leads/{id}/transition | Validate transition, append activity |
| GET | /api/leads/summary | Count and estimated value grouped by stage |

### Create and advance a lead

```bash
curl -sS -X POST "$BASE/api/leads" \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"company":"Example Retail","contact_name":"Demo Contact","contact_email":"buyer@example.test","estimated_value_cents":45000}'
# Use the returned id (1 in an empty database).
curl -sS -X POST "$BASE/api/leads/1/transition" \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"stage":"qualified","reason":"Requirements confirmed"}'
curl -sS "$BASE/api/leads/summary" -H "Authorization: Bearer $TOKEN"
```

### Test coverage

Tests assert authentication, valid and invalid transitions, audit entries, search/filter behavior and isolation between accounts.

### Deliberate boundaries

No external CRM integrations, payment processing, public signup or deployment. Tenant model is one owner per account; role-based shared workspaces and optimistic revision IDs are possible extensions.
