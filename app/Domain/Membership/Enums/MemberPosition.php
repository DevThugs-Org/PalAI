<?php

namespace App\Domain\Membership\Enums;

enum MemberPosition: string
{
    case Member = 'member';
    case Officer = 'officer';
}
