<?php

use App\Models\Patient;
use App\Models\PatientInvite;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Paciente')] class extends Component {
    public Patient $patient;

    public function mount(Patient $patient): void
    {
        $this->patient = $patient->load(['anamneses', 'appointments.sessionRecord', 'sessionRecords']);
    }

    public function newInvite(): void
    {
        $invite = PatientInvite::issue(Auth::user(), $this->patient->name, $this->patient->phone, $this->patient->id);

        $this->redirectRoute('invites.index', navigate: true);
    }

    public function delete(): void
    {
        $this->patient->delete();
        Flux::toast(variant: 'success', text: 'Paciente excluído.');
        $this->redirectRoute('patients.index', navigate: true);
    }
}; ?>

<div class="flex w-full flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <flux:heading size="xl" level="1">{{ $patient->name }}</flux:heading>
            <flux:subheading>
                {{ $patient->age() ? $patient->age().' anos · ' : '' }}{{ $patient->phone }}{{ $patient->email ? ' · '.$patient->email : '' }}
            </flux:subheading>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($patient->phone)
                <flux:button icon="chat-bubble-left-right" href="{{ $patient->whatsappUrl() }}" target="_blank">WhatsApp</flux:button>
            @endif
            <flux:button icon="link" wire:click="newInvite">Convite de nova anamnese</flux:button>
            <flux:button icon="calendar" :href="route('agenda.index', ['patient_id' => $patient->id])" wire:navigate>Agendar</flux:button>
            <flux:button icon="pencil" :href="route('patients.edit', $patient)" wire:navigate>Editar</flux:button>
            <flux:button icon="trash" variant="danger" wire:click="delete"
                wire:confirm="Excluir este paciente e todo o histórico (anamneses, consultas e atendimentos)? Não dá para desfazer.">Excluir</flux:button>
        </div>
    </div>

    @if ($patient->notes)
        <div class="card p-4 text-sm whitespace-pre-line">{{ $patient->notes }}</div>
    @endif

    <section>
        <flux:heading size="lg" class="mb-2">Anamneses</flux:heading>
        @forelse ($patient->anamneses as $anamnesis)
            <a href="{{ route('anamneses.show', $anamnesis) }}" wire:navigate class="flex items-center justify-between border-t border-zinc-100 py-2 dark:border-zinc-800">
                <span>Preenchida em {{ $anamnesis->created_at->format('d/m/Y H:i') }}</span>
                <flux:badge :color="$anamnesis->status->color()" size="sm">{{ $anamnesis->status->label() }}</flux:badge>
            </a>
        @empty
            <flux:text>Nenhuma anamnese preenchida.</flux:text>
        @endforelse
    </section>

    <section>
        <flux:heading size="lg" class="mb-2">Consultas</flux:heading>
        @forelse ($patient->appointments as $appointment)
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-100 py-2 dark:border-zinc-800">
                <span>{{ $appointment->starts_at->translatedFormat('D d/m/Y \à\s H:i') }}</span>
                <span class="flex items-center gap-2">
                    <flux:badge :color="$appointment->status->color()" size="sm">{{ $appointment->status->label() }}</flux:badge>
                    @if ($appointment->status !== \App\Enums\AppointmentStatus::Cancelled)
                        <flux:button size="xs" :href="route('appointments.session', $appointment)" wire:navigate>
                            {{ $appointment->sessionRecord ? 'Ver atendimento' : 'Registrar atendimento' }}
                        </flux:button>
                    @endif
                </span>
            </div>
        @empty
            <flux:text>Nenhuma consulta.</flux:text>
        @endforelse
    </section>

    <section>
        <flux:heading size="lg" class="mb-2">Histórico de atendimentos</flux:heading>
        @forelse ($patient->sessionRecords as $record)
            <div class="space-y-1 border-t border-zinc-100 py-3 text-sm dark:border-zinc-800">
                <div class="font-medium">{{ $record->performed_at->format('d/m/Y H:i') }}
                    <span class="font-normal text-zinc-500">· orelha {{ $record->ear ?? '—' }} · {{ \App\Models\SessionRecord::MATERIALS[$record->material] ?? '—' }}</span>
                </div>
                @if ($record->complaint) <div><span class="text-zinc-500">Queixa:</span> {{ $record->complaint }}</div> @endif
                @if ($record->points) <div><span class="text-zinc-500">Pontos:</span> {{ $record->points }}</div> @endif
                @if ($record->observations) <div class="whitespace-pre-line"><span class="text-zinc-500">Obs.:</span> {{ $record->observations }}</div> @endif
            </div>
        @empty
            <flux:text>Nenhum atendimento registrado.</flux:text>
        @endforelse
    </section>
</div>
