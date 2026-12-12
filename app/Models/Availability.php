<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTherapist;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['therapist_id', 'weekday', 'start_time', 'end_time', 'slot_minutes'])]
class Availability extends Model
{
    use BelongsToTherapist;

    public const WEEKDAYS = [
        0 => 'Domingo', 1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira',
        4 => 'Quinta-feira', 5 => 'Sexta-feira', 6 => 'Sábado',
    ];

    protected function casts(): array
    {
        return ['weekday' => 'integer', 'slot_minutes' => 'integer'];
    }
}
