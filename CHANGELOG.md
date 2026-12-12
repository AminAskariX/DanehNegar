# Changelog

## Unreleased — server foundation
- Atomic multi-product cafe orders with grouped stock consumption, exact line cost allocation, canonical replay and Persian cart UI.
- Cafe Manager: fixed scoped beverage menu, atomic coffee consumption and single-item sales receipts, exact integer cost and estimated non-coffee expenses, Passport sale distinction.
- Coffee Passport: bounded, scoped inventory-derived ancestry, actual parent consumption edges, declared receipt provenance, original/current stock value and direct roast/sensory status.
- Water Lab: scoped immutable concentration profiles, calcium/magnesium hardness, measured or bicarbonate-estimated alkalinity and volume-weighted source blending.
- Explicit accessible names for sensory intensity controls.
- Sensory Lab: scoped immutable roast-batch assessments, internal six-axis intensity protocol, optional liking, descriptors, radar comparison, and browser coverage.
- Same-branch brew recipe library derived from immutable measured sessions, title search, pagination and replay-safe creation.
- Recipe target loading keeps reference TDS separate from new measurements; no stock movement.
- Persist measured brew sessions against existing stock consumption, exact localized units and historical coffee cost; replay-safe with no duplicate stock movement.
- Persian journal, scoped authorization, browser persistence and validation tests.
- Reference roast BT overlay, observed turning point, elapsed-time cursor and comparison coverage/RMSE.
- Initial Persian Brew Studio with water/beverage ratios, TDS, estimated extraction yield and browser tests.
- Persist immutable roast profiles attached to real roast batches, using historical input/output weights and scoped role checks.
- Vue batch selector, paginated list, profile save/reload and API/browser coverage.
- First Vue 3 / Inertia 3 / TypeScript roast analysis page with CSV validation, BT/ET/RoR charts, weight loss and development ratio.
- Browser tests for the new studio and refined selectors/navigation synchronization.
- Organization naming, branch creation, owner-only staff role and branch management, immediate deactivation and workspace audit history.
- Persian management page, named workspace labels, trusted local staff provisioning and scoped committed-operation lookup.
- Independent named authentication rate limits and credential throttling checks.
- Connected Persian Blade workspace, branch selection, precise decimal input, stock forms and same-ID retry.
- Mocked and real-browser workspace integration checks added to CI.
- Laravel session authentication, interactive owner/workspace provisioning and initial authenticated inventory HTTP API.
- HTTP integration checks for CSRF, isolation, replay and logout.
- Concurrent competing writes and idempotent retry tests across independent PHP processes.
- Consistent SQLite read snapshot for workspace authorization and inventory queries.
- Isolated Laravel 13 bootstrap, Persian welcome route, health check, SQLite migration and CI smoke workflow.
- Bilingual project landing page, repository-local SVG identity, technical walkthrough and clear development status.
- SQLite reference persistence, composite organization/branch keys, scoped membership, atomic movements, exact cost transfer and idempotent operation replay.
- Seven integration test scenarios added to CI.

## 0.1.1 — development prototype
- Blend production, batch lineage, stock ledger, waste, Persian/Arabic integer entry.
- Backup migration, integer cost allocation, overflow and insufficient-stock checks.
- Persian RTL shell, light/dark mode, local persistence, PWA shell, browser smoke scenario.

## 0.1.0
- Green/roasted stock, roast batches, brews and internal quality scores.
