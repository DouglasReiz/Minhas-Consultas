<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Models\Concerns\BelongsToTherapist;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['therapist_id', 'patient_id', 'starts_at', 'ends_at', 'status', 'notes'])]
class Appointment extends Model
{
    protected $attributes = ['status' => 'agendada'];

    use BelongsToTherapist;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => AppointmentStatus::class,
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function sessionRecord(): HasOne
    {
        return $this->hasOne(SessionRecord::class);
    }

    /** Agendamentos que colidem com o intervalo informado. */
    public function scopeOverlapping(Builder $query, $start, $end): void
    {
        $query->whereIn('status', [AppointmentStatus::Scheduled->value, AppointmentStatus::Done->value])
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start);
    }
}
