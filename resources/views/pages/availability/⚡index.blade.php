<?php

use App\Models\Availability;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Meus horários')] class extends Component {
    public int $weekday = 1;
    public string $start_time = '09:00';
    public string $end_time = '12:00';
    public int $slot_minutes = 50;

    public string $blocked_date = '';
    public string $blocked_note = '';

    #[Computed]
    public function windows()
    {
        return Auth::user()->availabilities()->get()->groupBy('weekday');
    }

    #[Computed]
    public function blocked()
    {
        return Auth::user()->blockedDates()->where('date', '>=', today())->get();
    }

    public function addWindow(): void
    {
        $data = $this->validate([
            'weekday' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_minutes' => ['required', 'integer', 'between:15,240'],
        ], [
            'end_time.after' => 'O horário final deve ser depois do inicial.',
        ], [
            'start_time' => 'início', 'end_time' => 'fim', 'slot_minutes' => 'duração da consulta',
        ]);

        $start = strtotime($data['start_time']);
        $end = strtotime($data['end_time']);

        if (($end - $start) / 60 < $data['slot_minutes']) {
            $this->addError('slot_minutes', 'A duração da consulta não cabe nesse intervalo.');

            return;
        }

        $overlap = Auth::user()->availabilities()->where('weekday', $data['weekday'])
            ->where('start_time', '<', $data['end_time'])->where('end_time', '>', $data['start_time'])->exists();

        if ($overlap) {
            $this->addError('start_time', 'Já existe um horário cadastrado que se sobrepõe a este.');

            return;
        }

        Auth::user()->availabilities()->create($data);
        unset($this->windows);
        Flux::toast(variant: 'success', text: 'Horário adicionado.');
    }

    public function removeWindow(int $id): void
    {
        Auth::user()->availabilities()->whereKey($id)->delete();
        unset($this->windows);
    }

    public function addBlocked(): void
    {
        $data = $this->validate([
            'blocked_date' => ['required', 'date', 'after_or_equal:today'],
            'blocked_note' => ['nullable', 'string', 'max:255'],
        ], [], ['blocked_date' => 'data']);

        Auth::user()->blockedDates()->updateOrCreate(
            ['date' => $data['blocked_date']],
            ['note' => $data['blocked_note'] ?: null],
        );

        $this->reset('blocked_date', 'blocked_note');
        unset($this->blocked);
    }

    public function removeBlocked(int $id): void
    {
        Auth::user()->blockedDates()->whereKey($id)->delete();
        unset($this->blocked);
    }
}; ?>

<div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">Meus horários de atendimento</flux:heading>
        <flux:subheading>Defina os dias e horários em que você atende. Só eles aparecem disponíveis no calendário da agenda.</flux:subheading>
    </div>

    <form wire:submit="addWindow" class="card grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-5">
        <flux:select wire:model="weekday" label="Dia da semana" class="lg:col-span-2">
            @foreach (\App\Models\Availability::WEEKDAYS as $n => $label)
                <flux:select.option value="{{ $n }}">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:input wire:model="start_time" type="time" label="Das" />
        <flux:input wire:model="end_time" type="time" label="Até" />
        <flux:input wire:model="slot_minutes" type="number" min="15" max="240" step="5" label="Consulta (min)" />
        <div class="sm:col-span-2 lg:col-span-5 flex justify-end">
            <flux:button type="submit" variant="primary" icon="plus">Adicionar horário</flux:button>
        </div>
    </form>

    <section class="card p-4">
        <flux:heading size="lg" class="mb-2">Semana de trabalho</flux:heading>
        @forelse (\App\Models\Availability::WEEKDAYS as $n => $label)
            @if ($this->windows->has($n))
                <div class="flex flex-wrap items-center gap-2 border-t border-zinc-100 py-2 first:border-0 dark:border-zinc-800" wire:key="wd-{{ $n }}">
                    <span class="w-36 font-medium">{{ $label }}</span>
                    @foreach ($this->windows[$n] as $w)
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100/80 px-3 py-1 text-sm text-emerald-900 dark:bg-emerald-900/40 dark:text-emerald-100" wire:key="w-{{ $w->id }}">
                            {{ $w->start_time }}–{{ $w->end_time }} · {{ $w->slot_minutes }} min
                            <button type="button" class="ms-1 opacity-60 hover:opacity-100" wire:click="removeWindow({{ $w->id }})" wire:confirm="Remover este horário?" aria-label="Remover">✕</button>
                        </span>
                    @endforeach
                </div>
            @endif
        @empty
        @endforelse
        @if ($this->windows->isEmpty())
            <flux:text>Nenhum horário cadastrado ainda. Adicione acima os dias em que você atende.</flux:text>
        @endif
    </section>

    <section class="card p-4">
        <flux:heading size="lg" class="mb-1">Dias sem atendimento</flux:heading>
        <flux:text class="mb-3">Folgas, férias ou feriados: nesses dias o calendário fica indisponível.</flux:text>
        <form wire:submit="addBlocked" class="mb-3 grid gap-3 sm:grid-cols-4">
            <flux:input wire:model="blocked_date" type="date" label="Data" />
            <flux:input wire:model="blocked_note" label="Motivo (opcional)" class="sm:col-span-2" />
            <div class="flex items-end"><flux:button type="submit" class="w-full">Bloquear dia</flux:button></div>
        </form>
        @foreach ($this->blocked as $b)
            <div class="flex items-center justify-between border-t border-zinc-100 py-2 text-sm dark:border-zinc-800" wire:key="b-{{ $b->id }}">
                <span>{{ $b->date->translatedFormat('D, d/m/Y') }}@if ($b->note) · <span class="text-zinc-500">{{ $b->note }}</span>@endif</span>
                <flux:button size="xs" variant="ghost" icon="trash" wire:click="removeBlocked({{ $b->id }})" />
            </div>
        @endforeach
    </section>
</div>
