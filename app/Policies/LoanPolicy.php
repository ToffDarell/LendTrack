<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('loans.view');
    }

    public function view(User $user, Loan $loan): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('loans.create');
    }

    public function update(User $user, Loan $loan): bool
    {
        return $user->can('loans.update');
    }

    public function delete(User $user, Loan $loan): bool
    {
        return $user->can('loans.delete');
    }

    public function computePreview(User $user): bool
    {
        return $user->can('loans.compute');
    }
}
