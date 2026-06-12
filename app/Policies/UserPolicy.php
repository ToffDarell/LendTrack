<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function view(User $user, User $managedUser): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('users.create');
    }

    public function update(User $user, User $managedUser): bool
    {
        return $user->can('users.update');
    }

    public function delete(User $user, User $managedUser): bool
    {
        return $user->can('users.delete');
    }

    public function viewReports(User $user): bool
    {
        return $user->can('reports.view');
    }
}
