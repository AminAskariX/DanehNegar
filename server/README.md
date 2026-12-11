# Server foundation

PHP 8.4+ (64-bit), PDO SQLite for the reference persistence adapter.

- InventoryMath: exact integer half-up allocation and unit conversion.
- WorkspaceAccess: deny-by-default organization, branch and role policy.
- SqliteInventory: transactional receive, roast, blend, brew and waste, scoped lot lookup and immutable-by-service movement journal. Idempotency keys are scoped to workspace, actor and normalized request; conflicting retries fail.
- database/sqlite.sql: composite workspace keys and integrity constraints.

Run from repository root:

```sh
php server/tests/run.php
php server/tests/sqlite.php
php server/tests/concurrent.php
```

The SQLite adapter is an internal reference implementation, **not an HTTP API or a production installation**. It accepts a user identity supplied by a trusted authenticated application layer; authentication and user provisioning are not implemented. Detailed brew records, waste reason persistence, authorization middleware, MySQL/Laravel migrations, server-side audit hardening, backups, real concurrent-client tests and browser integration remain outstanding. SQLite serializes writes using BEGIN IMMEDIATE; busy errors need explicit retry UX in a future API.
 
The two-process concurrency test covers competing withdrawals and duplicate requests. A separate [Laravel foundation](laravel/README.md) is under development; load testing and MySQL concurrency are still outstanding.
