<?php

namespace App\Policies;

use App\Models\ToothRecord;
use App\Models\User;

class ToothRecordPolicy
{
    public function view(User $user, ToothRecord $toothRecord): bool
    {
        return $user->isAdmin() || $user->clinic_id === $toothRecord->clinic_id;
    }

    public function update(User $user, ToothRecord $toothRecord): bool
    {
        return $this->view($user, $toothRecord);
    }
}
