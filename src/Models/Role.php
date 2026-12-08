<?php

namespace Parth\LaravelRbacSuite\Models;

use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    // The protected admin role and the role new users get
    public const ADMIN = 'Admin';

    public const USER = 'User';

    /**
     * Determine if this role is the protected Admin role.
     */
    public function isAdmin(): bool
    {
        $adminName = self::ADMIN;

        return strcasecmp($this->name, $adminName) === 0;
    }
}
