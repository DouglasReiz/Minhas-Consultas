<?php

use App\Enums\AnamnesisStatus;
use App\Models\Anamnesis;
use App\Support\Anamnese;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Anamnese')] class extends Component {
    public Anamnesis $anamnesis;
    public string $therapist_notes = '';

    public function mount(Anamnesis $anamnesis): void
    {
        $this->anamnesis = $anamnesis->load('patient');
        $this->therapist_notes = (string) $anamnesis->therapist_notes;

        // Abrir a ficha baixa o alerta correspondente
        Auth::user()->unreadNotifications
            ->filter(fn ($n) => ($n->data['anamnesis_id'] ?? null) === $anamnesis->id)
            ->each->markAsRead();
    }

    public function review(): void
    {
        $this->validate(['therapist_notes' => ['nullable', 'string', 'max:5000']]);

        $this->anamnesis->therapist_notes = $this->therapist_notes ?: null;
        $this->anamnesis->save();
        $this->anamnesis->markReviewed();

        Flux::toast(variant: 'success', text: 'Anamnese avaliada.');
    }

    public function saveNotes(): void
    {
        $this->validate(['therapist_notes' => ['nullable', 'string', 'max:5000']]);
        $this->anamnesis->update(['therapist_notes' => $this->therapist_notes ?: null]);
        Flux::toast(variant: 'success', text: 'Anotações salvas.');
    }

    public function archive(): void
    {
        $this->anamnesis->update(['status' => AnamnesisStatus::Archived]);
        Flux::toast(text: 'Anamnese arquivada.');
    }

    public function sections(): array
    {
        $answers = $this->anamnesis->answers ?? [];

        return collect(Anamnese::sections())->map(fn ($section) => [
            'title' => $section['title'],
            'rows' => collect($section['questions'])->map(fn ($q) => [
                'label' => $q['label'],
                'value' => Anamnese::display($q, $answers[$q['key']] ?? null),
            ])->all(),
        ])->all();
    }
}; ?>

<div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <flux:heading size="xl" level="1">Anamnese — {{ $anamnesis->patient->name }}</flux:heading>
            <flux:subheading>Recebida em {{ $anamnesis->created_at->format('d/m/Y H:i') }}</flux:subheading>
        </div>
        <div class="flex items-center gap-2">
            <flux:badge :color="$anamnesis->status->color()">{{ $anamnesis->status->label() }}</flux:badge>
            <flux:button size="sm" :href="route('patients.show', $anamnesis->patient_id)" wire:navigate>Ver paciente</flux:button>
        </div>
    </div>

    @foreach ($this->sections() as $section)
        <section class="card p-4">
            <flux:heading size="lg" class="mb-3">{{ $section['title'] }}</flux:heading>
            <dl class="space-y-3 text-sm">
                @foreach ($section['rows'] as $row)
                    <div>
                        <dt class="text-zinc-500">{{ $row['label'] }}</dt>
                        <dd class="whitespace-pre-line font-medium">{{ $row['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endforeach

    <flux:text class="text-xs">
        Consentimento LGPD registrado em {{ $anamnesis->consent_at?->format('d/m/Y H:i') ?? '—' }} (IP {{ $anamnesis->consent_ip ?? '—' }}).
    </flux:text>

    <section class="flex flex-col gap-3">
        <flux:textarea wire:model="therapist_notes" label="Anotações do(a) terapeuta" rows="4" />
        <div class="flex flex-wrap justify-end gap-2">
            <flux:button wire:click="saveNotes">Salvar anotações</flux:button>
            @if ($anamnesis->status === \App\Enums\AnamnesisStatus::Pending)
                <flux:button variant="primary" wire:click="review">Marcar como avaliada</flux:button>
            @endif
            @if ($anamnesis->status !== \App\Enums\AnamnesisStatus::Archived)
                <flux:button variant="ghost" wire:click="archive">Arquivar</flux:button>
            @endif
        </div>
    </section>
</div>
