<?php

namespace App\Domain\Identity\Enums;

enum RoleName: string
{
    case Farmer = 'farmer';
    case Association = 'association';
    case Admin = 'admin';
}
