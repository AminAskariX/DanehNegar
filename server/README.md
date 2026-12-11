# Server domain — development foundation

64-bit PHP 8.4+; no Composer dependencies for these pure domain components.

- InventoryMath: exact integer half-up allocation, overflow guards, conversion of prototype grams/toman to milligrams/rials.
- WorkspaceAccess: deny-by-default role and organization/branch policy. Membership must be fetched from the authenticated user's server-side records; the caller must never trust user-supplied membership or role.
- Run: `php server/tests/run.php`.

Not an API, not a complete authorization implementation, and not a production deployment. Laravel bootstrapping, database storage, authentication and transactional operations remain outstanding. See the architecture document.
