<?php

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\SessionRecord;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Atendimento')] class extends Component {
    public Appointment $appointment;

    public string $complaint = '';
    public string $procedures = '';
    public string $points = '';
    public string $ear = 'ambas';
    public string $material = 'semente';
    public string $observations = '';

    public function mount(Appointment $appointment): void
    {
        $this->appointment = $appointment->load(['patient', 'sessionRecord']);

        if ($record = $appointment->sessionRecord) {
            $this->complaint = (string) $record->complaint;
            $this->procedures = (string) $record->procedures;
            $this->points = (string) $record->points;
            $this->ear = $record->ear ?? 'ambas';
            $this->material = $record->material ?? 'semente';
            $this->observations = (string) $record->observations;
        }
    }

    public function save(): void
    {
        $data = $this->validate([
            'complaint' => ['nullable', 'string', 'max:5000'],
            'procedures' => ['nullable', 'string', 'max:5000'],
            'points' => ['nullable', 'string', 'max:2000'],
            'ear' => ['required', Rule::in(array_keys(SessionRecord::EARS))],
            'material' => ['required', Rule::in(array_keys(SessionRecord::MATERIALS))],
            'observations' => ['nullable', 'string', 'max:5000'],
        ]);

        SessionRecord::updateOrCreate(
            ['appointment_id' => $this->appointment->id],
            [
                ...array_map(fn ($v) => $v === '' ? null : $v, $data),
                'therapist_id' => Auth::id(),
                'patient_id' => $this->appointment->patient_id,
                'performed_at' => $this->appointment->starts_at,
            ],
        );

        $this->appointment->update(['status' => AppointmentStatus::Done]);

        Flux::toast(variant: 'success', text: 'Atendimento registrado.');
        $this->redirectRoute('patients.show', $this->appointment->patient_id, navigate: true);
    }
}; ?>

<div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">Atendimento — {{ $appointment->patient->name }}</flux:heading>
        <flux:subheading>{{ $appointment->starts_at->translatedFormat('l, d/m/Y \à\s H:i') }}</flux:subheading>
    </div>

    <form wire:submit="save" class="flex flex-col gap-4">
        <flux:textarea wire:model="complaint" label="Informações coletadas (queixa, relato, avaliação)" rows="4" />
        <flux:textarea wire:model="procedures" label="Procedimentos realizados" rows="3" />
        <flux:textarea wire:model="points" label="Pontos auriculares aplicados" rows="3" placeholder="Ex.: Shen Men, Rim, Simpático, Ansiedade..." />
        <div class="grid gap-4 sm:grid-cols-2">
            <flux:select wire:model="ear" label="Orelha">
                @foreach (\App\Models\SessionRecord::EARS as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model="material" label="Material">
                @foreach (\App\Models\SessionRecord::MATERIALS as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <flux:textarea wire:model="observations" label="Observações e orientações ao paciente" rows="4" />

        <div class="flex justify-end gap-2">
            <flux:button :href="route('patients.show', $appointment->patient_id)" wire:navigate>Voltar</flux:button>
            <flux:button type="submit" variant="primary">Salvar e concluir atendimento</flux:button>
        </div>
    </form>
</div>
