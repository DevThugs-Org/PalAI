<?php

namespace App\Domain\Farming\Enums;

enum ActivityType: string
{
    case Observation = 'observation';
    case Planting = 'planting';
    case Irrigation = 'irrigation';
    case Fertilizing = 'fertilizing';
    case Spraying = 'spraying';
    case Weeding = 'weeding';
    case Other = 'other';
}
