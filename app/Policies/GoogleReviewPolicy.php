<?php

namespace App\Policies;

class GoogleReviewPolicy extends PermissionPolicy
{
    protected function permission(): string
    {
        return 'manage testimonials';
    }
}
