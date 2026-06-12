<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LoanPayment;
use App\Models\User;

class LoanPaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('loan-payments.view');
    }

    public function view(User $user, LoanPayment $loanPayment): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('loan-payments.create');
    }

    public function update(User $user, LoanPayment $loanPayment): bool
    {
        return $user->can('loan-payments.update');
    }

    public function delete(User $user, LoanPayment $loanPayment): bool
    {
        return $user->can('loan-payments.delete');
    }
}
