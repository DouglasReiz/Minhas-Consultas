<?php

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Carbon\Carbon;
use App\Support\Scheduling;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Agenda')] class extends Component {
    #[Url]
    public string $week = '';

    #[Url]
    public ?int $patient_id = null;

    /** Primeiro dia do mês exibido no calendário (Y-m-d) */
    public string $month = '';
    public ?string $date = null;
    public ?string $slot = null;
    public string $notes = '';

    public function mount(): void
    {
        $this->week = $this->week !== '' ? Carbon::parse($this->week)->startOfWeek()->toDateString() : now()->startOfWeek()->toDateString();
        $this->month = now()->startOfMonth()->toDateString();

        if ($this->patient_id && ! Auth::user()->patients()->whereKey($this->patient_id)->exists()) {
            $this->patient_id = null;
        }
    }

    // ---------- Calendário de marcação ----------

    public function shiftMonth(int $months): void
    {
        $this->month = Carbon::parse($this->month)->addMonthsNoOverflow($months)->startOfMonth()->toDateString();
        $this->date = $this->slot = null;
    }

    public function selectDate(string $date): void
    {
        // só dias com horário livre podem ser escolhidos
        if (! array_key_exists($date, $this->freeDays)) {
            return;
        }

        $this->date = $date;
        $this->slot = null;
        $this->resetErrorBag();
    }

    public function selectSlot(string $time): void
    {
        $this->slot = $time;
        $this->resetErrorBag('slot');
    }

    #[Computed]
    public function scheduling(): Scheduling
    {
        return new Scheduling(Auth::user());
    }

    /** @return array<string,int> */
    #[Computed]
    public function freeDays(): array
    {
        $first = Carbon::parse($this->month)->startOfMonth();

        return $this->scheduling->freeCountByDay($first, $first->copy()->endOfMonth());
    }

    #[Computed]
    public function calendarCells(): array
    {
        $first = Carbon::parse($this->month)->startOfMonth();
        $cells = array_fill(0, $first->dayOfWeek, null); // domingo = 0

        for ($d = $first->copy(); $d->month === $first->month; $d->addDay()) {
            $key = $d->toDateString();
            $cells[] = [
                'day' => $d->day,
                'date' => $key,
                'free' => $this->freeDays[$key] ?? 0,
                'today' => $d->isToday(),
            ];
        }

        return $cells;
    }

    #[Computed]
    public function daySlots()
    {
        return $this->date ? $this->scheduling->slotsFor(Carbon::parse($this->date)) : collect();
    }

    #[Computed]
    public function patients()
    {
        return Auth::user()->patients()->where('active', true)->orderBy('name')->get(['id', 'name']);
    }

    public function schedule(): void
    {
        $data = $this->validate([
            'patient_id' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'slot' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'date.required' => 'Escolha um dia no calendário.',
            'slot.required' => 'Escolha um horário.',
        ], ['patient_id' => 'paciente']);

        $patient = Auth::user()->patients()->findOrFail($data['patient_id']);
        $start = Carbon::parse("{$data['date']} {$data['slot']}");

        // Confere no servidor que o horário ainda é válido e está livre
        $window = $this->scheduling->slotAt($start);

        if (! $window) {
            $this->addError('slot', 'Este horário não está mais disponível. Escolha outro.');
            $this->slot = null;
            $this->clearCaches();

            return;
        }

        Auth::user()->appointments()->create([
            'patient_id' => $patient->id,
            'starts_at' => $window['start'],
            'ends_at' => $window['end'],
            'notes' => $data['notes'] ?: null,
        ]);

        $this->week = $start->copy()->startOfWeek()->toDateString();
        $this->reset('slot', 'notes');
        $this->clearCaches();
        Flux::toast(variant: 'success', text: "Consulta marcada para {$start->translatedFormat('d/m \à\s H:i')}.");
    }

    private function clearCaches(): void
    {
        unset($this->freeDays, $this->calendarCells, $this->daySlots, $this->days);
    }

    // ---------- Semana ----------

    public function shiftWeek(int $weeks): void
    {
        $this->week = Carbon::parse($this->week)->addWeeks($weeks)->toDateString();
    }

    public function thisWeek(): void
    {
        $this->week = now()->startOfWeek()->toDateString();
    }

    #[Computed]
    public function days(): array
    {
        $start = Carbon::parse($this->week)->startOfWeek();

        $appointments = Auth::user()->appointments()->with('patient')
            ->whereBetween('starts_at', [$start, $start->copy()->addDays(7)])
            ->orderBy('starts_at')->get()->groupBy(fn ($a) => $a->starts_at->toDateString());

        return collect(range(0, 6))->map(function ($i) use ($start, $appointments) {
            $day = $start->copy()->addDays($i);

            return ['date' => $day, 'items' => $appointments->get($day->toDateString(), collect())];
        })->all();
    }

    public function setStatus(int $id, string $status): void
    {
        $appointment = Auth::user()->appointments()->findOrFail($id);
        $appointment->update(['status' => AppointmentStatus::from($status)]);
        $this->clearCaches();
    }

    public function delete(int $id): void
    {
        Auth::user()->appointments()->whereKey($id)->delete();
        $this->clearCaches();
    }
}; ?>

<div class="flex w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">Agenda</flux:heading>
        <flux:subheading>Escolha um dia livre para marcar a consulta e acompanhe a semana. <a href="{{ route('availability.index') }}" wire:navigate class="underline">Meus horários</a></flux:subheading>
    </div>

    @php($monthDate = \Carbon\Carbon::parse($month))

    <section class="card p-4 sm:p-6">
        <div class="mb-4 flex items-center justify-between">
            <flux:heading size="lg" class="capitalize">Marcar consulta · {{ $monthDate->translatedFormat('F \d\e Y') }}</flux:heading>
            <div class="flex gap-2">
                <flux:button size="sm" icon="chevron-left" wire:click="shiftMonth(-1)" aria-label="Mês anterior" />
                <flux:button size="sm" icon="chevron-right" wire:click="shiftMonth(1)" aria-label="Próximo mês" />
            </div>
        </div>

        @unless ($this->scheduling->hasAvailability())
            <flux:callout icon="clock" color="amber" class="mb-4">
                <flux:callout.heading>Cadastre seus horários de atendimento</flux:callout.heading>
                <flux:callout.text>
                    O calendário só libera os dias em que você atende.
                    <a href="{{ route('availability.index') }}" wire:navigate class="underline">Definir meus horários</a>
                </flux:callout.text>
            </flux:callout>
        @endunless

        <div class="grid gap-6 lg:grid-cols-[minmax(0,22rem)_1fr]">
            <div>
                <div class="mb-1 grid grid-cols-7 text-center text-xs font-semibold text-zinc-500">
                    @foreach (['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'] as $wd) <div class="py-1">{{ $wd }}</div> @endforeach
                </div>
                <div class="grid grid-cols-7 gap-1">
                    @foreach ($this->calendarCells as $cell)
                        @if ($cell === null)
                            <div></div>
                        @elseif ($cell['free'] > 0)
                            <button type="button" wire:click="selectDate('{{ $cell['date'] }}')" wire:key="d-{{ $cell['date'] }}"
                                title="{{ $cell['free'] }} horário(s) livre(s)"
                                class="relative aspect-square rounded-xl text-sm font-bold transition
                                    {{ $date === $cell['date']
                                        ? 'bg-accent text-accent-foreground shadow-md'
                                        : 'bg-emerald-100/80 text-emerald-900 hover:bg-emerald-200 dark:bg-emerald-900/40 dark:text-emerald-100 dark:hover:bg-emerald-800/60' }}
                                    {{ $cell['today'] ? 'ring-2 ring-emerald-500/70' : '' }}">
                                {{ $cell['day'] }}
                                <span class="absolute inset-x-0 bottom-1 mx-auto size-1 rounded-full bg-current opacity-70"></span>
                            </button>
                        @else
                            <div wire:key="d-{{ $cell['date'] }}" aria-disabled="true"
                                class="flex aspect-square cursor-not-allowed items-center justify-center rounded-xl text-sm text-zinc-300 dark:text-zinc-600 {{ $cell['today'] ? 'ring-1 ring-zinc-300' : '' }}">
                                {{ $cell['day'] }}
                            </div>
                        @endif
                    @endforeach
                </div>
                <p class="mt-3 flex items-center gap-2 text-xs text-zinc-500">
                    <span class="inline-block size-3 rounded bg-emerald-100 ring-1 ring-emerald-300"></span> com horário livre
                    <span class="ms-2 inline-block size-3 rounded bg-transparent ring-1 ring-zinc-200"></span> indisponível
                </p>
            </div>

            <div>
                @if ($date)
                    <flux:heading class="mb-3 capitalize">{{ \Carbon\Carbon::parse($date)->translatedFormat('l, d \d\e F') }}</flux:heading>
                    <div class="mb-4 flex flex-wrap gap-2">
                        @forelse ($this->daySlots as $s)
                            @php($time = $s['start']->format('H:i'))
                            <button type="button" wire:click="selectSlot('{{ $time }}')" wire:key="s-{{ $time }}"
                                class="rounded-full border px-4 py-1.5 text-sm font-semibold transition
                                    {{ $slot === $time ? 'border-accent bg-accent text-accent-foreground' : 'border-emerald-300 text-emerald-900 hover:bg-emerald-100 dark:border-emerald-700 dark:text-emerald-100 dark:hover:bg-emerald-900/40' }}">
                                {{ $time }}
                            </button>
                        @empty
                            <flux:text>Sem horários livres neste dia.</flux:text>
                        @endforelse
                    </div>
                    <flux:error name="slot" />

                    @if ($slot)
                        <form wire:submit="schedule" class="mt-4 grid gap-4 sm:grid-cols-2">
                            <flux:select wire:model="patient_id" label="Paciente*" placeholder="Selecione..." class="sm:col-span-2">
                                @foreach ($this->patients as $p)
                                    <flux:select.option value="{{ $p->id }}">{{ $p->name }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:input wire:model="notes" label="Observação (opcional)" class="sm:col-span-2" />
                            <div class="sm:col-span-2 flex items-center justify-between gap-3">
                                <flux:text>{{ \Carbon\Carbon::parse($date)->translatedFormat('d/m') }} às {{ $slot }}</flux:text>
                                <flux:button type="submit" variant="primary">Confirmar consulta</flux:button>
                            </div>
                        </form>
                    @endif
                @else
                    <flux:text class="py-8 text-center">Escolha um dia destacado no calendário para ver os horários livres.</flux:text>
                @endif
            </div>
        </div>
    </section>

    <flux:heading size="lg">Agenda da semana</flux:heading>

    <div class="flex flex-wrap items-center justify-between gap-2">
        <flux:heading size="lg">
            {{ \Carbon\Carbon::parse($week)->translatedFormat('d/m') }} a {{ \Carbon\Carbon::parse($week)->addDays(6)->translatedFormat('d/m/Y') }}
        </flux:heading>
        <div class="flex gap-2">
            <flux:button size="sm" icon="chevron-left" wire:click="shiftWeek(-1)" />
            <flux:button size="sm" wire:click="thisWeek">Hoje</flux:button>
            <flux:button size="sm" icon="chevron-right" wire:click="shiftWeek(1)" />
        </div>
    </div>

    <div class="grid gap-3">
        @foreach ($this->days as $day)
            <section class="card p-3 {{ $day['date']->isToday() ? 'ring-2 ring-emerald-300/80' : '' }}" wire:key="day-{{ $day['date']->toDateString() }}">
                <div class="mb-1 text-sm font-medium capitalize">{{ $day['date']->translatedFormat('l, d/m') }}</div>
                @forelse ($day['items'] as $a)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-100 py-2 text-sm dark:border-zinc-800" wire:key="appt-{{ $a->id }}">
                        <div>
                            <span class="font-mono">{{ $a->starts_at->format('H:i') }}–{{ $a->ends_at->format('H:i') }}</span>
                            <a href="{{ route('patients.show', $a->patient_id) }}" wire:navigate class="ms-2 font-medium hover:underline">{{ $a->patient->name }}</a>
                            <flux:badge :color="$a->status->color()" size="sm" class="ms-1">{{ $a->status->label() }}</flux:badge>
                            @if ($a->notes) <span class="ms-2 text-zinc-500">{{ $a->notes }}</span> @endif
                        </div>
                        <div class="flex flex-wrap gap-1">
                            @if ($a->status === \App\Enums\AppointmentStatus::Scheduled)
                                <flux:button size="xs" variant="primary" :href="route('appointments.session', $a)" wire:navigate>Atender</flux:button>
                                <flux:button size="xs" wire:click="setStatus({{ $a->id }}, 'faltou')">Faltou</flux:button>
                                <flux:button size="xs" wire:click="setStatus({{ $a->id }}, 'cancelada')">Cancelar</flux:button>
                            @elseif ($a->status === \App\Enums\AppointmentStatus::Done)
                                <flux:button size="xs" :href="route('appointments.session', $a)" wire:navigate>Ver atendimento</flux:button>
                            @else
                                <flux:button size="xs" wire:click="setStatus({{ $a->id }}, 'agendada')">Reativar</flux:button>
                            @endif
                            <flux:button size="xs" variant="ghost" icon="trash" wire:click="delete({{ $a->id }})" wire:confirm="Excluir esta consulta?" />
                        </div>
                    </div>
                @empty
                    <div class="text-sm text-zinc-400">Sem consultas</div>
                @endforelse
            </section>
        @endforeach
    </div>
</div>
