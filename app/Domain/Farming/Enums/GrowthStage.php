<?php

namespace App\Domain\Farming\Enums;

enum GrowthStage: string
{
    case Seedling = 'Seedling';
    case Tillering = 'Tillering';
    case PanicleInitiation = 'Panicle initiation';
    case Heading = 'Heading';
    case Flowering = 'Flowering';
    case GrainFilling = 'Grain filling';
    case Maturity = 'Maturity';
}
