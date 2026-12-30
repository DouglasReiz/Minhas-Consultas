<?php

use App\Enums\AnamnesisStatus;
use App\Enums\AppointmentStatus;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Painel')] class extends Component {
    #[Computed]
    public function stats(): array
    {
        $user = Auth::user();

        return [
            'patients' => $user->patients()->where('active', true)->count(),
            'pending' => $user->anamneses()->where('status', AnamnesisStatus::Pending)->count(),
            'today' => $user->appointments()->whereDate('starts_at', today())
                ->where('status', AppointmentStatus::Scheduled)->count(),
            'week' => $user->appointments()
                ->whereBetween('starts_at', [now()->startOfWeek(), now()->endOfWeek()])
                ->where('status', AppointmentStatus::Scheduled)->count(),
        ];
    }

    #[Computed]
    public function pendingAnamneses()
    {
        return Auth::user()->anamneses()->with('patient')
            ->where('status', AnamnesisStatus::Pending)->limit(5)->get();
    }

    #[Computed]
    public function upcoming()
    {
        return Auth::user()->appointments()->with('patient')
            ->where('status', AppointmentStatus::Scheduled)
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')->limit(6)->get();
    }

    #[Computed]
    public function recentPatients()
    {
        return Auth::user()->patients()->latest()->limit(5)->get();
    }

    #[Computed]
    public function alerts()
    {
        return Auth::user()->unreadNotifications()->latest()->limit(5)->get();
    }

    public function dismiss(string $id): void
    {
        Auth::user()->unreadNotifications()->whereKey($id)->first()?->markAsRead();
    }

    public function dismissAll(): void
    {
        Auth::user()->unreadNotifications->markAsRead();
    }
}; ?>

<div class="flex w-full flex-1 flex-col gap-6" wire:poll.30s>
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Bom dia' : ($hour < 18 ? 'Boa tarde' : 'Boa noite');
    @endphp

    <div class="hero">
        <x-neuro-art class="pointer-events-none absolute -top-4 -right-6 hidden h-44 w-64 text-emerald-300/70 sm:block dark:text-emerald-300/25" />
        <div class="relative max-w-xl">
            <flux:heading size="xl" level="1">{{ $greeting }}, {{ str(auth()->user()->name)->before(' ') }} 🌿</flux:heading>
            <flux:subheading class="capitalize">{{ now()->translatedFormat('l, d \d\e F') }}</flux:subheading>
            <flux:text class="mt-2">Cada atendimento começa com escuta. Veja como está o seu dia.</flux:text>
        </div>
    </div>

    @if ($this->alerts->isNotEmpty())
        <flux:callout icon="bell-alert" color="amber">
            <flux:callout.heading class="flex items-center justify-between">
                <span>Novos avisos</span>
                <flux:button size="xs" variant="ghost" wire:click="dismissAll">Marcar todos como lidos</flux:button>
            </flux:callout.heading>
            <flux:callout.text>
                <ul class="mt-1 space-y-1">
                    @foreach ($this->alerts as $alert)
                        <li class="flex items-center justify-between gap-3">
                            <a href="{{ route('anamneses.show', $alert->data['anamnesis_id']) }}" wire:navigate class="underline">
                                {{ $alert->data['message'] }}
                            </a>
                            <span class="flex items-center gap-2">
                                <span class="text-xs opacity-70">{{ $alert->created_at->diffForHumans() }}</span>
                                <flux:button size="xs" variant="ghost" icon="x-mark" wire:click="dismiss('{{ $alert->id }}')" />
                            </span>
                        </li>
                    @endforeach
                </ul>
            </flux:callout.text>
        </flux:callout>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['Pacientes ativos', $this->stats['patients'], route('patients.index')],
            ['Anamneses a avaliar', $this->stats['pending'], route('anamneses.index')],
            ['Consultas hoje', $this->stats['today'], route('agenda.index')],
            ['Consultas na semana', $this->stats['week'], route('agenda.index')],
        ] as [$label, $value, $href])
            <a href="{{ $href }}" wire:navigate class="card p-4 transition hover:bg-zinc-50 dark:hover:bg-zinc-800">
                <div class="text-sm text-zinc-500">{{ $label }}</div>
                <div class="mt-1 text-3xl font-bold text-accent-content">{{ $value }}</div>
            </a>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card p-4">
            <div class="mb-3 flex items-center justify-between">
                <flux:heading size="lg">Anamneses aguardando avaliação</flux:heading>
                <flux:button size="sm" variant="ghost" :href="route('anamneses.index')" wire:navigate>Ver todas</flux:button>
            </div>
            @forelse ($this->pendingAnamneses as $anamnesis)
                <a href="{{ route('anamneses.show', $anamnesis) }}" wire:navigate class="flex items-center justify-between border-t border-zinc-100 py-2 first:border-0 dark:border-zinc-800">
                    <span>{{ $anamnesis->patient->name }}</span>
                    <span class="text-sm text-zinc-500">{{ $anamnesis->created_at->diffForHumans() }}</span>
                </a>
            @empty
                <flux:text>Nenhuma anamnese pendente. 🎉</flux:text>
            @endforelse
        </section>

        <section class="card p-4">
            <div class="mb-3 flex items-center justify-between">
                <flux:heading size="lg">Próximos atendimentos</flux:heading>
                <flux:button size="sm" variant="ghost" :href="route('agenda.index')" wire:navigate>Abrir agenda</flux:button>
            </div>
            @forelse ($this->upcoming as $appointment)
                <a href="{{ route('patients.show', $appointment->patient_id) }}" wire:navigate class="flex items-center justify-between border-t border-zinc-100 py-2 first:border-0 dark:border-zinc-800">
                    <span>{{ $appointment->patient->name }}</span>
                    <span class="text-sm text-zinc-500">{{ $appointment->starts_at->translatedFormat('D d/m \à\s H:i') }}</span>
                </a>
            @empty
                <flux:text>Nenhum atendimento agendado.</flux:text>
            @endforelse
        </section>

        <section class="card p-4 lg:col-span-2">
            <div class="mb-3 flex items-center justify-between">
                <flux:heading size="lg">Pacientes recentes</flux:heading>
                <flux:button size="sm" variant="ghost" :href="route('patients.index')" wire:navigate>Ver todos</flux:button>
            </div>
            @forelse ($this->recentPatients as $patient)
                <a href="{{ route('patients.show', $patient) }}" wire:navigate class="flex items-center justify-between border-t border-zinc-100 py-2 first:border-0 dark:border-zinc-800">
                    <span>{{ $patient->name }}</span>
                    <span class="text-sm text-zinc-500">{{ \App\Support\Format::phone($patient->phone) }}</span>
                </a>
            @empty
                <flux:text>Ainda não há pacientes. Envie um <a class="underline" href="{{ route('invites.index') }}" wire:navigate>convite</a> para começar.</flux:text>
            @endforelse
        </section>
    </div>
</div>
