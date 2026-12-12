<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTherapist;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'therapist_id', 'name', 'cpf', 'birth_date', 'phone', 'email', 'occupation',
    'zip_code', 'street', 'number', 'complement', 'neighborhood', 'city', 'state',
    'notes', 'active',
])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use BelongsToTherapist, HasFactory;

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'active' => 'boolean',
        ];
    }

    public function anamneses(): HasMany
    {
        return $this->hasMany(Anamnesis::class)->latest();
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class)->orderByDesc('starts_at');
    }

    public function sessionRecords(): HasMany
    {
        return $this->hasMany(SessionRecord::class)->orderByDesc('performed_at');
    }

    public function invites(): HasMany
    {
        return $this->hasMany(PatientInvite::class);
    }

    public function age(): ?int
    {
        return $this->birth_date?->age;
    }

    public function whatsappUrl(?string $text = null): ?string
    {
        return PatientInvite::whatsappUrl($this->phone, $text);
    }

    public static function onlyDigits(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        return $digits === '' ? null : $digits;
    }
}
