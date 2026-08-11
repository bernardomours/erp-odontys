<?php

namespace App\Policies;

use App\Models\FinancialCategory;
use App\Models\User;

class FinancialCategoryPolicy
{
    public function view(User $user, FinancialCategory $financialCategory): bool
    {
        return $user->isAdmin() || $user->clinic_id === $financialCategory->clinic_id;
    }

    public function update(User $user, FinancialCategory $financialCategory): bool
    {
        return $this->view($user, $financialCategory);
    }
}
