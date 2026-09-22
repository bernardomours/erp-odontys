<?php

namespace App\Livewire\Clientes;

use App\Models\Clinic;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Create extends Component
{
    public int $currentStep = 1;
    public bool $requiresGuardian = false;

    // Campos: Dados Pessoais
    public $clinic_id;
    public $name;
    public $cpf_cnpj;
    public $birth_date;
    public $phone;
    public $email;
    public bool $is_active = true;

    // Campos: Responsável Legal (Simplificado para o exemplo)
    public $guardian_name;
    public $guardian_cpf;
    public $guardian_phone;

    // Campos: Endereço
    public $zip_code;
    public $street;
    public $number;
    public $complement;
    public $neighborhood;
    public $city;
    public $state;

    public function mount()
    {
        // Define a clínica automaticamente se não for admin
        if (! Auth::user()->isAdmin()) {
            $this->clinic_id = Auth::user()->clinic_id;
        }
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

    // Gatilho executado sempre que a data de nascimento é alterada
    public function updatedBirthDate($value)
    {
        if ($value) {
            $age = Carbon::parse($value)->age;
            $this->requiresGuardian = $age < 18;
        } else {
            $this->requiresGuardian = false;
        }
    }

    // Gatilho executado sempre que o CEP é alterado
    public function updatedZipCode($value)
    {
        $cep = preg_replace('/[^0-9]/', '', $value);
        
        if (strlen($cep) === 8) {
            $response = Http::get("https://viacep.com.br/ws/{$cep}/json/");
            
            if ($response->successful() && !isset($response['erro'])) {
                $data = $response->json();
                
                $this->street = $data['logradouro'] ?? '';
                $this->neighborhood = $data['bairro'] ?? '';
                $this->city = $data['localidade'] ?? '';
                $this->state = $data['uf'] ?? '';
            }
        }
    }

    public function nextStep()
    {
        if ($this->currentStep === 1) {
            $this->validate([
                'name' => 'required|max:255',
                'cpf_cnpj' => ['required', 'max:18', $this->cpfUnicoNaClinica()],
                // A data decide se o paciente precisa de responsável legal e qual arcada abre
                // no odontograma. Sem limite, um ano digitado pela metade entrava como 0004 —
                // o paciente "tinha 2 mil anos" e o passo do responsável era pulado.
                'birth_date' => 'nullable|date|after:1900-01-01|before_or_equal:today',
                'clinic_id' => Auth::user()->isAdmin() ? 'required|exists:clinics,id' : 'nullable',
            ], [
                'birth_date.after' => 'Confira o ano da data de nascimento.',
                'birth_date.before_or_equal' => 'A data de nascimento não pode estar no futuro.',
                'cpf_cnpj.unique' => 'Já existe um paciente com este CPF na clínica. Procure por ele em Inativos ou na Lixeira — dá para reativar ou restaurar em vez de cadastrar de novo.',
            ]);

            // Pula para o passo 3 se não precisar de responsável
            $this->currentStep = $this->requiresGuardian ? 2 : 3;
            return;
        }

        if ($this->currentStep === 2) {
            $this->validate([
                'guardian_name' => 'required',
                'guardian_cpf' => 'required',
            ]);
            
            $this->currentStep = 3;
        }
    }

    public function prevStep()
    {
        if ($this->currentStep === 3) {
            $this->currentStep = $this->requiresGuardian ? 2 : 1;
            return;
        }

        if ($this->currentStep === 2) {
            $this->currentStep = 1;
        }
    }

    public function save()
    {
        // O CPF é digitado no passo 1: se ele falhar aqui, volta pra lá, senão a mensagem
        // fica numa tela que não está aberta e o usuário não entende por que não salva.
        $this->withValidator(function ($validator) {
            $validator->after(function ($validator) {
                if ($validator->errors()->has('cpf_cnpj')) {
                    $this->currentStep = 1;
                }
            });
        });

        $this->validate([
            // Revalidado aqui e não só no passo 1: o CPF é propriedade pública e pode mudar
            // entre os passos. Deixar só para o índice do banco devolveria 500.
            'cpf_cnpj' => ['required', 'max:18', $this->cpfUnicoNaClinica()],
            // Com ou sem máscara; o model grava só os 8 dígitos (NormalizesZipCode).
            'zip_code' => ['required', 'regex:/^\d{5}-?\d{3}$/'],
            'street' => 'required|max:255',
            'number' => 'required|max:20',
            'neighborhood' => 'required|max:255',
            'city' => 'required|max:255',
            // A coluna é varchar(2): sem isso "Rio Grande do Norte" estouraria igual ao CEP.
            'state' => 'required|size:2',
        ], [
            'cpf_cnpj.unique' => 'Já existe um paciente com este CPF na clínica. Procure por ele em Inativos ou na Lixeira — dá para reativar ou restaurar em vez de cadastrar de novo.',
            'zip_code.regex' => 'Informe um CEP válido (00000-000).',
            'state.size' => 'Use a sigla do estado (ex.: RN).',
        ]);

        $user = Auth::user();

        // clinic_id é uma propriedade pública do Livewire: nunca confie no valor recebido do
        // cliente para não-admins. A clínica do usuário logado sempre prevalece.
        $clinicId = $user->isAdmin() ? $this->clinic_id : $user->clinic_id;

        abort_if(! $clinicId, 403);

        Customer::create([
            'clinic_id' => $clinicId,
            'name' => $this->name,
            'cpf_cnpj' => $this->cpf_cnpj,
            'birth_date' => $this->birth_date,
            'phone' => $this->phone,
            'email' => $this->email,
            'is_active' => $this->is_active,
            'guardian_name' => $this->requiresGuardian ? $this->guardian_name : null,
            'guardian_cpf' => $this->requiresGuardian ? $this->guardian_cpf : null,
            'guardian_phone' => $this->requiresGuardian ? $this->guardian_phone : null,
            'zip_code' => $this->zip_code,
            'street' => $this->street,
            'number' => $this->number,
            'complement' => $this->complement,
            'neighborhood' => $this->neighborhood,
            'city' => $this->city,
            'state' => $this->state,
        ]);

        session()->flash('status', 'Cliente cadastrado com sucesso!');
        return $this->redirectRoute('clientes.index', navigate: true);
    }

    /**
     * CPF único **dentro da clínica**, igual ao índice do banco `(clinic_id, cpf_cnpj)`.
     *
     * Checar global aqui seria pior que não checar: a mensagem "CPF já cadastrado" contaria à
     * clínica que aquela pessoa é paciente em outra. Registros excluídos (SoftDeletes)
     * contam, porque continuam no índice.
     */
    private function cpfUnicoNaClinica()
    {
        $user = Auth::user();

        return Rule::unique('customers', 'cpf_cnpj')
            ->where('clinic_id', $user->isAdmin() ? $this->clinic_id : $user->clinic_id);
    }

    public function render()
    {
        return view('livewire.clientes.create');
    }
}