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

## Organization management
Only an active organization-wide owner may access these endpoints. All mutations require a valid session and CSRF token.

| Method | Path | Payload |
| --- | --- | --- |
| GET | /api/v1/organizations/{organization}/management | — |
| POST | /api/v1/organizations/{organization}/name | name |
| POST | /api/v1/organizations/{organization}/branches | name |
| POST | /api/v1/organizations/{organization}/members/{member} | branch_id, role, active (boolean) |

An owner membership cannot be changed here. Staff must already belong to the organization; new staff accounts are provisioned by a trusted local console operator. All changes are recorded with actor and UTC timestamp. A disabled membership loses access immediately on the next authorized operation.

## Operation status
GET /api/v1/workspaces/{organization}/{branch}/operations/{operation} returns a committed operation's id, action, UTC timestamp and stored result, restricted to its original actor with current read access. 404 means no matching committed record was visible in the read snapshot; it does not prove that an in-flight write failed. Use the same operation ID and identical payload for a retry, never generate a new ID merely because the response was lost. Browser restart recovery is not yet implemented.

## Brew sessions
The session attaches to an existing committed brew operation. No new inventory movement is created. All endpoints are scoped to active membership and branch; a barista may attach measurements only to their own operation, while an authorized owner/manager can attach measurements to other operations in that branch.

| Method | Path |
| --- | --- |
| GET | /api/v1/workspaces/{organization}/{branch}/brew-sessions?page=1 |
| GET | /api/v1/workspaces/{organization}/{branch}/brew-sessions/{operation} |
| POST | /api/v1/workspaces/{organization}/{branch}/brew-sessions/{operation} |

POST accepts exactly method (espresso/filter/immersion), water_mg (nullable), beverage_mg, tds_bp (nullable, hundredths of percent), seconds (nullable), temperature_centi (nullable), notes. All numeric storage units are integers. No client-supplied dose or cost is accepted. Returns historical operation and session with calculated metrics; null session indicates not yet measured. CSRF required. Identical replay returns saved result; changed content returns 409. 404 for non-brew operations, 403 for denied scope, 422 for invalid measurements. Coffee cost is the recorded stock-consumption cost, not a fully burdened per-cup cost.

## Brew recipes
GET /api/v1/workspaces/{organization}/{branch}/brew-recipes?page=1&q=... lists 50 title-matching recipes per page. POST /api/v1/workspaces/{organization}/{branch}/brew-recipes/{operation} accepts only title and instructions, requires CSRF and a previously saved session. One immutable recipe per session; identical replay succeeds, altered content returns 409. Same-branch active read access is required; owner/manager or the barista who saved the source session may create. Targets are derived from immutable measurements and stock consumption; reference_tds_bp is provenance, not a new reading. Neither creating nor loading a recipe creates stock movements.

## Sensory assessments
GET /api/v1/workspaces/{organization}/{branch}/sensory-assessments?page=1&batch_id=... lists scoped records. POST /api/v1/workspaces/{organization}/{branch}/sensory-assessments/{batch} accepts assessment_id and assessment with exactly protocol (dn-intensity-v1), sample_code, intensity (aroma, acidity, sweetness, bitterness, body, aftertaste; each integer 0–5), liking (nullable integer 0–5), descriptors (up to 12 strings), notes. Authenticated active quality permission and CSRF required. Read-only members may list but not create. A real roast operation is required. Identical replay by the same actor succeeds; different content/actor/batch with the same ID conflicts. No inventory movement or official quality score is generated.

## Water profiles
GET/POST /api/v1/workspaces/{organization}/{branch}/water-profiles. GET paginates 50 profiles; POST takes profile_id and profile (name, notes, concentrations: calcium, magnesium, bicarbonate, sodium, chloride, sulfate, alkalinity). Concentrations are integer hundredths of mg/L, except alkalinity expressed as CaCO3; null means unknown. Active quality permission and CSRF required to create. Same actor and identical normalized payload replay succeeds; different content conflicts. Server computes hardness and estimated alkalinity, not water safety or pH. Mixing is a client-side prediction only.

## Coffee passports
GET /api/v1/workspaces/{organization}/{branch}/passports?page=1&q=... lists 50 title-matching lots. GET /{lot} returns a scoped ancestor DAG (nodes and actual consumption edges), original and current quantity/value, recent outgoing movements (50), has_roast_profile and recent direct sensory records (5). Explicit failure on broken/cyclic lineage or more than 150 nodes/500 edges. POST /{lot}/origin accepts exactly country, region, producer, variety, process, supplier, supplier_lot, notes, each nullable string; at least one declaration. Active receive permission and CSRF required; only receive lots allowed. Same actor and identical normalized payload replay succeeds; different declaration conflicts. Origin is declared, not independently verified. All endpoints are internal authenticated branch-scoped; no public export or QR.

## Cafe Manager
GET /api/v1/workspaces/{organization}/{branch}/cafe?page=1 returns scoped menu and 50 recent sales. POST /cafe/menu accepts exactly menu_id, name, lot_id (roasted in same branch), dose_mg (1–1000000), price_rial, extra_rial; active receive permission required. POST /cafe/sales accepts exactly sale_id, menu_id, cups (1–1000); active brew permission required. Both require CSRF. Sale price and dose come from immutable menu, cost from actual stock allocation, other costs estimated. Atomic receipt/operation/movement; identical replay by same actor returns original receipt, altered actor/menu/cups conflicts. 409 for insufficient stock, 422 invalid/overflow. Sale operations use brew in the ledger but are excluded from measured Brew Sessions and marked cafe_sale in Passport. No payment, tax or refund functionality.

## Multi-item cafe orders
POST /api/v1/workspaces/{organization}/{branch}/cafe/orders accepts exactly order_id and items (list of 1–30 objects, exactly menu_id and cups; unique menus, total cups 1–1000). Authenticated brew permission and CSRF required. Server canonicalizes item order, derives price and dose from immutable menu, aggregates demand per lot, performs one stock movement per lot, and allocates its rounded cost cumulatively across sorted receipt lines. Receipt totals conserve all line costs. All movements, operation and receipt commit or roll back together. Identical replay by the same actor returns the original receipt even if row order changes; changed payload or actor conflicts. GET /cafe adds recent_orders and orders_has_more, leaving legacy recent_sales unchanged. Orders appear as cafe_sale in Passport and are excluded from measured Brew Sessions.

## Ingredients
GET /cafe/ingredients under a workspace lists ingredient balances and recent purchases/consumptions. POST /cafe/ingredients takes ingredient_id,name,unit (g/ml/piece); POST /cafe/ingredients/receipts takes receipt_id,ingredient_id,quantity,value_rial. Quantities are integer thousandths for g/ml, whole counts for piece; rial integer. Menu creation optionally accepts ingredients (up to 20 unique ingredient_id/quantity pairs). Receive permission and CSRF required for all writes except orders (brew permission). Orders aggregate ingredient demand, allocate pooled weighted-average costs and store ingredient movements atomically with coffee and receipt. Legacy single-item sale rejects ingredient menus. All data scoped to branch.

## Menu revisions and cafe reports
POST /cafe/menu optionally takes previous_menu_id to atomically create a new immutable version and retire the previous one. POST /cafe/menu/archive takes menu_id. GET /cafe?archived=1 includes retired versions. New sales of retired versions fail with 409; identical receipt replay remains valid. GET /cafe/report?from=YYYY-MM-DD&to=YYYY-MM-DD aggregates both receipt types for inclusive Tehran-local dates, maximum 366 days and 50000 receipts, manager/owner receive permission required. Totals and top 20 menu versions use historical receipt data.

## Ingredient waste and stock valuation
POST /cafe/ingredients/waste accepts exactly waste_id,ingredient_id,quantity,reason (expired,spill,damage,preparation,other),notes (required nonempty for other). Active waste permission and CSRF required. Allocates current pooled carrying cost and atomically updates balance and immutable waste journal. Same actor and identical normalized payload replay succeeds; different request or insufficient stock returns 409. GET /cafe/ingredients adds recent_waste (50). GET /cafe/inventory-valuation requires receive permission and returns current coffee/material carrying value in one scoped snapshot, quantities separated by unit. GET /cafe/report adds separate waste totals and counts; sales totals remain unchanged.
