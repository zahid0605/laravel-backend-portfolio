# SupportFlow — TypeScript support-ticket triage

A new AI-assisted portfolio demo. Fictional tickets only, never a past client engagement.

- Browser demo: deterministic TypeScript classification, prioritization, summaries and human review.
- Node.js HTTP API: `POST /api/triage` with `{"ticket":"..."}`, `GET /health`, bounded JSON input, one active request, no persistence.
- Optional real local-model adapter using Ollama's structured JSON output; strict response validation; deadline and deterministic fallback. High-priority rule flags cannot be lowered by the model. No automatic email, payment, or account actions.

## Run locally

Node.js 24+ (no runtime npm dependencies):

    npm run build
    npm test
    npm start

Open http://127.0.0.1:8080. Defaults to rules-only mode. For optional real model mode, start Ollama locally, pull a compatible small model, then set the OLLAMA_MODEL environment variable:

    ollama pull qwen2.5:3b
    OLLAMA_MODEL=qwen2.5:3b npm start

The adapter connects exclusively to localhost:11434; never public model endpoints. The test suite uses a simulated model callback; actual model inference requires local Ollama and was not exercised here. Public static demo uses the same rule engine, not an LLM. Do not expose the development server publicly without access control, broader rate limiting, full security review and privacy safeguards.

Ollama API: https://docs.ollama.com/capabilities/structured-outputs
