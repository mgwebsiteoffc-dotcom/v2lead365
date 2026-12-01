<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

abstract class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Get current user's organization ID
     */
    protected function organizationId(): int
    {
        return auth()->user()->organization_id;
    }

    /**
     * Get current organization
     */
    protected function organization()
    {
        return auth()->user()->organization;
    }
}