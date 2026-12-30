<?php

use App\Models\Anamnesis;
use App\Models\Patient;
use App\Models\PatientInvite;
use App\Notifications\NewAnamnesisSubmitted;
use App\Support\Anamnese;
use App\Support\Format;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::public'), Title('Ficha do paciente')] class extends Component {
    #[Locked]
    public string $token = '';

    /** form | invalid | done */
    #[Locked]
    public string $state = 'form';

    #[Locked]
    public string $therapistName = '';

    public string $name = '';
    public string $cpf = '';
    public ?string $birth_date = null;
    public string $phone = '';
    public string $email = '';
    public string $occupation = '';
    public string $city = '';
    public string $state_uf = '';

    public array $answers = [];
    public bool $consent = false;

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->answers = Anamnese::blank();

        $invite = PatientInvite::with(['therapist', 'patient'])->where('token', $token)->first();

        if (! $invite || ! $invite->isUsable()) {
            $this->state = 'invalid';

            return;
        }

        $this->therapistName = $invite->therapist->name;
        $this->name = (string) ($invite->patient?->name ?? $invite->name ?? '');
        $this->phone = Format::phone($invite->patient?->phone ?? $invite->phone);

        if ($patient = $invite->patient) {
            $this->cpf = Format::cpf($patient->cpf);
            $this->birth_date = $patient->birth_date?->format('Y-m-d');
            $this->email = (string) $patient->email;
            $this->occupation = (string) $patient->occupation;
            $this->city = (string) $patient->city;
            $this->state_uf = (string) $patient->state;
        }
    }

    public function submit(): void
    {
        $this->cpf = preg_replace('/\D+/', '', $this->cpf);
        $this->phone = preg_replace('/\D+/', '', $this->phone);
        $this->state_uf = strtoupper($this->state_uf);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'cpf' => ['nullable', 'digits:11'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'phone' => ['required', 'digits:11'],
            'email' => ['nullable', 'email', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state_uf' => ['nullable', 'alpha', 'size:2'],
            'consent' => ['accepted'],
            ...Anamnese::rules(),
        ], [], [
            'cpf' => 'CPF',
            'birth_date' => 'data de nascimento',
            'phone' => 'telefone',
            'state_uf' => 'UF',
            'consent' => 'consentimento',
            ...Anamnese::attributeNames(),
        ]);

        $anamnesis = DB::transaction(function () use ($data) {
            // Trava o convite para impedir envio duplo
            $invite = PatientInvite::where('token', $this->token)->lockForUpdate()->first();

            abort_unless($invite && $invite->isUsable(), 410);

            $profile = [
                'name' => $data['name'],
                'cpf' => $data['cpf'] ?: null,
                'birth_date' => $data['birth_date'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?: null,
                'occupation' => $data['occupation'] ?: null,
                'city' => $data['city'] ?: null,
                'state' => $data['state_uf'] ?: null,
            ];

            $patient = $invite->patient
                ?? ($profile['cpf']
                    ? Patient::where('therapist_id', $invite->therapist_id)->where('cpf', $profile['cpf'])->first()
                    : null);

            if ($patient) {
                $patient->update(array_filter($profile, fn ($v) => $v !== null));
            } else {
                $patient = Patient::create($profile + ['therapist_id' => $invite->therapist_id]);
            }

            $anamnesis = Anamnesis::create([
                'therapist_id' => $invite->therapist_id,
                'patient_id' => $patient->id,
                'invite_id' => $invite->id,
                'answers' => $data['answers'],
                'consent_at' => now(),
                'consent_ip' => request()->ip(),
            ]);

            $invite->update(['used_at' => now(), 'patient_id' => $patient->id]);

            return $anamnesis;
        });

        $anamnesis->load(['patient', 'therapist']);

        // Alerta para o terapeuta (painel imediato; e-mail via fila)
        $anamnesis->therapist->notify(new NewAnamnesisSubmitted($anamnesis));

        $this->state = 'done';
    }
}; ?>

<div class="flex flex-col gap-6">
    @if ($state === 'invalid')
        <div class="card p-6 text-center">
            <span class="mx-auto mb-3 flex size-12 items-center justify-center rounded-2xl bg-linear-to-br from-emerald-300 to-emerald-500"><x-app-logo-icon class="size-8 text-white" /></span>
            <flux:heading size="xl">Link indisponível</flux:heading>
            <flux:text class="mt-2">Este convite expirou, já foi utilizado ou não existe. Peça um novo link ao(à) seu(sua) terapeuta.</flux:text>
        </div>
    @elseif ($state === 'done')
        <div class="card border-green-300 p-8 text-center dark:border-green-700">
            <flux:heading size="xl">Tudo certo! ✅</flux:heading>
            <flux:text class="mt-2">Recebemos a sua ficha. O(a) terapeuta {{ $therapistName }} vai analisá-la e entrará em contato para combinar o atendimento.</flux:text>
        </div>
    @else
        <div class="hero">
            <x-neuro-art class="pointer-events-none absolute -top-3 -right-8 hidden h-40 w-56 text-emerald-300/70 sm:block dark:text-emerald-300/25" />
            <div class="relative max-w-md">
                <span class="mb-3 flex size-12 items-center justify-center rounded-2xl bg-linear-to-br from-emerald-300 to-emerald-500 shadow-md shadow-emerald-300/60">
                    <x-app-logo-icon class="size-8 text-white" />
                </span>
                <flux:heading size="xl" level="1">Olá! Vamos nos conhecer 🌿</flux:heading>
                <flux:subheading>Atendimento com o(a) terapeuta {{ $therapistName }}. Leva cerca de 5 minutos. Seus dados ficam acessíveis somente a ele(a), com todo o cuidado.</flux:subheading>
            </div>
        </div>

        <form wire:submit="submit" class="flex flex-col gap-6">
            <section class="card flex flex-col gap-4 p-4">
                <flux:heading size="lg">Seus dados</flux:heading>
                <flux:input wire:model="name" label="Nome completo*" autocomplete="name" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="birth_date" type="date" label="Data de nascimento*" />
                    <flux:input wire:model="phone" type="tel" label="Telefone / WhatsApp*" autocomplete="tel" mask="{{ \App\Support\Format::PHONE_MASK }}" placeholder="(00) 0 0000-0000" inputmode="numeric" />
                    <flux:input wire:model="cpf" label="CPF" mask="{{ \App\Support\Format::CPF_MASK }}" placeholder="000.000.000-00" inputmode="numeric" />
                    <flux:input wire:model="email" type="email" label="E-mail" autocomplete="email" />
                    <flux:input wire:model="occupation" label="Profissão" />
                    <div class="grid grid-cols-3 gap-2">
                        <flux:input wire:model="city" label="Cidade" class="col-span-2" />
                        <flux:input wire:model="state_uf" label="UF" maxlength="2" />
                    </div>
                </div>
            </section>

            @foreach (\App\Support\Anamnese::sections() as $section)
                <section class="card flex flex-col gap-5 p-4" wire:key="sec-{{ $loop->index }}">
                    <flux:heading size="lg">{{ $section['title'] }}</flux:heading>

                    @foreach ($section['questions'] as $q)
                        @php($label = $q['label'].($q['required'] ? '*' : ''))
                        <div wire:key="q-{{ $q['key'] }}">
                            @switch($q['type'])
                                @case('textarea')
                                    <flux:textarea wire:model="answers.{{ $q['key'] }}" :label="$label" rows="3" />
                                    @break
                                @case('select')
                                    <flux:select wire:model="answers.{{ $q['key'] }}" :label="$label" placeholder="Selecione...">
                                        @foreach ($q['options'] as $option)
                                            <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
                                        @endforeach
                                    </flux:select>
                                    @break
                                @case('scale')
                                    <flux:select wire:model="answers.{{ $q['key'] }}" :label="$label" placeholder="Selecione...">
                                        @foreach (range(0, 10) as $n)
                                            <flux:select.option value="{{ $n }}">{{ $n }}</flux:select.option>
                                        @endforeach
                                    </flux:select>
                                    @break
                                @case('yesno')
                                    <flux:radio.group wire:model.live="answers.{{ $q['key'] }}.value" :label="$label">
                                        <div class="flex gap-6">
                                            <flux:radio value="Sim" label="Sim" />
                                            <flux:radio value="Não" label="Não" />
                                        </div>
                                    </flux:radio.group>
                                    @if (($answers[$q['key']]['value'] ?? '') === 'Sim')
                                        <flux:input class="mt-2" wire:model="answers.{{ $q['key'] }}.detail" :placeholder="$q['detail'] ?? 'Detalhe'" />
                                    @endif
                                    @break
                                @default
                                    <flux:input wire:model="answers.{{ $q['key'] }}" :label="$label" />
                            @endswitch
                        </div>
                    @endforeach
                </section>
            @endforeach

            <section class="card flex flex-col gap-3 p-4">
                <flux:checkbox wire:model="consent" :label="config('anamnese.consent_text')" />
                <flux:error name="consent" />
            </section>

            <flux:button type="submit" variant="primary" class="w-full">Enviar ficha</flux:button>
        </form>
    @endif
</div>
