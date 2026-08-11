<?php

namespace App\Policies;

use App\Models\TreatmentPlan;
use App\Models\User;

class TreatmentPlanPolicy
{
    public function view(User $user, TreatmentPlan $treatmentPlan): bool
    {
        return $user->isAdmin() || $user->clinic_id === $treatmentPlan->clinic_id;
    }

    public function update(User $user, TreatmentPlan $treatmentPlan): bool
    {
        return $this->view($user, $treatmentPlan);
    }

    public function delete(User $user, TreatmentPlan $treatmentPlan): bool
    {
        // Aprovado já virou entrada no caixa: apagar deixaria a Revenue órfã do documento
        // que a justifica. O caminho é recusar/estornar, não sumir com o registro.
        return $this->view($user, $treatmentPlan) && ! $treatmentPlan->isApproved();
    }
}
