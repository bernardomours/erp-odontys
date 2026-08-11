<?php

namespace App\Policies;

use App\Models\Installment;
use App\Models\User;

class InstallmentPolicy
{
    public function view(User $user, Installment $installment): bool
    {
        return $user->isAdmin() || $user->clinic_id === $installment->clinic_id;
    }

    public function update(User $user, Installment $installment): bool
    {
        return $this->view($user, $installment);
    }
}
