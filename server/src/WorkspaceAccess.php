<?php
declare(strict_types=1);
namespace DanehNegar\Domain;

/** Pure policy; membership must be loaded server-side from an authenticated user. */
final class WorkspaceAccess
{
    private const PERMISSIONS = [
        'owner' => ['read','receive','roast','blend','brew','waste','quality','manage'],
        'manager' => ['read','receive','roast','blend','brew','waste','quality'],
        'roaster' => ['read','roast','blend','quality'],
        'barista' => ['read','brew','waste','quality'],
        'viewer' => ['read'],
    ];

    public static function allows(array $membership, string $organization, string $branch, string $action): bool
    {
        if ($organization === '' || $branch === '' || ($membership['active'] ?? null) !== true ||
            ($membership['organization'] ?? null) !== $organization) {
            return false;
        }
        $role = $membership['role'] ?? null;
        if (!is_string($role) || !in_array($action, self::PERMISSIONS[$role] ?? [], true)) {
            return false;
        }
        // A null branch scope is explicit organization-wide access, owner only.
        if (!array_key_exists('branch', $membership)) {
            return false;
        }
        return $membership['branch'] === $branch || ($role === 'owner' && $membership['branch'] === null);
    }
}
