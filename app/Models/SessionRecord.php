<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTherapist;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'therapist_id', 'patient_id', 'appointment_id', 'performed_at',
    'complaint', 'procedures', 'points', 'ear', 'material', 'observations',
])]
class SessionRecord extends Model
{
    use BelongsToTherapist;

    public const EARS = ['esquerda' => 'Esquerda', 'direita' => 'Direita', 'ambas' => 'Ambas'];

    public const MATERIALS = [
        'semente' => 'Sementes (mostarda/vaccaria)',
        'cristal' => 'Cristais',
        'esfera' => 'Esferas de aço/ouro',
        'agulha' => 'Agulha semipermanente',
        'laser' => 'Laser / eletro',
        'outro' => 'Outro',
    ];

    protected function casts(): array
    {
        return ['performed_at' => 'datetime'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
