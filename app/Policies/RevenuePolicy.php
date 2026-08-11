<?php

namespace App\Policies;

use App\Models\Revenue;
use App\Models\User;

class RevenuePolicy
{
    public function view(User $user, Revenue $revenue): bool
    {
        return $user->isAdmin() || $user->clinic_id === $revenue->clinic_id;
    }

    public function update(User $user, Revenue $revenue): bool
    {
        return $this->view($user, $revenue);
    }
}
