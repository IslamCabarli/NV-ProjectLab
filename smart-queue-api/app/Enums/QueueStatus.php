<?php

    namespace App\Enums;

    enum QueueStatus: string
    {
        case Waiting = 'Waiting';
        case Serving = 'Serving';
        case Completed = 'Completed';
    }
