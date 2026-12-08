<?php

namespace Parth\LaravelRbacSuite\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Parth\LaravelRbacSuite\Traits\HasRoleAccess;

class User extends Authenticatable
{
    use HasRoleAccess;

    protected $guarded = [];

    protected $table = 'users';

    protected $guard_name = 'web';
}
