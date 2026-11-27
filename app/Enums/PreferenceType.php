<?php

namespace App\Enums;

enum PreferenceType: string
{
    case CATEGORIA = 'CATEGORIA';
    case ZONA = 'ZONA';
    case PRESUPUESTO = 'PRESUPUESTO';
    case HORARIO = 'HORARIO';
    case AMBIENTE = 'AMBIENTE';

    public function label(): string
    {
        return match ($this) {
            self::CATEGORIA => 'Categoría',
            self::ZONA => 'Zona',
            self::PRESUPUESTO => 'Presupuesto',
            self::HORARIO => 'Horario',
            self::AMBIENTE => 'Ambiente',
        };
    }
}
