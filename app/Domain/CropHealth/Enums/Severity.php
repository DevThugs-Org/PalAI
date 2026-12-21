<?php

namespace App\Domain\CropHealth\Enums;

enum Severity: string
{
    case None = 'none';
    case Unknown = 'unknown';
    case Warning = 'warning';
}
