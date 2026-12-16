<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Staff can view, add and edit these records; only owners can delete them.
 */
class OwnerDeletesPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Model $record): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Model $record): bool
    {
        return true;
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
