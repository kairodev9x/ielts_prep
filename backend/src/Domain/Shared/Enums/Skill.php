<?php

declare(strict_types=1);

namespace Domain\Shared\Enums;

enum Skill: string
{
    case Reading = 'reading';
    case Listening = 'listening';
    case Writing = 'writing';
    case Speaking = 'speaking';
}
