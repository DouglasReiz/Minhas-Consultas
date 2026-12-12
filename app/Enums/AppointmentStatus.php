<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Scheduled = 'agendada';
    case Done = 'realizada';
    case Cancelled = 'cancelada';
    case NoShow = 'faltou';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Agendada',
            self::Done => 'Realizada',
            self::Cancelled => 'Cancelada',
            self::NoShow => 'Faltou',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Scheduled => 'blue',
            self::Done => 'green',
            self::Cancelled => 'zinc',
            self::NoShow => 'red',
        };
    }

    /** Status que ocupam o horário da agenda. */
    public function blocksSlot(): bool
    {
        return $this === self::Scheduled || $this === self::Done;
    }
}
