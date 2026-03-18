<?php

namespace App\Enums;

enum NodeType: string
{
    case Trigger = 'trigger';
    case Action = 'action';
    case Condition = 'condition';
    case Delay = 'delay';
    case Transformer = 'transformer';
}
