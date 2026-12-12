<?php

namespace App\Models;

use App\Enums\AnamnesisStatus;
use App\Models\Concerns\BelongsToTherapist;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'therapist_id', 'patient_id', 'invite_id', 'answers', 'status',
    'consent_at', 'consent_ip', 'therapist_notes', 'reviewed_at',
])]
class Anamnesis extends Model
{
    use BelongsToTherapist;

    protected $table = 'anamneses';

    protected $attributes = ['status' => 'aguardando_avaliacao'];

    protected function casts(): array
    {
        return [
            // Dado de saúde: armazenado criptografado (LGPD)
            'answers' => 'encrypted:array',
            'status' => AnamnesisStatus::class,
            'consent_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function markReviewed(): void
    {
        if ($this->status === AnamnesisStatus::Pending) {
            $this->update(['status' => AnamnesisStatus::Reviewed, 'reviewed_at' => now()]);
        }
    }
}
