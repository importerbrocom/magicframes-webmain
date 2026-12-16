<?php

namespace App\Policies;

class TextModelPolicy extends PermissionPolicy
{
    protected function permission(): string
    {
        return 'manage pages';
    }
}
