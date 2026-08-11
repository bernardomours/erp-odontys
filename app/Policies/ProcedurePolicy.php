<?php

namespace App\Policies;

use App\Models\Procedure;
use App\Models\User;

class ProcedurePolicy
{
    public function view(User $user, Procedure $procedure): bool
    {
        return $user->isAdmin() || $user->clinic_id === $procedure->clinic_id;
    }

    public function update(User $user, Procedure $procedure): bool
    {
        return $this->view($user, $procedure);
    }
}
