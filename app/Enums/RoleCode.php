<?php

namespace App\Enums;

enum RoleCode: string
{
    case ADMIN = 'ADMIN';
    case ORGANIZADOR = 'ORGANIZADOR';
    case ASISTENTE = 'ASISTENTE';
}
