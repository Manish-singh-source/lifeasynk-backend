<?php

namespace App\Models;

class Refund extends Record
{
    protected function casts(): array
    {
        return ['amount_paise' => 'integer'];
    }
}
