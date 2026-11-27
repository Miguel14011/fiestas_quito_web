<?php

namespace App\Enums;

/**
 * Ciclo de vida de un beneficio otorgado:
 *   DISPONIBLE ──canjear──▶ CANJEADO
 *        └──fin de temporada──▶ VENCIDO
 */
enum BenefitStatus: string
{
    case DISPONIBLE = 'DISPONIBLE';
    case CANJEADO = 'CANJEADO';
    case VENCIDO = 'VENCIDO';
}
