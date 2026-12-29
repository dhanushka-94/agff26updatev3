<?php

namespace App\Support;

class Access
{
    public static function roles(): array
    {
        return [
            'admin' => ['label' => 'Administrator', 'rank' => 100],
            'manager' => ['label' => 'Manager', 'rank' => 70],
            'editor' => ['label' => 'Editor', 'rank' => 40],
            'viewer' => ['label' => 'Viewer', 'rank' => 10],
            'user' => ['label' => 'Viewer (legacy)', 'rank' => 10, 'alias_of' => 'viewer'],
        ];
    }

    public static function assignableRoles(): array
    {
        $out = [];
        foreach (self::roles() as $key => $meta) {
            if (!empty($meta['alias_of'])) {
                continue;
            }
            $out[$key] = $meta;
        }
        return $out;
    }

    public static function normalize(?string $role): string
    {
        $role = strtolower(trim((string) $role));
        $roles = self::roles();
        if ($role === '' || !isset($roles[$role])) {
            return 'viewer';
        }
        if (!empty($roles[$role]['alias_of'])) {
            return $roles[$role]['alias_of'];
        }
        return $role;
    }

    public static function permissions(): array
    {
        return [
            'admin' => ['*'],
            'manager' => [
                'dashboard.view',
                'insights.view',
                'contacts.view', 'contacts.create', 'contacts.edit', 'contacts.delete',
                'imports.view', 'imports.create', 'imports.manage',
                'references.view', 'references.edit', 'references.merge',
                'duplicates.view', 'duplicates.manage',
                'validate.phones',
                'versions.view', 'versions.create', 'versions.delete',
                'api.docs',
            ],
            'editor' => [
                'dashboard.view',
                'insights.view',
                'contacts.view', 'contacts.create', 'contacts.edit',
                'imports.view',
                'references.view',
                'duplicates.view',
                'validate.phones',
                'versions.view', 'versions.create', 'versions.delete',
                'api.docs',
            ],
            'viewer' => [
                'dashboard.view',
                'insights.view',
                'contacts.view',
                'imports.view',
                'references.view',
                'versions.view',
                'api.docs',
            ],
        ];
    }

    public static function can(string $permission, ?string $role = null): bool
    {
        $role = self::normalize($role ?? auth()->user()?->role);
        $map = self::permissions();
        $perms = $map[$role] ?? $map['viewer'];
        if (in_array('*', $perms, true)) {
            return true;
        }
        return in_array($permission, $perms, true);
    }

    public static function roleLabel(?string $role): string
    {
        $role = self::normalize($role);
        return self::assignableRoles()[$role]['label'] ?? ucfirst($role);
    }

    public static function passwordMeetsPolicy(string $password): bool
    {
        return strlen($password) >= 10
            && preg_match('/[A-Za-z]/', $password)
            && preg_match('/[0-9]/', $password);
    }
}
