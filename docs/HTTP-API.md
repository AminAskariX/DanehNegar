# HTTP API v1 — development contract

The Laravel application serves same-origin JSON endpoints under web session middleware. Requests must carry an authenticated session cookie and, for mutations, X-CSRF-TOKEN. GET /session returns the current token and authentication state; POST /login with email/password rotates the session and returns a fresh token for JSON clients. POST /logout invalidates the session. Supply Accept: application/json. There is no bearer-token or external CORS API at this stage.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | /session | CSRF token and session state |
| POST | /login | Email/password authentication |
| POST | /logout | Session invalidation |
| GET | /api/v1/workspaces | Active accessible organization/branch pairs |
| GET | /api/v1/workspaces/{organization}/{branch}/lots | Scoped inventory |
| POST | /api/v1/workspaces/{organization}/{branch}/operations | Transactional inventory operation |

Example POST body (integer milligrams and rials):
```json
{
  "operation_id": "receipt-001",
  "action": "receive",
  "payload": {
    "name": "اتیوپی",
    "kind": "green",
    "quantity_mg": 60000000,
    "value_rial": 300000000
  }
}
```

| Action | Payload |
| --- | --- |
| receive | name, kind (green or roasted), quantity_mg, value_rial |
| roast | name, lot, input_mg, output_mg, extra_rial |
| blend | name, components (2–30 objects containing lot and quantity_mg), extra_rial |
| brew | lot, quantity_mg |
| waste | lot, quantity_mg |

Detailed brew measurements and waste reasons are not persisted by this reference adapter yet. Unknown fields are rejected, including a client-supplied user or role. The operation id is scoped to the organization and branch and bound to the authenticated actor and normalized request; reuse it for an identical retry. Never reuse an id for a different operation. A successful response returns result with lot, quantity_mg and value_rial. A successful replay returns the same result and no additional movement.

Status codes: 401 unauthenticated, 403 forbidden, 404 lot not found in authorized workspace, 409 stock or id conflict, 415 non-JSON mutation, 419 invalid CSRF, 422 invalid payload, 429 rate limited, 503 temporary SQLite lock. No raw database exception is returned. Login is rate limited; HTTPS and hardened production deployment remain prerequisites.

The current implementation is a development interface, not a finalized public API. The browser-only prototype is independent; do not assume that its local data is synced to the server.
