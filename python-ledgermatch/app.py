from pathlib import Path
from fastapi import FastAPI, HTTPException, Request
from fastapi.responses import HTMLResponse, JSONResponse
from pydantic import BaseModel, Field
from reconcile import reconcile, InputError, MAX_CHARS

app = FastAPI(title="LedgerMatch", version="1.0.0", description="Stateless demo for invoice/payment reconciliation.")

class ReconciliationRequest(BaseModel):
    invoices_csv: str = Field(max_length=MAX_CHARS)
    payments_csv: str = Field(max_length=MAX_CHARS)

@app.middleware("http")
async def request_limit(request: Request, call_next):
    if request.url.path == "/api/reconcile":
        length = request.headers.get("content-length")
        if length is not None:
            try:
                if int(length) > 1_800_000:
                    return JSONResponse({"detail": "Request is too large."}, status_code=413)
            except ValueError:
                return JSONResponse({"detail": "Invalid Content-Length."}, status_code=400)
    response = await call_next(request)
    response.headers["X-Content-Type-Options"] = "nosniff"
    response.headers["Referrer-Policy"] = "no-referrer"
    response.headers["Cache-Control"] = "no-store"
    return response

@app.get("/", response_class=HTMLResponse)
def index():
    return Path(__file__).with_name("index.html").read_text(encoding="utf-8")

@app.get("/health")
def health():
    return {"status": "ok"}

@app.post("/api/reconcile")
def calculate(payload: ReconciliationRequest):
    try:
        return reconcile(payload.invoices_csv, payload.payments_csv)
    except InputError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc
