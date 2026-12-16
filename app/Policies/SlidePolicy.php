<?php

namespace App\Policies;

class SlidePolicy extends PermissionPolicy
{
    protected function permission(): string
    {
        return 'manage homepage';
    }
}
