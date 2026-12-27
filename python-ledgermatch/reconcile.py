"""Bounded, deterministic reconciliation of two CSVs; no external calls or storage."""
from __future__ import annotations

import csv
import io
import re
from decimal import Decimal

MAX_ROWS = 2000
MAX_CHARS = 300_000
ID_PATTERN = re.compile(r"^[A-Za-z0-9][A-Za-z0-9_.-]{0,79}$")
MONEY_PATTERN = re.compile(r"^(0|[1-9][0-9]{0,9})(\.[0-9]{1,2})?$")


class InputError(ValueError):
    pass


def parse_csv(text: str, fields: tuple[str, ...], name: str) -> list[dict[str, str]]:
    if len(text) > MAX_CHARS:
        raise InputError(f"{name}: file exceeds {MAX_CHARS:,} characters")
    try:
        reader = csv.DictReader(io.StringIO(text.lstrip("\ufeff"), newline=""), strict=True)
        if tuple(reader.fieldnames or ()) != fields:
            raise InputError(f"{name}: required header: {', '.join(fields)}")
        rows = []
        for row in reader:
            if len(rows) >= MAX_ROWS:
                raise InputError(f"{name}: maximum {MAX_ROWS:,} records")
            if None in row or any(v is None for v in row.values()):
                raise InputError(f"{name}: malformed columns at line {reader.line_num}")
            rows.append({k: v.strip() for k, v in row.items()})
        return rows
    except csv.Error as exc:
        raise InputError(f"{name}: malformed CSV") from exc


def valid_id(value: str, name: str) -> str:
    if not ID_PATTERN.fullmatch(value):
        raise InputError(f"{name}: invalid identifier")
    return value


def cents(value: str, name: str) -> int:
    if not MONEY_PATTERN.fullmatch(value):
        raise InputError(f"{name}: amount must be non-negative with up to two decimal places")
    return int(Decimal(value) * 100)


def money(value: int) -> str:
    return f"{Decimal(value) / 100:.2f}"


def reconcile(invoices_csv: str, payments_csv: str) -> dict:
    invoices = {}
    for line, row in enumerate(parse_csv(invoices_csv, ("invoice_id", "amount"), "Invoices"), 2):
        ident = valid_id(row["invoice_id"], f"Invoices row {line}")
        if ident in invoices:
            raise InputError(f"Invoices: duplicate invoice ID {ident}")
        invoices[ident] = cents(row["amount"], f"Invoices row {line}")

    totals = dict.fromkeys(invoices, 0)
    payment_ids = set()
    unmatched = []
    total_received = 0
    for line, row in enumerate(parse_csv(payments_csv, ("payment_id", "invoice_id", "amount"), "Payments"), 2):
        pid = valid_id(row["payment_id"], f"Payments row {line}")
        ident = valid_id(row["invoice_id"], f"Payments row {line} invoice ID")
        amount = cents(row["amount"], f"Payments row {line}")
        if pid in payment_ids:
            raise InputError(f"Payments: duplicate payment ID {pid}")
        payment_ids.add(pid)
        total_received += amount
        if ident not in invoices:
            unmatched.append({"payment_id": pid, "invoice_id": ident, "amount": money(amount)})
        else:
            totals[ident] += amount

    results = []
    for ident, expected in invoices.items():
        received = totals[ident]
        delta = expected - received
        status = "Paid" if delta == 0 else "Overpaid" if delta < 0 else "Unpaid" if received == 0 else "Partial"
        results.append({"invoice_id": ident, "expected": money(expected), "received": money(received),
                        "outstanding": money(max(delta, 0)), "overpayment": money(max(-delta, 0)), "status": status})
    matched = sum(totals.values())
    return {
        "summary": {
            "invoices": len(invoices), "payments": len(payment_ids),
            "expected": money(sum(invoices.values())), "received": money(total_received),
            "matched_received": money(matched), "unmatched_received": money(total_received - matched),
            "outstanding": money(sum(max(invoices[k] - totals[k], 0) for k in invoices)),
            "overpayments": money(sum(max(totals[k] - invoices[k], 0) for k in invoices)),
            "exceptions": sum(r["status"] != "Paid" for r in results) + len(unmatched),
        },
        "invoices": results, "unmatched_payments": unmatched,
    }
