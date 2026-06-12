<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LoanType;
use App\Models\User;

class LoanTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('loan-types.view');
    }

    public function view(User $user, LoanType $loanType): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('loan-types.create');
    }

    public function update(User $user, LoanType $loanType): bool
    {
        return $user->can('loan-types.update');
    }

    public function delete(User $user, LoanType $loanType): bool
    {
        return $user->can('loan-types.delete');
    }
}
