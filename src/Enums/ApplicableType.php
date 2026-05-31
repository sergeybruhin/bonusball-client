<?php

namespace BonusBall\Client\Enums;

enum ApplicableType: string
{
    case Add = 'add';
    case Reduce = 'reduce';
    case Both = 'both';
}
