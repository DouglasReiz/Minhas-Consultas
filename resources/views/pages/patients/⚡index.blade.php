<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Pacientes')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function patients()
    {
        $term = trim($this->search);

        return Auth::user()->patients()
            ->withCount(['appointments', 'sessionRecords'])
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', '%'.preg_replace('/\D+/', '', $term).'%')
                        ->orWhere('email', 'like', "%{$term}%");
                });
            })
            ->orderBy('name')
            ->paginate(15);
    }
}; ?>

<div class="flex w-full flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl" level="1">Pacientes</flux:heading>
            <flux:subheading>Histórico, anamneses e atendimentos de cada paciente.</flux:subheading>
        </div>
        <div class="flex gap-2">
            <flux:button :href="route('invites.index')" wire:navigate icon="link">Enviar convite</flux:button>
            <flux:button variant="primary" :href="route('patients.create')" wire:navigate icon="plus">Novo paciente</flux:button>
        </div>
    </div>

    <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Buscar por nome, telefone ou e-mail" />

    <div class="card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left dark:bg-zinc-800">
                <tr><th class="p-3">Nome</th><th class="p-3">Contato</th><th class="p-3">Consultas</th><th class="p-3">Atendimentos</th><th class="p-3"></th></tr>
            </thead>
            <tbody>
                @forelse ($this->patients as $patient)
                    <tr class="border-t border-zinc-100 dark:border-zinc-800" wire:key="patient-{{ $patient->id }}">
                        <td class="p-3 font-medium">
                            <a href="{{ route('patients.show', $patient) }}" wire:navigate class="hover:underline">{{ $patient->name }}</a>
                            @unless ($patient->active) <flux:badge size="sm" color="zinc">Inativo</flux:badge> @endunless
                        </td>
                        <td class="p-3">{{ ($patient->phone ? \App\Support\Format::phone($patient->phone) : $patient->email) ?? '—' }}</td>
                        <td class="p-3">{{ $patient->appointments_count }}</td>
                        <td class="p-3">{{ $patient->session_records_count }}</td>
                        <td class="p-3 text-right"><flux:button size="sm" :href="route('patients.show', $patient)" wire:navigate>Abrir</flux:button></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-zinc-500">Nenhum paciente encontrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $this->patients->links() }}
</div>
