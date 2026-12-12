<?php

use App\Enums\AnamnesisStatus;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Anamneses')] class extends Component {
    use WithPagination;

    #[Url]
    public string $status = 'aguardando_avaliacao';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function anamneses()
    {
        return Auth::user()->anamneses()->with('patient')
            ->when($this->status !== 'todas', fn ($q) => $q->where('status', $this->status))
            ->paginate(15);
    }
}; ?>

<div class="flex w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">Anamneses</flux:heading>
        <flux:subheading>Fichas preenchidas pelos pacientes para a sua análise.</flux:subheading>
    </div>

    <div class="max-w-xs">
        <flux:select wire:model.live="status">
            <flux:select.option value="aguardando_avaliacao">Aguardando avaliação</flux:select.option>
            <flux:select.option value="avaliado">Avaliadas</flux:select.option>
            <flux:select.option value="arquivado">Arquivadas</flux:select.option>
            <flux:select.option value="todas">Todas</flux:select.option>
        </flux:select>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left dark:bg-zinc-800">
                <tr><th class="p-3">Paciente</th><th class="p-3">Recebida em</th><th class="p-3">Situação</th><th class="p-3"></th></tr>
            </thead>
            <tbody>
                @forelse ($this->anamneses as $anamnesis)
                    <tr class="border-t border-zinc-100 dark:border-zinc-800" wire:key="an-{{ $anamnesis->id }}">
                        <td class="p-3 font-medium">{{ $anamnesis->patient->name }}</td>
                        <td class="p-3">{{ $anamnesis->created_at->format('d/m/Y H:i') }}</td>
                        <td class="p-3"><flux:badge :color="$anamnesis->status->color()" size="sm">{{ $anamnesis->status->label() }}</flux:badge></td>
                        <td class="p-3 text-right"><flux:button size="sm" :href="route('anamneses.show', $anamnesis)" wire:navigate>Abrir</flux:button></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-zinc-500">Nada por aqui.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $this->anamneses->links() }}
</div>
