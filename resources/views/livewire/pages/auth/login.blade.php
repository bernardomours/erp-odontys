<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="relative min-h-screen bg-[#071d2d] flex flex-col items-center justify-center font-sans overflow-hidden w-full">
    <div class="z-20 w-full max-w-sm px-6 flex flex-col items-center mt-[-10vh]">
        
        <img src="{{ asset('images/favicon.png') }}" alt="Icon" class="w-12 h-12 mb-6 shadow-sm">
        
        <h1 class="text-3xl font-light text-white mb-2">Entrar</h1>
        <p class="text-gray-400 text-xs mb-8 text-center">Entre e comece a gerenciar a sua clínica!</p>

        <form wire:submit="login" class="w-full space-y-4">
            
            <x-auth-session-status class="mb-4" :status="session('status')" />

            <!-- E-mail -->
            <div>
                <input wire:model="form.email" id="email" type="email" placeholder="Login" required autofocus autocomplete="username"
                       class="w-full px-4 py-3 bg-[#112a3d] border border-transparent rounded-lg text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all text-sm shadow-inner">
                <x-input-error :messages="$errors->get('form.email')" class="mt-2 text-xs text-red-400" />
            </div>

            <div>
                <input wire:model="form.password" id="password" type="password" placeholder="Password" required autocomplete="current-password"
                       class="w-full px-4 py-3 bg-[#112a3d] border border-transparent rounded-lg text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all text-sm shadow-inner">
                <x-input-error :messages="$errors->get('form.password')" class="mt-2 text-xs text-red-400" />
            </div>

            <div class="flex items-center justify-between pt-2 pb-4">
                <label for="remember" class="flex items-center cursor-pointer">
                    <input wire:model="form.remember" id="remember" type="checkbox" class="w-4 h-4 rounded bg-[#112a3d] border-transparent text-blue-500 focus:ring-blue-500 focus:ring-offset-[#071d2d]">
                    <span class="ml-2 text-xs font-medium text-gray-400">Remember me</span>
                </label>
                
                @if (Route::has('password.request'))
                    <a class="text-xs font-medium text-blue-500 hover:text-blue-400 transition-colors" href="{{ route('password.request') }}" wire:navigate>
                        Forgot password?
                    </a>
                @endif
            </div>

            <div>
                <button type="submit" class="w-full flex justify-center items-center py-3 px-4 rounded-full text-sm font-bold text-white bg-blue-500 hover:bg-blue-400 shadow-lg shadow-blue-500/25 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-[#071d2d] focus:ring-blue-500 transition-all">
                    <span wire:loading wire:target="login" class="mr-2">
                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </span>
                    Login
                </button>
            </div>
        </form>
    </div>

    <div class="absolute bottom-0 left-0 w-full z-10 pointer-events-none leading-[0]">
        <svg viewBox="0 0 1440 320" class="w-full h-auto block" preserveAspectRatio="none">
            <path fill="#0a2336" fill-opacity="1" d="M0,256L48,245.3C96,235,192,213,288,213.3C384,213,480,235,576,229.3C672,224,768,192,864,181.3C960,171,1056,181,1152,197.3C1248,213,1344,235,1392,245.3L1440,256L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
            <path fill="#f3f4f6" fill-opacity="1" d="M0,288L48,272C96,256,192,224,288,218.7C384,213,480,235,576,245.3C672,256,768,256,864,240C960,224,1056,192,1152,186.7C1248,181,1344,203,1392,213.3L1440,224L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
        </svg>
    </div>
</div>