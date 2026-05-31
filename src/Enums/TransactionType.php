<?php

namespace BonusBall\Client\Enums;

enum TransactionType: string
{
    case Add = 'add';
    case Reduce = 'reduce';
    case Correct = 'correct';
}
