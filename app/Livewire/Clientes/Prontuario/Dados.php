<?php

namespace App\Livewire\Clientes\Prontuario;

use App\Models\Clinic;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Dados extends Component
{
    #[Locked]
    public int $customerId;

    public $clinic_id;
    public $name;
    public $cpf_cnpj;
    public $birth_date;
    public bool $requiresGuardian = false;
    public $guardian_name;
    public $guardian_cpf;
    public $guardian_phone;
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

    public function mount(int $customerId)
    {
        $customer = Customer::findOrFail($customerId);

        $this->authorize('update', $customer);

        $this->customerId = $customer->id;
        $this->clinic_id = $customer->clinic_id;
        $this->name = $customer->name;
        $this->cpf_cnpj = $customer->cpf_cnpj;
        $this->birth_date = $customer->birth_date?->format('Y-m-d');
        $this->requiresGuardian = $customer->isMinor();
        $this->guardian_name = $customer->guardian_name;
        $this->guardian_cpf = $customer->guardian_cpf;
        $this->guardian_phone = $customer->guardian_phone;
        $this->phone = $customer->phone;
        $this->email = $customer->email;
        $this->is_active = $customer->is_active;
        $this->zip_code = $customer->zip_code;
        $this->street = $customer->street;
        $this->number = $customer->number;
        $this->complement = $customer->complement;
        $this->neighborhood = $customer->neighborhood;
        $this->city = $customer->city;
        $this->state = $customer->state;
    }

    // Gatilho executado sempre que a data de nascimento é alterada
    public function updatedBirthDate($value)
    {
        $this->requiresGuardian = $value ? Carbon::parse($value)->age < 18 : false;
    }

    /**
     * Lista de clínicas para o select do admin. Vazio (e ignorado) para os demais papéis.
     */
    public function getClinicsProperty()
    {
        return Auth::user()->isAdmin()
            ? Clinic::orderBy('name')->get(['id', 'name'])
            : collect();
    }

    // Gatilho executado sempre que o CEP é alterado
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
        $customer = Customer::findOrFail($this->customerId);

        $this->authorize('update', $customer);

        $user = Auth::user();

        $this->validate([
            'name' => 'required|max:255',
            // Único dentro da clínica, ignorando o próprio registro — mesmo escopo do índice
            // (clinic_id, cpf_cnpj). Sem isso, trocar o CPF para um já usado dava 500.
            'cpf_cnpj' => [
                'required',
                'max:18',
                Rule::unique('customers', 'cpf_cnpj')
                    ->where('clinic_id', $user->isAdmin() ? $this->clinic_id : $customer->clinic_id)
                    ->ignore($customer->id),
            ],
            'clinic_id' => $user->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            'email' => 'nullable|email',
            'birth_date' => 'nullable|date|after:1900-01-01|before_or_equal:today',
            'guardian_name' => $this->requiresGuardian ? 'required' : 'nullable',
            'guardian_cpf' => $this->requiresGuardian ? 'required' : 'nullable',
            'zip_code' => ['required', 'regex:/^\d{5}-?\d{3}$/'],
            'street' => 'required|max:255',
            'number' => 'required|max:20',
            'neighborhood' => 'required|max:255',
            'city' => 'required|max:255',
            'state' => 'required|size:2',
        ], [
            'cpf_cnpj.unique' => 'Já existe outro paciente com este CPF na clínica.',
            'birth_date.after' => 'Confira o ano da data de nascimento.',
            'birth_date.before_or_equal' => 'A data de nascimento não pode estar no futuro.',
            'zip_code.regex' => 'Informe um CEP válido (00000-000).',
            'state.size' => 'Use a sigla do estado (ex.: RN).',
        ]);

        // clinic_id é propriedade pública do Livewire: nunca confie no valor recebido do
        // cliente para não-admins. A clínica original do registro sempre prevalece.
        $clinicId = $user->isAdmin() ? $this->clinic_id : $customer->clinic_id;

        $customer->update([
            'clinic_id' => $clinicId,
            'name' => $this->name,
            'cpf_cnpj' => $this->cpf_cnpj,
            'birth_date' => $this->birth_date,
            'guardian_name' => $this->requiresGuardian ? $this->guardian_name : null,
            'guardian_cpf' => $this->requiresGuardian ? $this->guardian_cpf : null,
            'guardian_phone' => $this->requiresGuardian ? $this->guardian_phone : null,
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

        // O nome pode ter mudado — o cabeçalho do prontuário precisa acompanhar.
        $this->dispatch('paciente-atualizado');

        session()->flash('dados-salvos', 'Dados do paciente atualizados.');
    }

    public function render()
    {
        return view('livewire.clientes.prontuario.dados');
    }
}
