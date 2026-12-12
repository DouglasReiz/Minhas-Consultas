<?php

namespace App\Enums;

enum AnamnesisStatus: string
{
    case Pending = 'aguardando_avaliacao';
    case Reviewed = 'avaliado';
    case Archived = 'arquivado';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Aguardando avaliação',
            self::Reviewed => 'Avaliada',
            self::Archived => 'Arquivada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Reviewed => 'green',
            self::Archived => 'zinc',
        };
    }
}
