<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function view(User $user, Customer $customer): bool
    {
        return $user->isAdmin() || $user->clinic_id === $customer->clinic_id;
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->view($user, $customer);
    }

    /** Inativar/reativar tira o paciente das buscas de agendamento — decisão do responsável. */
    public function deactivate(User $user, Customer $customer): bool
    {
        return $this->view($user, $customer) && $user->canManagePatients();
    }

    /** Mandar pra lixeira (soft delete). Nunca apaga de verdade — ver `forceDelete`. */
    public function delete(User $user, Customer $customer): bool
    {
        return $this->view($user, $customer) && $user->canManagePatients();
    }

    public function restore(User $user, Customer $customer): bool
    {
        return $this->view($user, $customer) && $user->canManagePatients();
    }

    /**
     * Exclusão definitiva **não existe** no app, para ninguém.
     *
     * O paciente carrega prontuário, e a Lei 13.787/2018 exige guardar prontuário por no
     * mínimo 20 anos a partir do último registro. Um "esvaziar lixeira" transformaria um
     * clique errado em descumprimento legal irreversível. Negar aqui fecha o caminho mesmo se
     * alguém um dia chamar `forceDelete` numa tela nova e lembrar de autorizar.
     */
    public function forceDelete(User $user, Customer $customer): bool
    {
        return false;
    }
}
