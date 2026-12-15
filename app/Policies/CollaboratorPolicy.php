<?php

namespace App\Policies;

class CollaboratorPolicy extends PermissionPolicy
{
    protected function permission(): string
    {
        return 'manage homepage';
    }
}
