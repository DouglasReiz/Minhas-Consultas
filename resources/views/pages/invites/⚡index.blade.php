<?php

use App\Models\Patient;
use App\Models\PatientInvite;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Convites')] class extends Component {
    public string $name = '';
    public string $phone = '';
    #[Url]
    public ?int $patient_id = null;
    public int $days = 7;

    public function mount(): void
    {
        if ($this->patient_id) {
            $patient = Auth::user()->patients()->find($this->patient_id);
            $this->patient_id = $patient?->id;
            $this->name = $patient?->name ?? '';
            $this->phone = $patient?->phone ?? '';
        }
    }

    public function create(): void
    {
        $data = $this->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'patient_id' => ['nullable', 'integer'],
            'days' => ['required', 'integer', 'between:1,60'],
        ]);

        $patientId = $data['patient_id']
            ? Auth::user()->patients()->whereKey($data['patient_id'])->value('id')
            : null;

        PatientInvite::issue(Auth::user(), $data['name'] ?: null, $data['phone'] ?: null, $patientId, $data['days']);

        $this->reset('name', 'phone', 'patient_id');
        unset($this->invites);
        Flux::toast(variant: 'success', text: 'Convite criado. Copie o link ou envie pelo WhatsApp.');
    }

    public function revoke(int $id): void
    {
        Auth::user()->invites()->whereKey($id)->delete();
        unset($this->invites);
    }

    #[Computed]
    public function invites()
    {
        return Auth::user()->invites()->with(['patient', 'therapist'])->limit(30)->get();
    }
}; ?>

<div class="flex w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">Convites para pacientes</flux:heading>
        <flux:subheading>Gere um link único e envie ao paciente: ele já abre vinculado a você e preenche os próprios dados e a anamnese.</flux:subheading>
    </div>

    <form wire:submit="create" class="card grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-4">
        <flux:input wire:model="name" label="Nome do paciente (opcional)" />
        <flux:input wire:model="phone" label="WhatsApp (opcional)" type="tel" mask="{{ \App\Support\Format::PHONE_MASK }}" placeholder="(00) 0 0000-0000" inputmode="numeric" />
        <flux:input wire:model="days" type="number" min="1" max="60" label="Validade (dias)" />
        <div class="flex items-end">
            <flux:button type="submit" variant="primary" class="w-full">Gerar convite</flux:button>
        </div>
        @if ($patient_id)
            <flux:text class="sm:col-span-2 lg:col-span-4">Este convite atualiza a ficha de um paciente já cadastrado.</flux:text>
        @endif
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left dark:bg-zinc-800">
                <tr>
                    <th class="p-3">Paciente</th><th class="p-3">Situação</th><th class="p-3">Validade</th><th class="p-3 text-right">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->invites as $invite)
                    <tr class="border-t border-zinc-100 dark:border-zinc-800" wire:key="invite-{{ $invite->id }}">
                        <td class="p-3">{{ $invite->patient?->name ?? $invite->name ?? '—' }}</td>
                        <td class="p-3"><flux:badge :color="$invite->statusColor()" size="sm">{{ $invite->statusLabel() }}</flux:badge></td>
                        <td class="p-3">{{ $invite->expires_at->format('d/m/Y') }}</td>
                        <td class="p-3">
                            <div class="flex flex-wrap justify-end gap-2">
                                @if ($invite->isUsable())
                                    <div x-data="{ copied: false }">
                                        <flux:button size="sm" icon="clipboard"
                                            x-on:click="navigator.clipboard.writeText(@js($invite->url())); copied = true; setTimeout(() => copied = false, 2000)">
                                            <span x-text="copied ? 'Copiado!' : 'Copiar link'"></span>
                                        </flux:button>
                                    </div>
                                    <flux:button size="sm" icon="chat-bubble-left-right" href="{{ $invite->whatsappLink() }}" target="_blank">WhatsApp</flux:button>
                                @endif
                                <flux:button size="sm" variant="ghost" icon="trash" wire:click="revoke({{ $invite->id }})" wire:confirm="Revogar este convite? O link deixará de funcionar." />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-zinc-500">Nenhum convite ainda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
