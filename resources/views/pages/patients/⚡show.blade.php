<?php

use App\Models\Patient;
use App\Models\PatientInvite;
use App\Models\SessionRecord;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Paciente')] class extends Component {
    public Patient $patient;

    // ---- Prontuário (histórico de atendimentos) ----
    public bool $showForm = false;
    public ?int $editingId = null;
    public string $performed_at = '';
    public string $collected = '';
    public string $procedures = '';
    public string $points = '';
    public string $ear = '';
    public string $material = '';
    public string $observations = '';
    public string $q = '';
    public int $limit = 10;

    public function mount(Patient $patient): void
    {
        $this->patient = $patient->load(['anamneses', 'appointments.sessionRecord']);
    }

    #[Computed]
    public function records(): array
    {
        $term = trim($this->q);

        $query = $this->patient->sessionRecords()->when($term !== '', fn ($q) => $q->where(
            fn ($w) => $w->where('complaint', 'like', "%{$term}%")
                ->orWhere('procedures', 'like', "%{$term}%")
                ->orWhere('points', 'like', "%{$term}%")
                ->orWhere('observations', 'like', "%{$term}%")
        ));

        return ['total' => (clone $query)->count(), 'items' => $query->limit($this->limit)->get()];
    }

    public function updatedQ(): void
    {
        $this->limit = 10;
    }

    public function loadMore(): void
    {
        $this->limit += 10;
    }

    public function newNote(): void
    {
        $this->resetErrorBag();
        $this->reset('editingId', 'collected', 'procedures', 'points', 'ear', 'material', 'observations');
        $this->performed_at = now()->format('Y-m-d\TH:i');
        $this->showForm = true;
    }

    public function editNote(int $id): void
    {
        $record = $this->patient->sessionRecords()->findOrFail($id);

        $this->resetErrorBag();
        $this->editingId = $record->id;
        $this->performed_at = $record->performed_at->format('Y-m-d\TH:i');
        $this->collected = (string) $record->complaint;
        $this->procedures = (string) $record->procedures;
        $this->points = (string) $record->points;
        $this->ear = (string) $record->ear;
        $this->material = (string) $record->material;
        $this->observations = (string) $record->observations;
        $this->showForm = true;
    }

    public function cancelNote(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetErrorBag();
    }

    public function saveNote(): void
    {
        $data = $this->validate([
            'performed_at' => ['required', 'date', 'before_or_equal:now'],
            'collected' => ['nullable', 'string', 'max:5000'],
            'procedures' => ['nullable', 'string', 'max:5000'],
            'points' => ['nullable', 'string', 'max:2000'],
            'ear' => ['nullable', Rule::in(array_keys(SessionRecord::EARS))],
            'material' => ['nullable', Rule::in(array_keys(SessionRecord::MATERIALS))],
            'observations' => ['nullable', 'string', 'max:5000'],
        ], [
            'performed_at.before_or_equal' => 'A data do atendimento não pode ser no futuro.',
        ], ['performed_at' => 'data e hora']);

        if (blank($data['collected']) && blank($data['procedures']) && blank($data['points']) && blank($data['observations'])) {
            $this->addError('collected', 'Preencha ao menos um campo: informações, procedimentos, pontos ou observações.');

            return;
        }

        $fields = [
            'performed_at' => $data['performed_at'],
            'complaint' => $data['collected'] ?: null,
            'procedures' => $data['procedures'] ?: null,
            'points' => $data['points'] ?: null,
            'ear' => $data['ear'] ?: null,
            'material' => $data['material'] ?: null,
            'observations' => $data['observations'] ?: null,
        ];

        if ($this->editingId) {
            $this->patient->sessionRecords()->findOrFail($this->editingId)->update($fields);
        } else {
            $this->patient->sessionRecords()->create($fields + ['therapist_id' => Auth::id()]);
        }

        $this->cancelNote();
        unset($this->records);
        Flux::toast(variant: 'success', text: 'Anotação salva no prontuário.');
    }

    public function deleteNote(int $id): void
    {
        $this->patient->sessionRecords()->findOrFail($id)->delete();
        unset($this->records);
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
                {{ $patient->age() ? $patient->age().' anos · ' : '' }}{{ \App\Support\Format::phone($patient->phone) }}{{ $patient->email ? ' · '.$patient->email : '' }}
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

    <section class="card p-4 sm:p-6" id="prontuario">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <flux:heading size="lg">Prontuário · histórico de atendimentos</flux:heading>
                <flux:text>Anote o que foi coletado e os procedimentos realizados em cada atendimento.</flux:text>
            </div>
            <flux:button variant="primary" icon="plus" wire:click="newNote">Nova anotação</flux:button>
        </div>

        @if ($showForm)
            <form wire:submit="saveNote" class="mb-6 grid gap-4 rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4 dark:border-emerald-800 dark:bg-emerald-950/20">
                <flux:heading>{{ $editingId ? 'Editar anotação' : 'Nova anotação' }}</flux:heading>
                <flux:input wire:model="performed_at" type="datetime-local" label="Data e hora do atendimento*" class="max-w-xs" />
                <flux:textarea wire:model="collected" label="Informações coletadas" placeholder="Queixa, relato do paciente, avaliação, evolução desde a última sessão..." rows="4" />
                <flux:textarea wire:model="procedures" label="Procedimentos realizados" placeholder="O que foi feito neste atendimento..." rows="3" />
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="points" label="Pontos auriculares" placeholder="Shen Men, Rim..." />
                    <flux:select wire:model="ear" label="Orelha">
                        <flux:select.option value="">—</flux:select.option>
                        @foreach (\App\Models\SessionRecord::EARS as $value => $label)
                            <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="material" label="Material">
                        <flux:select.option value="">—</flux:select.option>
                        @foreach (\App\Models\SessionRecord::MATERIALS as $value => $label)
                            <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <flux:textarea wire:model="observations" label="Observações e orientações ao paciente" rows="3" />
                <div class="flex justify-end gap-2">
                    <flux:button type="button" wire:click="cancelNote">Cancelar</flux:button>
                    <flux:button type="submit" variant="primary">Salvar anotação</flux:button>
                </div>
            </form>
        @endif

        <flux:input wire:model.live.debounce.400ms="q" icon="magnifying-glass" placeholder="Buscar no histórico (ex.: ansiedade, Shen Men, sementes)" class="mb-5" />

        @php($records = $this->records)
        @if ($records['items']->isNotEmpty())
            <ol class="relative ms-2 border-s-2 border-emerald-200 dark:border-emerald-800">
                @foreach ($records['items'] as $record)
                <li class="relative pb-6 ps-5" wire:key="rec-{{ $record->id }}">
                    <span class="absolute -start-[7px] top-1.5 size-3 rounded-full bg-emerald-400 ring-4 ring-white dark:ring-zinc-900"></span>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold">{{ $record->performed_at->translatedFormat('d/m/Y \à\s H:i') }}</span>
                            @if ($record->ear) <flux:badge size="sm" color="emerald">Orelha {{ \App\Models\SessionRecord::EARS[$record->ear] ?? $record->ear }}</flux:badge> @endif
                            @if ($record->material) <flux:badge size="sm" color="zinc">{{ \App\Models\SessionRecord::MATERIALS[$record->material] ?? $record->material }}</flux:badge> @endif
                        </div>
                        <div class="flex gap-1">
                            <flux:button size="xs" icon="pencil" variant="ghost" wire:click="editNote({{ $record->id }})" aria-label="Editar" />
                            <flux:button size="xs" icon="trash" variant="ghost" wire:click="deleteNote({{ $record->id }})" wire:confirm="Excluir esta anotação do prontuário?" aria-label="Excluir" />
                        </div>
                    </div>
                    <dl class="mt-2 space-y-2 text-sm">
                        @foreach ([
                            'Informações coletadas' => $record->complaint,
                            'Procedimentos realizados' => $record->procedures,
                            'Pontos auriculares' => $record->points,
                            'Observações' => $record->observations,
                        ] as $label => $text)
                            @if ($text)
                                <div><dt class="text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ $label }}</dt><dd class="whitespace-pre-line">{{ $text }}</dd></div>
                            @endif
                        @endforeach
                    </dl>
                </li>
                @endforeach
            </ol>
        @else
            <flux:text class="py-4 text-center">
                {{ trim($q) !== '' ? 'Nada encontrado para essa busca.' : 'Nenhuma anotação ainda. Registre o primeiro atendimento em "Nova anotação".' }}
            </flux:text>
        @endif

        @if ($records['total'] > $records['items']->count())
            <div class="mt-2 text-center">
                <flux:button size="sm" wire:click="loadMore">Ver anotações mais antigas ({{ $records['total'] - $records['items']->count() }})</flux:button>
            </div>
        @endif
    </section>
</div>
