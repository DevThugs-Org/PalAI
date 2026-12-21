<?php

namespace App\Domain\Assistance\Enums;

enum LossCause: string
{
    case Storm = 'Storm';
    case Flood = 'Flood';
    case Drought = 'Drought';
    case Disease = 'Disease';
    case Pests = 'Pests';
    case Other = 'Other';
}
