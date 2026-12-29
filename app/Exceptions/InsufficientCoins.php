<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientCoins extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('You do not have enough coins for that.');
    }
}
