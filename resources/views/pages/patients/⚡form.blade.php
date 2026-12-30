<?php

use App\Models\Patient;
use App\Support\Format;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Paciente')] class extends Component {
    public ?Patient $patient = null;

    public string $name = '';
    public string $cpf = '';
    public ?string $birth_date = null;
    public string $phone = '';
    public string $email = '';
    public string $occupation = '';
    public string $zip_code = '';
    public string $street = '';
    public string $number = '';
    public string $complement = '';
    public string $neighborhood = '';
    public string $city = '';
    public string $state = '';
    public string $notes = '';
    public bool $active = true;

    public function mount(?Patient $patient = null): void
    {
        if ($patient?->exists) {
            $this->patient = $patient;
            $this->name = $patient->name;
            $this->active = $patient->active;
            foreach (['cpf', 'phone', 'email', 'occupation', 'zip_code', 'street', 'number', 'complement', 'neighborhood', 'city', 'state', 'notes'] as $f) {
                $this->{$f} = (string) ($patient->{$f} ?? '');
            }
            $this->birth_date = $patient->birth_date?->format('Y-m-d');
            $this->cpf = Format::cpf($this->cpf);
            $this->phone = Format::phone($this->phone);
        }
    }

    public function save(): void
    {
        $this->cpf = preg_replace('/\D+/', '', $this->cpf);
        $this->phone = preg_replace('/\D+/', '', $this->phone);
        $this->zip_code = preg_replace('/\D+/', '', $this->zip_code);
        $this->state = strtoupper($this->state);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'cpf' => [
                'nullable',
                'digits:11',
                Rule::unique('patients', 'cpf')
                    ->where('therapist_id', Auth::id())
                    ->ignore($this->patient?->id),
            ],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'phone' => ['required', 'digits:11'],
            'email' => ['nullable', 'email', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'digits:8'],
            'street' => ['nullable', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:20'],
            'complement' => ['nullable', 'string', 'max:255'],
            'neighborhood' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'alpha', 'size:2'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'active' => ['boolean'],
        ], [
            'phone.digits' => 'Informe o telefone com DDD e 11 números.',
        ], ['cpf' => 'CPF', 'zip_code' => 'CEP', 'birth_date' => 'data de nascimento']);

        $data = array_map(fn($v) => $v === '' ? null : $v, $data);



        $patient = $this->patient?->exists
            ? tap($this->patient)->update($data)
            : Auth::user()->patients()->create($data);

        Flux::toast(variant: 'success', text: 'Paciente salvo.');
        $this->redirectRoute('patients.show', $patient, navigate: true);
    }
}; ?>

<div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6">
    <flux:heading size="xl" level="1">{{ $patient ? 'Editar paciente' : 'Novo paciente' }}</flux:heading>

    <form wire:submit="save" class="flex flex-col gap-6">
        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input wire:model="name" label="Nome completo*" class="sm:col-span-2" />
            <flux:input wire:model="cpf" label="CPF" mask="{{ \App\Support\Format::CPF_MASK }}" placeholder="000.000.000-00" inputmode="numeric" />
            <flux:input wire:model="birth_date" type="date" label="Data de nascimento" />
            <flux:input wire:model="phone" label="Telefone / WhatsApp" type="tel" mask="{{ \App\Support\Format::PHONE_MASK }}" placeholder="(00) 0 0000-0000" inputmode="numeric" />
            <flux:input wire:model="email" type="email" label="E-mail" />
            <flux:input wire:model="occupation" label="Profissão" class="sm:col-span-2" />
        </div>

        <flux:heading size="lg">Endereço</flux:heading>
        <div class="grid gap-4 sm:grid-cols-6">
            <flux:input wire:model="zip_code" label="CEP" class="sm:col-span-2" />
            <flux:input wire:model="street" label="Rua" class="sm:col-span-3" />
            <flux:input wire:model="number" label="Nº" />
            <flux:input wire:model="complement" label="Complemento" class="sm:col-span-2" />
            <flux:input wire:model="neighborhood" label="Bairro" class="sm:col-span-2" />
            <flux:input wire:model="city" label="Cidade" class="sm:col-span-1" />
            <flux:input wire:model="state" label="UF" maxlength="2" />
        </div>

        <flux:textarea wire:model="notes" label="Observações do(a) terapeuta" rows="4" />
        <flux:switch wire:model="active" label="Paciente ativo" />

        <div class="flex justify-end gap-2">
            <flux:button :href="$patient ? route('patients.show', $patient) : route('patients.index')" wire:navigate>Cancelar</flux:button>
            <flux:button type="submit" variant="primary">Salvar</flux:button>
        </div>
    </form>
</div>
