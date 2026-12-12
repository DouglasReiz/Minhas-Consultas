<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTherapist;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['therapist_id', 'patient_id', 'token', 'name', 'phone', 'expires_at', 'used_at'])]
class PatientInvite extends Model
{
    use BelongsToTherapist;

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public static function issue(User $therapist, ?string $name = null, ?string $phone = null, ?int $patientId = null, int $days = 7): self
    {
        return static::create([
            'therapist_id' => $therapist->id,
            'patient_id' => $patientId,
            'token' => Str::random(48),
            'name' => $name,
            'phone' => Patient::onlyDigits($phone),
            'expires_at' => now()->addDays($days),
        ]);
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return ! $this->isUsed() && ! $this->isExpired();
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->isUsed() => 'Preenchido',
            $this->isExpired() => 'Expirado',
            default => 'Pendente',
        };
    }

    public function statusColor(): string
    {
        return match (true) {
            $this->isUsed() => 'green',
            $this->isExpired() => 'zinc',
            default => 'amber',
        };
    }

    public function url(): string
    {
        return route('invite.show', $this->token);
    }

    public function message(): string
    {
        $greeting = $this->name ? "Olá, {$this->name}!" : 'Olá!';

        return "{$greeting} Aqui é {$this->therapist->name}. Para organizar seu atendimento, "
            ."preencha seus dados e a ficha de anamnese neste link (válido até "
            .$this->expires_at->format('d/m/Y')."): {$this->url()}";
    }

    public function whatsappLink(): string
    {
        return static::whatsappUrl($this->phone, $this->message());
    }

    public static function whatsappUrl(?string $phone, ?string $text = null): ?string
    {
        $digits = Patient::onlyDigits($phone);

        if ($digits === null && $text === null) {
            return null;
        }

        if ($digits !== null && strlen($digits) <= 11) {
            $digits = '55'.$digits; // DDI do Brasil
        }

        return 'https://wa.me/'.($digits ?? '').($text ? '?text='.rawurlencode($text) : '');
    }
}
