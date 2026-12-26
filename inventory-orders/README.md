# Inventory & Orders API

A small inventory service that demonstrates safe stock adjustments, order fulfillment, a movement ledger and retry-safe write operations. All business resources belong to the authenticated account.

## Architecture and invariants

- A product has a unique SKU per owner and an integer unit price.
- Stock changes and their ledger entries share one transaction.
- An order stores the price snapshot of every item; insufficient stock rolls back the entire order.
- An idempotency key identifies an order creation request. Repeating the same normalized payload returns the original order without deducting stock twice; a different payload with the same key returns 409.
- Cancellation restores stock once and records compensating movements.
- MySQL row-level locks use a consistent owner-first lock order; conditional stock writes also prevent underflow. SQLite is intended for local demonstrations. Concurrency under load and database-specific lock behavior require separate integration testing.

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
| POST | /api/products | Create SKU with opening stock |
| GET | /api/products?low_stock=5 | Paginated products or low-stock list |
| POST | /api/products/{id}/adjust | Restock, damage or correction |
| GET | /api/products/{id}/movements | Stock movement history |
| POST | /api/orders | Create order with Idempotency-Key header |
| GET | /api/orders | List orders |
| GET | /api/orders/{id} | Order and price snapshots |
| POST | /api/orders/{id}/cancel | Cancel and restore stock |

### Create stock and a retry-safe order

```bash
curl -sS -X POST "$BASE/api/products" \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"sku":"DEMO-001","name":"Demo Item","price_cents":1250,"stock":10}'
# Use the returned product id (1 in an empty database).
curl -sS -X POST "$BASE/api/orders" \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -H 'Idempotency-Key: sample-order-001' \
  -d '{"items":[{"product_id":1,"quantity":3}]}'
# Repeat the same request to get 200 instead of 201 with no extra stock deduction.
curl -sS -X POST "$BASE/api/orders/1/cancel" -H "Authorization: Bearer $TOKEN"
curl -sS "$BASE/api/products/1/movements" -H "Authorization: Bearer $TOKEN"
```

### Test coverage

Tests exercise authorization, duplicate requests, rollback of multi-item orders, conflicting idempotency keys, repeat cancellation and adjustment validation.

### Deliberate boundaries

No live checkout, payment provider, customer PII, shipping integration or production deployment. Business extensions could include warehouse locations, purchase orders and payment reconciliation.
