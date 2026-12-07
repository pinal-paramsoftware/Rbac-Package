<?php

namespace Parth\LaravelRbacSuite\Traits;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

trait ResolvesEncryptedId
{
    /**
     * Turn an encrypted ID from the URL back into the real integer ID.
     * Plain numbers (like /roles/5/edit) are not accepted: they give 404.
     */
    protected function resolveEncryptedId(string|int $id, string $entityName = 'record'): int
    {
        try {
            return (int) Crypt::decrypt($id);
        } catch (DecryptException) {
            abort(404, "Invalid {$entityName} identifier.");
        }
    }
}
