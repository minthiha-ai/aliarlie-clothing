<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Only owners can open these screens.
 */
class OwnerOnlyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_owner;
    }

    public function view(User $user, Model $record): bool
    {
        return $user->is_owner;
    }

    public function create(User $user): bool
    {
        return $user->is_owner;
    }

    public function update(User $user, Model $record): bool
    {
        return $user->is_owner;
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->is_owner;
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_owner;
    }
}
