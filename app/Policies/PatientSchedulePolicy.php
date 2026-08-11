<?php

namespace App\Policies;

use App\Models\PatientSchedule;
use App\Models\User;

class PatientSchedulePolicy
{
    public function view(User $user, PatientSchedule $patientSchedule): bool
    {
        return $user->isAdmin() || $user->clinic_id === $patientSchedule->clinic_id;
    }

    public function update(User $user, PatientSchedule $patientSchedule): bool
    {
        return $this->view($user, $patientSchedule);
    }
}
