<?php

namespace App\Domain\Farming\Enums;

enum ExpenseCategory: string
{
    case Labor = 'labor';
    case Seed = 'seed';
    case Fertilizer = 'fertilizer';
    case Pesticide = 'pesticide';
    case Equipment = 'equipment';
    case Transport = 'transport';
    case Other = 'other';
}
