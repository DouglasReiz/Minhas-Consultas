<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTherapist;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['therapist_id', 'date', 'note'])]
class BlockedDate extends Model
{
    use BelongsToTherapist;

    protected function casts(): array
    {
        return ['date' => 'date'];
    }
}
