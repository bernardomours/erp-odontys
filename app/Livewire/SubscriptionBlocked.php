<?php

namespace App\Livewire;

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class SubscriptionBlocked extends Component
{
    public function mount()
    {
        $user = Auth::user();

        // Se a assinatura foi reativada nesse meio tempo, não faz sentido prender o
        // usuário aqui — manda de volta pro dashboard normal.
        if (! $user || $user->isAdmin() || $user->clinic?->hasActiveSubscription()) {
            $this->redirect(route('dashboard'), navigate: true);
        }
    }

    public function getStatusProperty(): string
    {
        return Auth::user()->clinic?->signature_status ?? 'expired';
    }

    public function logout(Logout $logout)
    {
        $logout();

        $this->redirect('/login', navigate: true);
    }

    public function render()
    {
        return view('livewire.subscription-blocked');
    }
}
