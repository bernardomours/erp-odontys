<?php

namespace App\Livewire\Fornecedores;

use App\Models\Clinic;
use App\Models\Supplier;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Edit extends Component
{
    #[Locked]
    public int $supplierId;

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

    public function mount(Supplier $supplier)
    {
        $user = Auth::user();

        abort_if(! $user->isAdmin() && ! $user->clinic?->has_scheduling, 403);

        $this->authorize('update', $supplier);

        $this->supplierId = $supplier->id;
        $this->clinic_id = $supplier->clinic_id;
        $this->name = $supplier->name;
        $this->cpf_cnpj = $supplier->cpf_cnpj;
        $this->phone = $supplier->phone;
        $this->email = $supplier->email;
        $this->is_active = $supplier->is_active;
        $this->zip_code = $supplier->zip_code;
        $this->street = $supplier->street;
        $this->number = $supplier->number;
        $this->complement = $supplier->complement;
        $this->neighborhood = $supplier->neighborhood;
        $this->city = $supplier->city;
        $this->state = $supplier->state;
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
        $supplier = Supplier::findOrFail($this->supplierId);

        $this->authorize('update', $supplier);

        $user = Auth::user();

        $this->validate([
            'clinic_id' => $user->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            'name' => 'required|max:255',
            'cpf_cnpj' => [
                'nullable',
                'max:18',
                Rule::unique('suppliers', 'cpf_cnpj')
                    ->where('clinic_id', $user->isAdmin() ? $this->clinic_id : $supplier->clinic_id)
                    ->ignore($supplier->id),
            ],
            'phone' => 'nullable|max:20',
            'email' => 'nullable|email|max:255',
        ], [
            'cpf_cnpj.unique' => 'Já existe outro fornecedor com este CPF/CNPJ na clínica.',
        ]);

        $clinicId = $user->isAdmin() ? $this->clinic_id : $supplier->clinic_id;

        $supplier->update([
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

        session()->flash('status', 'Fornecedor atualizado com sucesso!');

        return $this->redirectRoute('fornecedores.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.fornecedores.edit');
    }
}
