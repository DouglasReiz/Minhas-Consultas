<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isola os dados por terapeuta: o route model binding só encontra registros
 * do terapeuta logado (qualquer outro id resulta em 404).
 */
trait BelongsToTherapist
{
    public function therapist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'therapist_id');
    }

    public function scopeOwnedBy(Builder $query, User|int $user): void
    {
        $query->where($this->qualifyColumn('therapist_id'), $user instanceof User ? $user->id : $user);
    }

    public function resolveRouteBindingQuery($query, $value, $field = null): BuilderContract
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)
            ->where($this->qualifyColumn('therapist_id'), auth()->id());
    }
}
