# LedgerMatch — Python invoice reconciliation demo

A new AI-assisted portfolio project, prepared December 2026. It demonstrates Python backend development and CSV business-data automation, using fictional data rather than client records.

## Features
- Two CSV inputs; strict column, amount, ID, row-count and duplicate validation.
- Aggregate multiple payments per invoice; clear paid/partial/unpaid/overpaid states.
- Unmatched payments, total outstanding, CSV export. Integer cents prevent rounding errors.
- Responsive browser interface, FastAPI OpenAPI docs at `/docs`, health endpoint at `/health`.
- Stateless processing: no database, no API credentials, no data retained by application.

## Quick start

    python -m venv .venv
    # activate the environment, then:
    pip install -r requirements.txt
    python -m unittest -v
    uvicorn app:app --host 127.0.0.1 --port 8000

Open http://127.0.0.1:8000. The fictional sample loads automatically.

## CSV input

Invoices: `invoice_id,amount`
Payments: `payment_id,invoice_id,amount`
Amounts must be nonnegative with up to two decimals, in one consistent currency.

## Free Render deployment

Create a Web Service from the public source repository:
- Root directory: the folder containing app.py and requirements.txt
- Build: `pip install -r requirements.txt`
- Start: `uvicorn app:app --host 0.0.0.0 --port $PORT`
- Instance: Free; health check path `/health`.

The demo uses only ephemeral processing. Free instances may sleep; the first request may take longer. No credential or billing configuration is stored here.

## Scope

This is a reviewable sample, not a production financial or accounting system. Production use requires authentication, access controls, rate limiting and full infrastructure request limits, audit logging with privacy safeguards, accounting review, and deployment hardening. Use fictional or redacted data only.
