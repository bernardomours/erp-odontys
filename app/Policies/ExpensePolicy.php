<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    public function view(User $user, Expense $expense): bool
    {
        return $user->isAdmin() || $user->clinic_id === $expense->clinic_id;
    }

    public function update(User $user, Expense $expense): bool
    {
        return $this->view($user, $expense);
    }
}
