<?php

namespace App\Livewire\Fornecedores;

use App\Models\Clinic;
use App\Models\Supplier;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Create extends Component
{
    public $clinic_id;
    public $name;
    public $cpf_cnpj;
    public $phone;
    public $email;
    public bool $is_active = true;

    public $zip_code;
    public $street;
    public $number;
    public $complement;
    public $neighborhood;
    public $city;
    public $state;

    public function mount()
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_scheduling, 403);

        if (! $user->isAdmin()) {
            $this->clinic_id = $user->clinic_id;
        }
    }

    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function updatedZipCode($value)
    {
        $cep = preg_replace('/[^0-9]/', '', $value);

        if (strlen($cep) === 8) {
            $response = Http::get("https://viacep.com.br/ws/{$cep}/json/");

            if ($response->successful() && ! isset($response['erro'])) {
                $data = $response->json();

                $this->street = $data['logradouro'] ?? '';
                $this->neighborhood = $data['bairro'] ?? '';
                $this->city = $data['localidade'] ?? '';
                $this->state = $data['uf'] ?? '';
            }
        }
    }

    public function save()
    {
        $user = Auth::user();

        $this->validate([
            'clinic_id' => $user->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            'name' => 'required|max:255',
            // Único dentro da clínica: a mesma distribuidora atende várias clínicas.
            'cpf_cnpj' => [
                'nullable',
                'max:18',
                Rule::unique('suppliers', 'cpf_cnpj')
                    ->where('clinic_id', $user->isAdmin() ? $this->clinic_id : $user->clinic_id),
            ],
            'phone' => 'nullable|max:20',
            'email' => 'nullable|email|max:255',
        ], [
            'cpf_cnpj.unique' => 'Este fornecedor já está cadastrado na clínica.',
        ]);

        $clinicId = $user->isAdmin() ? $this->clinic_id : $user->clinic_id;

        abort_if(! $clinicId, 403);

        Supplier::create([
            'clinic_id' => $clinicId,
            'name' => $this->name,
            'cpf_cnpj' => $this->cpf_cnpj,
            'phone' => $this->phone,
            'email' => $this->email,
            'is_active' => $this->is_active,
            'zip_code' => $this->zip_code,
            'street' => $this->street,
            'number' => $this->number,
            'complement' => $this->complement,
            'neighborhood' => $this->neighborhood,
            'city' => $this->city,
            'state' => $this->state,
        ]);

        session()->flash('status', 'Fornecedor cadastrado com sucesso!');

        return $this->redirectRoute('fornecedores.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.fornecedores.create');
    }
}
