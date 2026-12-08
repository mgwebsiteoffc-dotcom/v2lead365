<?php

namespace App\Http\Controllers\Modules;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Shared helpers for the workspace modules (organisation scoping + member lists). */
abstract class ModuleController extends Controller
{
    protected function orgId(): int
    {
        return (int) $this->organizationId();
    }

    /** Active members of the workspace (for assignee / staff selects). */
    protected function members()
    {
        return User::query()
            ->where('organization_id', $this->orgId())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'phone']);
    }

    /** A record must belong to the current workspace. */
    protected function guard(Model $model): void
    {
        abort_unless((int) ($model->organization_id ?? 0) === $this->orgId(), 404);
    }
}
